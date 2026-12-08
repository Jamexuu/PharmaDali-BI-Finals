<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admins = [
            [
                'admin_id' => 'ADM-0001-A',
                'name' => 'PharmaDali Admin',
                'email' => 'admin@pharmadali.com',
                'password' => 'admin123',
            ],
            [
                'admin_id' => 'ADM-0002-B',
                'name' => 'Maria Santos',
                'email' => 'pharmacist@pharmadali.com',
                'password' => 'pharma123',
            ],
        ];

        foreach ($admins as $admin) {
            User::updateOrCreate(
                ['admin_id' => $admin['admin_id']],
                [
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'email_verified_at' => now(),
                    'password' => Hash::make($admin['password']),
                ]
            );
        }

        $this->call([
            MedicineSeeder::class,
            DummyPharmacyDataSeeder::class,
        ]);
    }
}
