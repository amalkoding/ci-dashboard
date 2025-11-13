<?php

namespace App\Models;

use CodeIgniter\Model;

class TemuanModel extends Model
{
    protected $table = 'temuans';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $allowedFields = [
        'auditor_id',
        'judul',
        'jumlah_keg',
        'nominal',
        'rekomendasi',
        'isi_temuan_spi',
        'jangka_waktu',
        'jenis_temuan',
        'unit_kerja_terkait_id',
        'bidang_spi_id',
        'tanggapan_auditee_update',
        'tanggal_tindak_lanjut',
        'dokumen_pendukung',
        'status_spi',
        'verifikator',
        'auditor_spi_id',
        'komentar_spi' // Tambahan: Field untuk komentar SPI (wajib saat verifikasi)
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validasi dasar
    protected $validationRules = [
        'auditor_id' => 'required|integer|greater_than[0]',
        'judul' => 'required|min_length[3]|max_length[255]',
        'jumlah_keg' => 'permit_empty|integer|greater_than_equal_to[0]',
        'nominal' => 'permit_empty|numeric|greater_than_equal_to[0]',
        'rekomendasi' => 'permit_empty|min_length[10]',
        'isi_temuan_spi' => 'required|min_length[10]',
        'jangka_waktu' => 'permit_empty|valid_date',
        'jenis_temuan' => 'required|in_list[administrasi,keuangan]',
        'unit_kerja_terkait_id' => 'permit_empty|integer|greater_than[0]',
        'bidang_spi_id' => 'permit_empty|integer|greater_than[0]',
        'tanggapan_auditee_update' => 'permit_empty|min_length[10]',
        'tanggal_tindak_lanjut' => 'permit_empty|valid_date',
        'dokumen_pendukung' => 'permit_empty|max_length[255]',
        'status_spi' => 'required|in_list[BELUM DI TINDAKLANJUTI,DALAM PROSES TINDAK LANJUT,SESUAI REKOMENDASI,TIDAK DAPAT DI TINDAK LANJUT]',
        'verifikator' => 'permit_empty|in_list[0,1]',
        'auditor_spi_id' => 'permit_empty|integer|greater_than[0]',
        'komentar_spi' => 'permit_empty|min_length[10]', // Tambahan: Validasi komentar SPI (permit_empty karena wajib hanya saat verifikasi, min 10 char jika diisi)
    ];

    protected $validationMessages = [
        'auditor_id' => [
            'required' => 'Auditor wajib dipilih.',
            'integer' => 'ID Auditor harus berupa angka bulat.',
            'greater_than' => 'ID Auditor harus lebih dari 0.',
        ],
        'judul' => [
            'required' => 'Judul temuan wajib diisi.',
            'min_length' => 'Judul temuan minimal 3 karakter.',
            'max_length' => 'Judul temuan maksimal 255 karakter.',
        ],
        'jumlah_keg' => [
            'integer' => 'Jumlah kegiatan harus berupa angka bulat.',
            'greater_than_equal_to' => 'Jumlah kegiatan tidak boleh kurang dari 0.',
        ],
        'nominal' => [
            'numeric' => 'Nominal harus berupa angka yang valid.',
            'greater_than_equal_to' => 'Nominal tidak boleh kurang dari 0.',
        ],
        'rekomendasi' => [
            'min_length' => 'Rekomendasi minimal 10 karakter.',
        ],
        'isi_temuan_spi' => [
            'required' => 'Isi temuan SPI wajib diisi.',
            'min_length' => 'Isi temuan SPI minimal 10 karakter.',
        ],
        'jangka_waktu' => [
            'valid_date' => 'Jangka waktu harus berupa tanggal yang valid.',
        ],
        'jenis_temuan' => [
            'required' => 'Jenis temuan wajib dipilih.',
            'in_list' => 'Jenis temuan harus administrasi atau keuangan.',
        ],
        'unit_kerja_terkait_id' => [
            'integer' => 'ID Unit Kerja harus berupa angka bulat.',
            'greater_than' => 'ID Unit Kerja harus lebih dari 0.',
        ],
        'bidang_spi_id' => [
            'integer' => 'ID Bidang SPI harus berupa angka bulat.',
            'greater_than' => 'ID Bidang SPI harus lebih dari 0.',
        ],
        'tanggapan_auditee_update' => [
            'min_length' => 'Tanggapan auditee minimal 10 karakter.',
        ],
        'tanggal_tindak_lanjut' => [
            'valid_date' => 'Tanggal tindak lanjut harus berupa tanggal yang valid.',
        ],
        'dokumen_pendukung' => [
            'max_length' => 'Dokumen pendukung maksimal 255 karakter.',
        ],
        'status_spi' => [
            'required' => 'Status SPI wajib dipilih.',
            'in_list' => 'Status SPI harus salah satu dari opsi yang tersedia.',
        ],
        'verifikator' => [
            'in_list' => 'Verifikator harus 0 atau 1.',
        ],
        'auditor_spi_id' => [
            'integer' => 'ID SPI harus berupa angka bulat.',
            'greater_than' => 'ID SPI harus lebih dari 0.',
        ],
        'komentar_spi' => [ // Tambahan: Messages untuk komentar SPI
            'min_length' => 'Komentar SPI minimal 10 karakter.',
        ],
    ];

    // Callback untuk cek auditor exists
    public function auditorExists(int $auditorId): bool
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($auditorId);
        return !empty($user);
    }

