<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create a test user
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->command->info('Created test user: test@example.com');

        // Run other seeders
        $this->call([
            ProjectSeeder::class,
            KeySeeder::class,
            LabelSeeder::class,
        ]);
    }
}
