<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;

class UserSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();

        $userModel->insert([
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin'
        ]);

        $userModel->insert([
            'username' => 'spi',
            'password' => 'password',
            'role' => 'spi'
        ]);

        $userModel->insert([
            'username' => 'unit_kerja',
            'password' => 'password',
            'role' => 'unit_kerja'
        ]);

        $userModel->insert([
            'username' => 'direktur',
            'password' => 'password',
            'role' => 'direktur'
        ]);

        $userModel->insert([
            'username' => 'auditor',
            'password' => 'password',
            'role' => 'auditor'
        ]);
    }
}
