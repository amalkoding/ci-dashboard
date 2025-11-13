<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;
use App\Models\UnitModel;

class UnitSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();
        $unitModel = new UnitModel();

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
            // Generate username sama seperti di UserSeeder
            $username = strtolower(str_replace([' ', '(', ')'], '_', $uk));
            $username = preg_replace('/[^a-z0-9_]/', '', $username);
            $username = substr($username, 0, 50); // max 50 char

            // Ambil user_id berdasarkan username
            $user = $userModel->where('username', $username)->first();
            if ($user) {
                $unitModel->insert([
                    'user_id'    => $user['id'],
                    'nama_unit'  => $uk
                ]);
            }
        }
    }
}
