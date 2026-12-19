<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Customer> */
class CustomerFactory extends Factory
{
    private static int $counter = 0;

    private static array $names = [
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
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $i = self::$counter++;
        $streets = [
            'El Gaish Street', 'Gomhoria Street', 'Saad Zaghloul Street', 'El Bahr Street',
            'Port Said Street', 'Nile Corniche', 'Salah Salem Street', 'El Horreya Road',
        ];
        $cities = ['Shebin El Kom', 'Cairo', 'Giza', 'Tanta', 'Alexandria'];

        $name = self::$names[$i % count(self::$names)];
        if ($i >= count(self::$names)) {
            $name .= ' ' . ($i + 1);
        }

        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));

        return [
            'name' => $name,
            'phone' => '01' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
            'email' => 'contact' . ($i + 1) . '@' . $slug . '.test',
            'address' => random_int(1, 90) . ' ' . $streets[$i % count($streets)],
            'city' => $cities[$i % count($cities)],
            'notes' => null,
        ];
    }
}
