<?php

namespace Database\Seeders;

use App\Enums\JobPriority;
use App\Enums\JobStatus;
use App\Models\Customer;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data for a small field-service company: three roles, a dozen customers
     * and jobs spread across every status so the API returns something worth reading.
     */
    public function run(): void
    {
        // Seeding runs on every deploy; only fill an empty database.
        if (User::query()->exists()) {
            $this->command?->info('Demo data already present, skipping.');

            return;
        }

        $password = Hash::make('password');

        $admin = User::create([
            'name' => 'Abdelkreem Frahat',
            'email' => 'admin@fieldops.test',
            'password' => $password,
            'role' => 'admin',
            'phone' => '01000000001',
        ]);

        $manager = User::create([
            'name' => 'Mona Adel',
            'email' => 'manager@fieldops.test',
            'password' => $password,
            'role' => 'manager',
            'phone' => '01000000002',
        ]);

        $technicians = collect([
            ['name' => 'Hassan Ali', 'email' => 'hassan@fieldops.test', 'phone' => '01000000003'],
            ['name' => 'Yara Samir', 'email' => 'yara@fieldops.test', 'phone' => '01000000004'],
            ['name' => 'Omar Fathy', 'email' => 'omar@fieldops.test', 'phone' => '01000000005'],
        ])->map(fn (array $attributes) => User::create([
            ...$attributes,
            'password' => $password,
            'role' => 'technician',
        ]));

        $customers = Customer::factory()->count(12)->create();

        $plan = [
            [JobStatus::New, null, null],
            [JobStatus::New, JobPriority::High, 0],
            [JobStatus::Scheduled, JobPriority::Normal, 1],
            [JobStatus::Scheduled, JobPriority::High, 2],
            [JobStatus::InProgress, JobPriority::Normal, 0],
            [JobStatus::InProgress, JobPriority::High, 1],
            [JobStatus::Completed, JobPriority::Normal, 2],
            [JobStatus::Completed, JobPriority::Low, 0],
            [JobStatus::Cancelled, JobPriority::Low, null],
        ];

        foreach ($customers as $index => $customer) {
            $jobsForCustomer = $index < 3 ? 3 : 2;

            for ($i = 0; $i < $jobsForCustomer; $i++) {
                [$status, $priority, $technicianIndex] = $plan[($index + $i) % count($plan)];

                $job = Job::factory()
                    ->for($customer)
                    ->create([
                        'created_by' => $index % 2 === 0 ? $admin->id : $manager->id,
                        'assigned_to' => $technicianIndex === null ? null : $technicians[$technicianIndex]->id,
                        'status' => $status,
                        'priority' => $priority ?? JobPriority::Normal,
                        'scheduled_at' => $status === JobStatus::New ? null : now()->addDays($i + 1),
                        'completed_at' => $status === JobStatus::Completed ? now()->subDays(2) : null,
                    ]);

                $job->statusChanges()->create([
                    'user_id' => $manager->id,
                    'from_status' => null,
                    'to_status' => JobStatus::New->value,
                    'note' => 'Job created',
                ]);

                if ($status !== JobStatus::New) {
                    $job->statusChanges()->create([
                        'user_id' => $job->assigned_to ?? $manager->id,
                        'from_status' => JobStatus::New->value,
                        'to_status' => $status->value,
                        'note' => 'Seeded demo history',
                    ]);
                }
            }
        }
    }
}
