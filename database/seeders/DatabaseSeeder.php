<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $users = [
            [
                'name' => 'Admin',
                'username' => 'admin',
                'role' => 'admin',
                'password' => '$apr1$gF6TokP2$KlIufHnD.oDtAtdA.F7Zy.',
            ],
            [
                'name' => 'Manager',
                'username' => 'manager',
                'role' => 'manager',
                'password' => '$apr1$SeEEF5d.$o05/uORrl1XIx4u4/E74U/',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['username' => $user['username']],
                $user + [
                    'has_login' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
