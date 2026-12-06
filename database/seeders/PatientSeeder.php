<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;

class PatientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();
        $faker->addProvider(new \Faker\Provider\ar_EG\Person($faker));
        $patients = [];

        for ($i = 1; $i <= 20; $i++) {
            $patients[] = [
                'id' => $i,
                'name' => $faker->firstName,
                'father_name' => $faker->lastName,
                'last_name' => $faker->lastName,
                'phone' => $faker->phoneNumber,
                'age' => $faker->numberBetween(18, 65),
                'job_type' => $faker->randomElement(['civilian', 'militant', 'retired']),
                'job_category' => $faker->randomElement([0, 1]),
                'rank' => $faker->numberBetween(1, 5),
                'nid' => $faker->numerify('####-##-####'),
                'branch_id' => $faker->numberBetween(1, 3),
                'province_id' => 1,
                'district_id' => 110,
                'relation_id' => $faker->numberBetween(1, 3),
                'referred_by' => $faker->numberBetween(1, 3),
                'created_at' => $faker->dateTimeBetween('2023-07-01', '2024-07-30')->format('Y-m-d H:i:s'),
                'updated_at' => $faker->dateTimeBetween('2023-07-01', '2024-07-30')->format('Y-m-d H:i:s'),
            ];
        }

        foreach ($patients as $patient) {
            Patient::create($patient);
        }
    }
}
