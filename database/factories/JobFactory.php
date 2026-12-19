<?php

namespace Database\Factories;

use App\Enums\JobPriority;
use App\Enums\JobStatus;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Job> */
class JobFactory extends Factory
{
    private static int $counter = 0;

    private static array $titles = [
        'AC unit not cooling',
        'Quarterly maintenance visit',
        'Water heater replacement',
        'Electrical panel inspection',
        'Fridge compressor noise',
        'Install split unit',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $i = self::$counter++;

        return [
            'customer_id' => Customer::factory(),
            'created_by' => User::factory()->manager(),
            'assigned_to' => null,
            'title' => self::$titles[$i % count(self::$titles)],
            'description' => 'Reported by the customer on site visit number ' . ($i + 1) . '. Technician to inspect and quote.',
            'status' => JobStatus::New,
            'priority' => JobPriority::cases()[$i % count(JobPriority::cases())],
            'scheduled_at' => null,
            'completed_at' => null,
        ];
    }

    public function assignedTo(User $technician): static
    {
        return $this->state(fn () => ['assigned_to' => $technician->id]);
    }

    public function status(JobStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
