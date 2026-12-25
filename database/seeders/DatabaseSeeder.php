<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;


class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Category::firstOrCreate(['name' => 'Programming']);
        Category::firstOrCreate(['name' => 'Software Engineering']);
        Category::firstOrCreate(['name' => 'Fiction']);
        // User::factory(10)->create();
       $this->call([AdminSeeder::class]);
        User::firstOrCreate([
            'phone'=>'0990000001',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password'=>bcrypt('password'),
            'role'=>'borrower'
        ]);
    }
}
