<?php

namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['phone' => '0990000000'], 
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123@frso768'),
                'role' => 'admin', 
            ]
        );
    }
    }

