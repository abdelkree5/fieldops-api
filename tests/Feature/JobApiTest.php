<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\Customer;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_create_a_job_and_it_starts_as_new(): void
    {
        $manager = User::factory()->manager()->create();
        $customer = Customer::factory()->create();
        $technician = User::factory()->technician()->create();

        Sanctum::actingAs($manager);

        $this->postJson('/api/jobs', [
            'customer_id' => $customer->id,
            'title' => 'AC unit not cooling',
            'description' => 'Customer says the bedroom unit runs but blows warm air.',
            'priority' => 'high',
            'assigned_to' => $technician->id,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.assigned_to.id', $technician->id);

        $job = Job::firstWhere('title', 'AC unit not cooling');

        $this->assertDatabaseHas('job_status_changes', [
            'job_id' => $job->id,
            'from_status' => null,
            'to_status' => 'new',
        ]);
    }

    public function test_job_creation_validates_priority_and_the_assigned_role(): void
    {
        $manager = User::factory()->manager()->create();
        $anotherManager = User::factory()->manager()->create();

        Sanctum::actingAs($manager);

        $this->postJson('/api/jobs', [
            'customer_id' => Customer::factory()->create()->id,
            'title' => 'Bad payload',
            'priority' => 'urgent',
            'assigned_to' => $anotherManager->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['priority', 'assigned_to']);
    }

    public function test_a_technician_only_sees_jobs_assigned_to_them(): void
    {
        $technician = User::factory()->technician()->create();
        $otherTechnician = User::factory()->technician()->create();

        $mine = Job::factory()->assignedTo($technician)->create(['title' => 'Mine']);
        Job::factory()->assignedTo($otherTechnician)->create(['title' => 'Not mine']);
        Job::factory()->create(['title' => 'Unassigned']);

        Sanctum::actingAs($technician);

        $response = $this->getJson('/api/jobs')->assertOk();

        $this->assertSame(['Mine'], array_column($response->json('data'), 'title'));
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame($mine->id, $response->json('data.0.id'));
    }

    public function test_a_manager_can_filter_jobs_by_status(): void
    {
        $manager = User::factory()->manager()->create();
        Job::factory()->status(JobStatus::Scheduled)->count(2)->create();
        Job::factory()->status(JobStatus::Completed)->create();

        Sanctum::actingAs($manager);

        $response = $this->getJson('/api/jobs?status=scheduled')->assertOk();

        $this->assertSame(2, $response->json('meta.total'));
    }

    public function test_a_technician_can_advance_their_own_job(): void
    {
        $technician = User::factory()->technician()->create();
        $job = Job::factory()->assignedTo($technician)->status(JobStatus::Scheduled)->create();

        Sanctum::actingAs($technician);

        $this->patchJson("/api/jobs/{$job->id}/status", ['status' => 'in_progress', 'note' => 'On my way'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('job_status_changes', [
            'job_id' => $job->id,
            'from_status' => 'scheduled',
            'to_status' => 'in_progress',
            'note' => 'On my way',
        ]);
    }

    public function test_a_technician_cannot_touch_someone_elses_job(): void
    {
        $technician = User::factory()->technician()->create();
        $job = Job::factory()->assignedTo(User::factory()->technician()->create())->create();

        Sanctum::actingAs($technician);

        $this->getJson("/api/jobs/{$job->id}")->assertForbidden();
        $this->patchJson("/api/jobs/{$job->id}/status", ['status' => 'scheduled'])->assertForbidden();
    }

    public function test_an_illegal_status_transition_is_rejected(): void
    {
        $manager = User::factory()->manager()->create();
        $job = Job::factory()->status(JobStatus::New)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/jobs/{$job->id}/status", ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('jobs', ['id' => $job->id, 'status' => 'new']);
    }

    public function test_completing_a_job_stamps_the_completion_time(): void
    {
        $manager = User::factory()->manager()->create();
        $job = Job::factory()->status(JobStatus::InProgress)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/jobs/{$job->id}/status", ['status' => 'completed'])->assertOk();

        $this->assertNotNull($job->fresh()->completed_at);
    }

    public function test_a_manager_can_assign_a_job_to_a_technician(): void
    {
        $manager = User::factory()->manager()->create();
        $technician = User::factory()->technician()->create();
        $job = Job::factory()->create();

        Sanctum::actingAs($manager);

        $this->postJson("/api/jobs/{$job->id}/assign", ['assigned_to' => $technician->id])
            ->assertOk()
            ->assertJsonPath('data.assigned_to.id', $technician->id);
    }

    public function test_only_an_admin_can_delete_a_job(): void
    {
        $job = Job::factory()->create();

        Sanctum::actingAs(User::factory()->manager()->create());
        $this->deleteJson("/api/jobs/{$job->id}")->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/jobs/{$job->id}")->assertNoContent();

        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
    }

    public function test_the_status_history_is_returned_for_a_job(): void
    {
        $manager = User::factory()->manager()->create();
        $job = Job::factory()->status(JobStatus::Scheduled)->create();

        $job->statusChanges()->create([
            'user_id' => $manager->id,
            'from_status' => 'new',
            'to_status' => 'scheduled',
            'note' => 'Booked with the customer',
        ]);

        Sanctum::actingAs($manager);

        $response = $this->getJson("/api/jobs/{$job->id}/history")->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Booked with the customer', $response->json('data.0.note'));
        $this->assertSame($manager->name, $response->json('data.0.changed_by'));
    }
}
