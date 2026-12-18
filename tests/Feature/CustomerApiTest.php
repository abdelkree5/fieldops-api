<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_create_a_customer(): void
    {
        Sanctum::actingAs(User::factory()->manager()->create());

        $this->postJson('/api/customers', [
            'name' => 'Nile Cooling Co',
            'phone' => '01012345678',
            'email' => 'ops@nilecooling.test',
            'address' => '12 El Gaish Street',
            'city' => 'Shebin El Kom',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Nile Cooling Co')
            ->assertJsonPath('data.jobs_count', 0);

        $this->assertDatabaseHas('customers', ['phone' => '01012345678']);
    }

    public function test_creating_a_customer_validates_the_input(): void
    {
        Sanctum::actingAs(User::factory()->manager()->create());

        $this->postJson('/api/customers', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'address']);
    }

    public function test_a_technician_cannot_list_or_create_customers(): void
    {
        Sanctum::actingAs(User::factory()->technician()->create());

        $this->getJson('/api/customers')->assertForbidden();
        $this->postJson('/api/customers', [
            'name' => 'X', 'phone' => '0100', 'address' => 'Y',
        ])->assertForbidden();
    }

    public function test_only_an_admin_can_delete_a_customer(): void
    {
        $customer = Customer::factory()->create();

        Sanctum::actingAs(User::factory()->manager()->create());
        $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/customers/{$customer->id}")->assertNoContent();

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }
}
