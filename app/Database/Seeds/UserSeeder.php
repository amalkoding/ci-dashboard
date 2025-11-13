<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;

class UserSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();

        // ==================================================================
        // 1. DIREKTUR (1 user)
        // ==================================================================
        $userModel->insert([
            'username' => 'direktur',
            'password' => 'password',
            'role'     => 'direktur'
        ]);

        // ==================================================================
        // 2. UNIT KERJA (21 user)
        // ==================================================================
        $unitKerja = [
            'Jurusan Teknik Sipil',
            'Jurusan Teknik Mesin',
            'Jurusan Teknik Elektro',
            'Jurusan Teknik Kimia',
            'Jurusan Akuntansi',
            'Jurusan Administrasi Bisnis',
            'Jurusan Teknik Komputer',
            'Jurusan Manajemen Informatika',
            'Jurusan Bahasa dan Pariwisata',
            'Jurusan Rekayasa Teknologi dan Bisnis Pertanian',
            'Pusat Penelitian dan Pengabdian kepada Masyarakat',
            'Bagian Akademik dan Kemahasiswaan',
            'Bagian Keuangan dan Umum',
            'Pusat Penjaminan Mutu dan Pengembangan Pembelajaran',
            'UPA Perpustakaan',
            'UPA Bahasa',
            'UPA Teknologi Informasi dan Komunikasi',
            'UPA Perawatan dan Perbaikan',
            'UPA Pengembangan Karier dan Kewirausahaan',
            'UPA Layanan Uji Kompetensi',
            'UPA Pengembangan Teknologi dan Produk'
        ];

        foreach ($unitKerja as $uk) {
            $username = strtolower(str_replace([' ', '(', ')'], '_', $uk));
            $username = preg_replace('/[^a-z0-9_]/', '', $username);
            $username = substr($username, 0, 50); // max 50 char sesuai migration

            $userModel->insert([
                'username' => $username,
                'password' => 'password',
                'role'     => 'unit_kerja'
            ]);
        }

        // ==================================================================
        // 3. TIM SPI (7 user)
        // ==================================================================
        $spiTeam = [
            // username              | role
            ['edwin_frymaruwah',      'admin'],
            ['sulastriani',           'admin'],
            ['desri_yanto',           'spi'],
            ['yuli_asmara_triputra',  'spi'], // koreksi spasi jadi underscore
            ['kurnia_widya_oktarini', 'spi'], // koreksi spasi
            ['radius_pranoto',        'spi'],
            ['tiara_nurpratiwi',      'spi'],
        ];

        foreach ($spiTeam as $spi) {
            $userModel->insert([
                'username' => $spi[0],
                'password' => 'password',
                'role'     => $spi[1]
            ]);
        }

        // ==================================================================
        // 4. AUDITOR EKSTERNAL (5 user)
        // ==================================================================
        $auditorEksternal = [
            'BPK',
            'BPKP',
            'Itjen',
            'KAP',
            'SPI'
        ];

        foreach ($auditorEksternal as $aud) {
            $username = strtolower(str_replace([' ', '(', ')'], '_', $aud));
            $username = preg_replace('/[^a-z0-9_]/', '', $username);
            $username = substr($username, 0, 50);

            $userModel->insert([
                'username' => $username,
                'password' => 'password',
                'role'     => 'auditor'
            ]);
        }
    }
}
