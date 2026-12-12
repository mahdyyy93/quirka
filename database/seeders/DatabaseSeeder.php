<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ])->assignRole('admin');

        $customerUser = User::factory()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
        ]);
        $customerUser->assignRole('customer');

        Customer::create([
            'user_id' => $customerUser->id,
            'name' => $customerUser->name,
            'email' => $customerUser->email,
        ]);

        User::factory()->create([
            'name' => 'Featured Artist',
            'email' => 'artist@example.com',
        ])->assignRole('artist');

        if (app()->environment(['local', 'testing'])) {
            $this->call(CatalogSampleSeeder::class);
        }
    }
}
