<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserPhoneSeeder extends Seeder
{
    public function run(): void
    {
        // Update the first user (or all users) with a phone number
        // Replace with actual phone number for testing
        $user = User::first();

        if ($user) {
            $user->update([
                'phone_number' => '+639676728441', // Replace with real test number
            ]);

            $this->command->info("Updated user '{$user->name}' with phone number +639676728441");
        } else {
            $this->command->warn('No users found in the database.');
        }
    }
}