    // Callback untuk cek spi exists
    public function spiExists(int $spiId): bool
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($spiId);
        return !empty($user);
    }

    // Callback untuk unique judul per auditor
    public function uniqueJudulPerAuditor(string $str, ?string $params = null): bool
    {
        if (empty($str)) {
            return false;
        }

        $params = explode(',', $params ?? '');
        $auditorId = isset($params[0]) ? (int) $params[0] : 0;
        $excludeId = isset($params[1]) ? (int) $params[1] : null;

        if ($auditorId === 0 || !$this->hasAuditorRole($auditorId)) {
            return false;
        }

        $builder = $this->where('judul', $str)->where('auditor_id', $auditorId);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() === 0;
    }

    // Method untuk cek role auditor
    public function hasAuditorRole(int $auditorId): bool
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($auditorId);
        return !empty($user) && $user['role'] === 'auditor';
    }

    // Method untuk cek role spi
    public function hasSpiRole(int $spiId): bool
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($spiId);
        return !empty($user) && $user['role'] === 'spi';
    }

    /**
     * Get all temuans with full details, filtered by role
     * @param string $role
     * @param int $userId
     * @return array
     */
    public function getTemuansWithDetailsByRole(string $role, int $userId): array
    {
        $builder = $this->select('temuans.*, u.username as auditor_username, us.username as auditor_spi_username, units.nama_unit as nama_unit, bidangs.nama_bidang as nama_bidang')
            ->join('users u', 'u.id = temuans.auditor_id', 'left')
            ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
            ->join('units', 'units.id = temuans.unit_kerja_terkait_id', 'left')
            ->join('bidangs', 'bidangs.id = temuans.bidang_spi_id', 'left');

        // Filter berdasarkan role
        if ($role === 'auditor') {
            $builder->where('temuans.auditor_id', $userId);
        } elseif ($role === 'spi') {
            // Untuk SPI, tampilkan semua (tidak ada filter)
        } elseif ($role === 'unit_kerja') {
            $unitModel = new \App\Models\UnitModel();
            $unit = $unitModel->where('user_id', $userId)->first();
            if (!$unit) {
                return [];
            }
            $builder->where('temuans.unit_kerja_terkait_id', $unit['id']);
        } elseif (!in_array($role, ['admin', 'direktur'])) {
            // Unauthorized, return empty
            return [];
        }
        // Admin dan Direktur bisa lihat semua

        return $builder->findAll();
    }

    /**
     * Get temuan by ID, filtered by role
     * @param int $id
     * @param string $role
     * @param int $userId
     * @return array|null
     */
    public function getTemuanByIdWithDetails(int $id, string $role, int $userId): ?array
    {
        $builder = $this->select('temuans.*, u.username as auditor_username, us.username as auditor_spi_username, units.nama_unit as nama_unit, bidangs.nama_bidang as nama_bidang')
            ->join('users u', 'u.id = temuans.auditor_id', 'left')
            ->join('users us', 'us.id = temuans.auditor_spi_id', 'left')
            ->join('units', 'units.id = temuans.unit_kerja_terkait_id', 'left')
            ->join('bidangs', 'bidangs.id = temuans.bidang_spi_id', 'left')
            ->where('temuans.id', $id);

        // Filter berdasarkan role
        if ($role === 'auditor') {
            $builder->where('temuans.auditor_id', $userId);
        } elseif ($role === 'spi') {
            $builder->where('temuans.auditor_spi_id', $userId);
        } elseif ($role === 'unit_kerja') {
            $unitModel = new \App\Models\UnitModel();
            $unit = $unitModel->where('user_id', $userId)->first();
            if (!$unit) {
                return null;
            }
            $builder->where('temuans.unit_kerja_terkait_id', $unit['id']);
        } elseif (!in_array($role, ['admin', 'direktur'])) {
            return null;
        }
        // Admin dan Direktur bisa lihat semua

        return $builder->first();
    }

    /**
     * Get allowed fields for update based on role
     * @param string $role
     * @return array
     */
    public function getAllowedFieldsByRole(string $role): array
    {
        $fullFields = $this->allowedFields;
        switch ($role) {
            case 'admin':
            case 'spi':
                return $fullFields;
            case 'unit_kerja':
                return ['tanggapan_auditee_update', 'tanggal_tindak_lanjut', 'dokumen_pendukung'];
            default:
                return []; // Read-only roles
        }
    }

    // Other methods remain the same...
    public function getTemuanByAuditorId(int $auditorId): ?array
    {
        return $this->where('auditor_id', $auditorId)->first();
    }

    public function getTemuanByJudul(string $judul): ?array
    {
        return $this->where('judul', $judul)->first();
    }

    public function getTemuansByAuditor(int $auditorId): array
    {
        return $this->where('auditor_id', $auditorId)->findAll();
    }

    public function getTemuansByStatus(string $status): array
    {
        return $this->where('status_spi', $status)->findAll();
    }

    public function getTemuansByJenis(string $jenis): array
    {
        return $this->where('jenis_temuan', $jenis)->findAll();
    }
}
