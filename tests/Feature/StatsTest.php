<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_sees_the_dispatch_summary(): void
    {
        Job::factory()->status(JobStatus::New)->count(2)->create();
        Job::factory()->status(JobStatus::InProgress)->create();
        Job::factory()->status(JobStatus::Completed)->create(['completed_at' => now()]);

        Sanctum::actingAs(User::factory()->manager()->create());

        $this->getJson('/api/stats/summary')
            ->assertOk()
            ->assertJsonPath('data.jobs_by_status.new', 2)
            ->assertJsonPath('data.jobs_by_status.in_progress', 1)
            ->assertJsonPath('data.open_jobs', 3)
            ->assertJsonPath('data.completed_last_7_days', 1);
    }

    public function test_a_technician_cannot_read_the_summary(): void
    {
        Sanctum::actingAs(User::factory()->technician()->create());

        $this->getJson('/api/stats/summary')->assertForbidden();
    }
}
