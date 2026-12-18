<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Customer> */
class CustomerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Nile Cooling Co',
                'Delta Home Appliances',
                'Al Ahram Maintenance',
                'Green Valley Hotel',
                'El Nasr Bakery',
                'Cairo Fresh Market',
                'Nour Dental Clinic',
                'Sunrise Pharmacy',
                'El Waha Restaurant',
                'Modern Office Supply',
                'Tanta Textile Works',
                'Alexandria Cold Stores',
                'Family Care Center',
                'El Obour Printing House',
            ]),
            'phone' => fake()->numerify('01#########'),
            'email' => fake()->unique()->companyEmail(),
            'address' => fake()->numberBetween(1, 90).' '.fake()->randomElement([
                'El Gaish Street', 'Gomhoria Street', 'Saad Zaghloul Street', 'El Bahr Street',
                'Port Said Street', 'Nile Corniche', 'Salah Salem Street', 'El Horreya Road',
            ]),
            'city' => fake()->randomElement(['Shebin El Kom', 'Cairo', 'Giza', 'Tanta', 'Alexandria']),
            'notes' => null,
        ];
    }
}
