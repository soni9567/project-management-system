<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'System Admin',
                'email' => 'admin@example.com',
                'password' => 'Admin@12345',
                'role' => 'admin',
            ],
            [
                'name' => 'Project Manager',
                'email' => 'manager@example.com',
                'password' => 'Manager@12345',
                'role' => 'project_manager',
            ],
            [
                'name' => 'Developer',
                'email' => 'developer@example.com',
                'password' => 'Developer@12345',
                'role' => 'developer',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
