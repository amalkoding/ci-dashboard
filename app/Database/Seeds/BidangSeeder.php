<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;
use App\Models\BidangModel;

class BidangSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();
        $bidangModel = new BidangModel();

        // Map nama lengkap SPI → bidang (hanya untuk anggota SPI yang punya bidang)
        $spiBidangMap = [
            'desri_yanto'           => 'Manajemen Sumber Daya Manusia',
            'yuli_asmara_triputra'  => 'Hukum',
            'kurnia_widya_oktarini' => 'Ketatalaksanaan',
            'radius_pranoto'        => 'Manajemen Aset',
            'tiara_nurpratiwi'      => 'Akuntansi/Keuangan',
        ];

        foreach ($spiBidangMap as $username => $namaBidang) {
            // Ambil user_id berdasarkan username
            $user = $userModel->where('username', $username)->first();
            if ($user) {
                $bidangModel->insert([
                    'user_id'     => $user['id'],
                    'nama_bidang' => $namaBidang
                ]);
            }
        }
    }
}
