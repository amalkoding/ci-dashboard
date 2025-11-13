<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\TemuanModel;
use App\Models\UserModel;
use App\Models\UnitModel;
use App\Models\BidangModel; // Asumsi BidangModel ada untuk bidang_spi
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

class TemuanController extends BaseController
{
    use ResponseTrait;

    protected $temuanModel;
    protected $userModel;
    protected $unitModel;
    protected $bidangModel;
    protected $role;
    protected $userId;

    public function __construct()
    {
        $this->temuanModel = new TemuanModel();
        $this->userModel = new UserModel();
        $this->unitModel = new UnitModel();
        $this->bidangModel = new BidangModel();

        // Ambil dari session (asumsi auth middleware set session)
        $this->role = session()->get('role');
        $this->userId = session()->get('user_id');

        if (!$this->role || !$this->userId) {
            return $this->failUnauthorized('Autentikasi diperlukan.');
        }
    }

    public function index()
    {
        $temuans = $this->temuanModel->getTemuansWithDetailsByRole($this->role, $this->userId);
        return $this->respond(['data' => $temuans], ResponseInterface::HTTP_OK);
    }

    public function show($id = null)
    {
        $temuan = $this->temuanModel->getTemuanByIdWithDetails((int)$id, $this->role, $this->userId);
        if (!$temuan) {
            return $this->failNotFound('Temuan tidak ditemukan atau akses ditolak');
        }
        return $this->respond(['data' => $temuan], ResponseInterface::HTTP_OK);
    }

    /**
     * Handle file upload for dokumen_pendukung
     */
    private function handleFileUpload(): ?string
    {
        $file = $this->request->getFile('dokumen_pendukung');
        if (!$file || !$file->isValid()) {
            return null;
        }

        $allowedExtensions = ['pdf'];
        $extension = strtolower($file->getClientExtension());
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception('Tipe file tidak diizinkan. Hanya PDF.');
        }

        $newName = 'dok_' . date('YmdHis') . '_' . $file->getRandomName();
        $uploadPath = FCPATH . 'uploads/dokumen/'; // Public access
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        if (!$file->move($uploadPath, $newName)) {
            throw new Exception('Gagal mengupload file: ' . $file->getErrorString());
        }

        return $newName; // Simpan nama file saja
    }

    /**
     * Validasi khusus untuk komentar SPI berdasarkan status
     */
    private function validateKomentarSpi(array $temuanData): array
    {
        // Komentar SPI tidak wajib diisi untuk status apa pun
        return [];
    }

    /**
     * Validasi mandatory fields berdasarkan role dan operation
     */
    private function validateMandatoryFields(array $temuanData, string $operation = 'create', array $existingTemuan = []): array
    {
        $errors = [];

        // Fields wajib untuk role spi/admin (create/update)
        $spiAdminRequired = [
            'auditor_id' => 'Auditor wajib dipilih.',
            'judul' => 'Judul wajib diisi.',
            'jumlah_keg' => 'Jumlah Kegiatan wajib diisi.',
            'nominal' => 'Nominal wajib diisi.',
            'rekomendasi' => 'Rekomendasi wajib diisi.',
            'isi_temuan_spi' => 'Isi Temuan SPI wajib diisi.',
            'jangka_waktu' => 'Jangka Waktu wajib diisi.',
            'jenis_temuan' => 'Jenis Temuan wajib dipilih.',
            'unit_kerja_terkait_id' => 'Unit Kerja Terkait wajib dipilih.',
            'bidang_spi_id' => 'Bidang SPI wajib dipilih.',
        ];

        // Fields wajib untuk role unit_kerja (update only)
        $unitKerjaRequired = [
            'tanggapan_auditee_update' => 'Tanggapan Auditee Update wajib diisi.',
            'tanggal_tindak_lanjut' => 'Tanggal Tindak Lanjut wajib diisi.',
            'dokumen_pendukung' => 'Dokumen Pendukung wajib diupload.',
        ];

        if (in_array($this->role, ['spi', 'admin'])) {
            // Sesuaikan dengan allowed fields jika diperlukan, tapi asumsikan semua allowed
            foreach ($spiAdminRequired as $field => $message) {
                if (empty($temuanData[$field] ?? '')) {
                    $errors[$field] = $message;
                }
            }
        }

        if ($this->role === 'unit_kerja' && $operation === 'update') {
            foreach ($unitKerjaRequired as $field => $message) {
                // Untuk dokumen_pendukung, skip jika sudah ada di existing (tidak wajib upload ulang)
                if ($field === 'dokumen_pendukung' && !empty($existingTemuan[$field] ?? '')) {
                    continue;
                }
                if (empty($temuanData[$field] ?? '')) {
                    $errors[$field] = $message;
                }
            }
        }

        return $errors;
    }

    public function create()
    {
        if (!in_array($this->role, ['admin', 'spi'])) {
            return $this->failUnauthorized('Hanya admin atau SPI yang dapat membuat temuan.');
        }

        // Validasi file terpisah
        $fileRules = [
            'dokumen_pendukung' => 'permit_empty|uploaded[dokumen_pendukung]|ext_in[dokumen_pendukung,pdf]|max_size[dokumen_pendukung,2048]',
        ];
        $fileMessages = [
            'dokumen_pendukung' => [
                'ext_in' => 'Tipe file dokumen pendukung harus PDF.',
                'max_size' => 'Ukuran file dokumen pendukung tidak boleh lebih dari 2MB.',
            ],
        ];

        if (!$this->validate($fileRules, $fileMessages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $postData = $this->request->getPost();
        $allowedFields = $this->temuanModel->getAllowedFieldsByRole($this->role);

        // Batasi fields berdasarkan role
        $temuanData = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $postData)) {
                $temuanData[$field] = $postData[$field];
            }
        }

        // Tambahan untuk create: Set default berdasarkan role
        $temuanData['auditor_id'] = (int) ($postData['auditor_id'] ?? 0);
        $temuanData['status_spi'] = $postData['status_spi'] ?? 'BELUM DI TINDAKLANJUTI';
        $temuanData['verifikator'] = isset($postData['verifikator']) ? (int) $postData['verifikator'] : 0;
        $temuanData['komentar_spi'] = $postData['komentar_spi'] ?? '';

        if ($this->role === 'spi') {
            $temuanData['auditor_spi_id'] = $this->userId; // Auto-set untuk SPI
        } else {
            $temuanData['auditor_spi_id'] = (int) ($postData['auditor_spi_id'] ?? 0);
        }

        // Validasi mandatory fields untuk create (spi/admin)
        $mandatoryErrors = $this->validateMandatoryFields($temuanData, 'create');
        if (!empty($mandatoryErrors)) {
            return $this->failValidationErrors($mandatoryErrors);
        }

        // Validasi komentar SPI
        $komentarErrors = $this->validateKomentarSpi($temuanData);
        if (!empty($komentarErrors)) {
            return $this->failValidationErrors($komentarErrors);
        }

        // Gunakan model validation untuk non-file fields
        if (!$this->temuanModel->validate($temuanData)) {
            return $this->failValidationErrors($this->temuanModel->errors());
        }

        $auditorId = $temuanData['auditor_id'];
        if (!$this->temuanModel->auditorExists($auditorId)) {
            return $this->failValidationErrors(['auditor_id' => 'Auditor dengan ID tersebut tidak ditemukan.']);
        }
        if (!$this->temuanModel->hasAuditorRole($auditorId)) {
            return $this->failValidationErrors(['auditor_id' => 'User harus memiliki role auditor.']);
        }

        if (!$this->temuanModel->uniqueJudulPerAuditor($temuanData['judul'], (string) $auditorId)) {
            return $this->failValidationErrors(['judul' => 'Judul temuan sudah digunakan untuk auditor ini.']);
        }

        // Validasi foreign keys opsional
        if (isset($temuanData['unit_kerja_terkait_id']) && $temuanData['unit_kerja_terkait_id']) {
            $unit = $this->unitModel->find($temuanData['unit_kerja_terkait_id']);
            if (!$unit) {
                return $this->failValidationErrors(['unit_kerja_terkait_id' => 'Unit kerja terkait tidak ditemukan.']);
            }
        }

        if (isset($temuanData['bidang_spi_id']) && $temuanData['bidang_spi_id']) {
            $bidang = $this->bidangModel->find($temuanData['bidang_spi_id']);
            if (!$bidang) {
                return $this->failValidationErrors(['bidang_spi_id' => 'Bidang SPI tidak ditemukan.']);
            }
        }

        if (isset($temuanData['auditor_spi_id']) && $temuanData['auditor_spi_id']) {
            if (!$this->temuanModel->spiExists($temuanData['auditor_spi_id'])) {
                return $this->failValidationErrors(['auditor_spi_id' => 'SPI dengan ID tersebut tidak ditemukan.']);
            }
            if (!$this->temuanModel->hasSpiRole($temuanData['auditor_spi_id'])) {
                return $this->failValidationErrors(['auditor_spi_id' => 'User harus memiliki role spi.']);
            }
        }

        // Handle file upload (hanya jika role unit_kerja atau admin, tapi untuk create awal mungkin null)
        $dokumenFile = null;
        try {
            $dokumenFile = $this->handleFileUpload();
        } catch (Exception $e) {
            return $this->failValidationErrors(['dokumen_pendukung' => $e->getMessage()]);
        }
        $temuanData['dokumen_pendukung'] = $dokumenFile;

        try {
            if ($this->temuanModel->save($temuanData)) {
                $newId = $this->temuanModel->getInsertID();
                return $this->respondCreated(['id' => $newId, 'message' => 'Temuan berhasil dibuat']);
            }
            return $this->failServerError('Gagal menyimpan data temuan ke database');
        } catch (Exception $e) {
            // Hapus file jika save gagal
            if ($dokumenFile) {
                $uploadPath = FCPATH . 'uploads/dokumen/' . $dokumenFile;
                if (file_exists($uploadPath)) {
                    unlink($uploadPath);
                }
            }
            log_message('error', 'Create Temuan Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menyimpan temuan: ' . $e->getMessage());
        }
    }

    public function update($id = null)
    {
        $existingTemuan = $this->temuanModel->getTemuanByIdWithDetails((int)$id, $this->role, $this->userId);
        if (!$existingTemuan) {
            return $this->failNotFound('Temuan tidak ditemukan atau akses ditolak');
        }

        if (!in_array($this->role, ['admin', 'spi', 'unit_kerja'])) {
            return $this->failUnauthorized('Hanya admin, SPI, atau Unit Kerja yang dapat mengupdate temuan.');
        }

        // Handle method spoofing for AJAX forms
        $method = $this->request->getMethod(true);
        $isPut = ($method === 'PUT') || ($method === 'POST' && $this->request->getPost('_method') === 'PUT');
        if (!$isPut) {
            return $this->fail('Method not allowed for update');
        }

        // Validasi file terpisah
        $fileRules = [
            'dokumen_pendukung' => 'permit_empty|uploaded[dokumen_pendukung]|ext_in[dokumen_pendukung,pdf]|max_size[dokumen_pendukung,2048]',
        ];
        $fileMessages = [
            'dokumen_pendukung' => [
                'ext_in' => 'Tipe file dokumen pendukung harus PDF.',
                'max_size' => 'Ukuran file dokumen pendukung tidak boleh lebih dari 2MB.',
            ],
        ];

        if (!$this->validate($fileRules, $fileMessages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $postData = $this->request->getPost();
        $allowedFields = $this->temuanModel->getAllowedFieldsByRole($this->role);

        // Mulai dengan data existing untuk memastikan validasi required terpenuhi
        $temuanData = $existingTemuan;
        unset($temuanData['auditor_username'], $temuanData['auditor_spi_username'], $temuanData['nama_unit'], $temuanData['nama_bidang']); // Remove joined fields
        $temuanData['id'] = $id;

        // Override hanya fields yang allowed dan posted
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $postData)) {
                // Khusus untuk checkbox seperti verifikator: jika tidak dikirim (unchecked), anggap 0
                if ($field === 'verifikator') {
                    $temuanData[$field] = isset($postData[$field]) ? (int) $postData[$field] : 0;
                } else {
                    $temuanData[$field] = $postData[$field];
                }
            }
        }

        // Tambahan untuk update: Set default jika tidak ada perubahan (tapi sudah dari existing)
        $temuanData['status_spi'] = $temuanData['status_spi'] ?? $existingTemuan['status_spi'];
        // Hapus default untuk verifikator karena sudah di-handle di atas
        $temuanData['komentar_spi'] = $temuanData['komentar_spi'] ?? $existingTemuan['komentar_spi'];
        // DEBUG: Dump verifikator di sini
        if ($this->role === 'spi') {
            $temuanData['auditor_spi_id'] = $this->userId; // Auto-set untuk SPI
        } else {
            $temuanData['auditor_spi_id'] = $temuanData['auditor_spi_id'] ?? (int) $existingTemuan['auditor_spi_id'];
        }

        // Handle file upload EARLY (sebelum validasi mandatory) untuk memastikan dokumen_pendukung ter-set dengan benar saat validasi
        $dokumenFile = $existingTemuan['dokumen_pendukung'];
        $newFileUploaded = false;
        if (in_array('dokumen_pendukung', $allowedFields)) {
            try {
                $uploadedFile = $this->handleFileUpload();
                if ($uploadedFile) {
                    // Hapus file lama jika ada
                    if ($dokumenFile) {
                        $oldPath = FCPATH . 'uploads/dokumen/' . $dokumenFile;
                        if (file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                    $dokumenFile = $uploadedFile;
                    $newFileUploaded = true;
                }
            } catch (Exception $e) {
                return $this->failValidationErrors(['dokumen_pendukung' => $e->getMessage()]);
            }
        }
        $temuanData['dokumen_pendukung'] = $dokumenFile;

        // Validasi mandatory fields untuk update berdasarkan role (pass existing untuk kondisi khusus)
        $mandatoryErrors = $this->validateMandatoryFields($temuanData, 'update', $existingTemuan);
        if (!empty($mandatoryErrors)) {
            return $this->failValidationErrors($mandatoryErrors);
        }

        // Validasi komentar SPI berdasarkan status yang disubmit (bisa berubah) - HANYA untuk spi/admin
        $komentarErrors = [];
        if (in_array($this->role, ['spi', 'admin'])) {
            $komentarErrors = $this->validateKomentarSpi($temuanData);
        }
        if (!empty($komentarErrors)) {
            return $this->failValidationErrors($komentarErrors);
        }

        // Gunakan model validation untuk non-file fields
        if (!$this->temuanModel->validate($temuanData)) {
            return $this->failValidationErrors($this->temuanModel->errors());
        }

        // Validasi tambahan berdasarkan role
        if (isset($temuanData['auditor_id']) && $temuanData['auditor_id'] != $existingTemuan['auditor_id']) {
            $auditorId = $temuanData['auditor_id'];
            if (!$this->temuanModel->auditorExists($auditorId)) {
                return $this->failValidationErrors(['auditor_id' => 'Auditor dengan ID tersebut tidak ditemukan.']);
            }
            if (!$this->temuanModel->hasAuditorRole($auditorId)) {
                return $this->failValidationErrors(['auditor_id' => 'User harus memiliki role auditor.']);
            }

            if (!$this->temuanModel->uniqueJudulPerAuditor($temuanData['judul'], (string) $auditorId . ',' . $id)) {
                return $this->failValidationErrors(['judul' => 'Judul temuan sudah digunakan untuk auditor ini.']);
            }
        } elseif (isset($temuanData['judul']) && $temuanData['judul'] != $existingTemuan['judul']) {
            // Judul berubah, cek unique dengan auditor lama
            $auditorId = $existingTemuan['auditor_id'];
            if (!$this->temuanModel->uniqueJudulPerAuditor($temuanData['judul'], (string) $auditorId . ',' . $id)) {
                return $this->failValidationErrors(['judul' => 'Judul temuan sudah digunakan untuk auditor ini.']);
            }
        }

        // Validasi foreign keys opsional jika diubah
        if (isset($temuanData['unit_kerja_terkait_id']) && $temuanData['unit_kerja_terkait_id'] && $temuanData['unit_kerja_terkait_id'] != $existingTemuan['unit_kerja_terkait_id']) {
            $unit = $this->unitModel->find($temuanData['unit_kerja_terkait_id']);
            if (!$unit) {
                return $this->failValidationErrors(['unit_kerja_terkait_id' => 'Unit kerja terkait tidak ditemukan.']);
            }
        }

        if (isset($temuanData['bidang_spi_id']) && $temuanData['bidang_spi_id'] && $temuanData['bidang_spi_id'] != $existingTemuan['bidang_spi_id']) {
            $bidang = $this->bidangModel->find($temuanData['bidang_spi_id']);
            if (!$bidang) {
                return $this->failValidationErrors(['bidang_spi_id' => 'Bidang SPI tidak ditemukan.']);
            }
        }

        if (isset($temuanData['auditor_spi_id']) && $temuanData['auditor_spi_id'] && $temuanData['auditor_spi_id'] != $existingTemuan['auditor_spi_id']) {
            if (!$this->temuanModel->spiExists($temuanData['auditor_spi_id'])) {
                return $this->failValidationErrors(['auditor_spi_id' => 'SPI dengan ID tersebut tidak ditemukan.']);
            }
            if (!$this->temuanModel->hasSpiRole($temuanData['auditor_spi_id'])) {
                return $this->failValidationErrors(['auditor_spi_id' => 'User harus memiliki role spi.']);
            }
        }

        try {
            if ($this->temuanModel->save($temuanData)) {
                return $this->respond(['message' => 'Temuan berhasil diperbarui'], ResponseInterface::HTTP_OK);
            }
            // Rollback file jika save gagal
            if ($newFileUploaded && $dokumenFile) {
                $newPath = FCPATH . 'uploads/dokumen/' . $dokumenFile;
                if (file_exists($newPath)) {
                    unlink($newPath);
                }
            }
            return $this->failServerError('Gagal memperbarui data temuan di database');
        } catch (Exception $e) {
            // Rollback seperti di atas
            if ($newFileUploaded && $dokumenFile) {
                $newPath = FCPATH . 'uploads/dokumen/' . $dokumenFile;
                if (file_exists($newPath)) {
                    unlink($newPath);
                }
            }
            log_message('error', 'Update Temuan Error: ' . $e->getMessage());
            return $this->failServerError('Error saat memperbarui temuan: ' . $e->getMessage());
        }
    }

    public function delete($id = null)
    {
        $method = $this->request->getMethod(true);
        $isDelete = ($method === 'DELETE') || ($method === 'POST' && $this->request->getPost('_method') === 'DELETE');
        if (!$isDelete) {
            return $this->fail('Method not allowed for delete');
        }

        if (!in_array($this->role, ['admin', 'spi'])) {
            return $this->failUnauthorized('Hanya admin atau SPI yang dapat menghapus temuan.');
        }

        $temuan = $this->temuanModel->getTemuanByIdWithDetails((int)$id, $this->role, $this->userId);
        if (!$temuan) {
            return $this->failNotFound('Temuan tidak ditemukan atau akses ditolak');
        }

        // Hapus file terkait jika ada
        if ($temuan['dokumen_pendukung']) {
            $filePath = FCPATH . 'uploads/dokumen/' . $temuan['dokumen_pendukung'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        try {
            if ($this->temuanModel->delete($id)) {
                return $this->respondDeleted(['message' => 'Temuan berhasil dihapus']);
            }
            return $this->failServerError('Gagal menghapus temuan dari database');
        } catch (Exception $e) {
            log_message('error', 'Delete Temuan Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus temuan: ' . $e->getMessage());
        }
    }

    public function data()
    {
        $postData = $this->request->getPost();
        $draw = $postData['draw'] ?? 1;
        $start = $postData['start'] ?? 0;
        $length = $postData['length'] ?? 10;
        $searchValue = $postData['search']['value'] ?? '';

        // Builder untuk data utama dengan join lengkap, tapi filter by role
        $builder = $this->temuanModel->builder();
        $builder->select('temuans.*, u.username as auditor_username, us.username as auditor_spi_username, units.nama_unit as nama_unit, bidangs.nama_bidang as nama_bidang, temuans.komentar_spi');
        $builder->join('users u', 'u.id = temuans.auditor_id', 'left');
        $builder->join('users us', 'us.id = temuans.auditor_spi_id', 'left');
        $builder->join('units', 'units.id = temuans.unit_kerja_terkait_id', 'left');
        $builder->join('bidangs', 'bidangs.id = temuans.bidang_spi_id', 'left');

        // Filter berdasarkan role
        if ($this->role === 'auditor') {
            $builder->where('temuans.auditor_id', $this->userId);
        } elseif ($this->role === 'spi') {
            // Untuk SPI, tampilkan semua (tidak ada filter)
        } elseif ($this->role === 'unit_kerja') {
            $unit = $this->unitModel->where('user_id', $this->userId)->first();
            if (!$unit) {
                return $this->respond(['data' => [], 'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0], ResponseInterface::HTTP_OK);
            }
            $builder->where('temuans.unit_kerja_terkait_id', $unit['id']);
        } elseif (!in_array($this->role, ['admin', 'direktur'])) {
            return $this->respond(['data' => [], 'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0], ResponseInterface::HTTP_OK);
        }
        // Admin dan Direktur bisa lihat semua (tidak ada filter)

        if (!empty($searchValue)) {
            $builder->groupStart()
                ->like('temuans.judul', $searchValue)
                ->orLike('temuans.isi_temuan_spi', $searchValue)
                ->orLike('temuans.komentar_spi', $searchValue)
                ->orLike('u.username', $searchValue)
                ->orLike('us.username', $searchValue)
                ->orLike('units.nama_unit', $searchValue)
                ->orLike('bidangs.nama_bidang', $searchValue)
                ->groupEnd();
        }

        // Sorting
        $order = $postData['order'][0] ?? null;
        if ($order) {
            $columnIdx = $order['column'];
            $column = $postData['columns'][$columnIdx]['data'];
            // Map kolom khusus untuk join fields
            $columnMap = [
                'auditor_username' => 'u.username',
                'auditor_spi_username' => 'us.username',
                'nama_unit' => 'units.nama_unit',
                'nama_bidang' => 'bidangs.nama_bidang',
                'komentar_spi' => 'temuans.komentar_spi',
            ];
            $column = $columnMap[$column] ?? 'temuans.' . $column;
            $dir = $order['dir'];
            $builder->orderBy($column, $dir);
        }

        // Total records (tanpa filter, tapi tetap role filter)
        $totalBuilder = clone $builder;
        $totalRecords = $totalBuilder->countAllResults(false);

        // Filtered count
        $filteredBuilder = clone $builder;
        $filteredCount = $filteredBuilder->countAllResults(false);

        // Data untuk display (limit)
        $builder->limit($length, $start);
        $temuans = $builder->get()->getResultArray();

        $response = [
            'draw'            => (int)$draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => $temuans,
        ];

        return $this->respond($response, ResponseInterface::HTTP_OK);
    }

    public function deleteAll()
    {
        if (!in_array($this->role, ['admin', 'spi'])) {
            return $this->failUnauthorized('Hanya admin atau SPI yang dapat menghapus multiple temuan.');
        }

        $ids = $this->request->getPost('ids');
        if (empty($ids) || !is_array($ids)) {
            return $this->failValidationErrors(['ids' => 'Tidak ada ID yang dipilih untuk dihapus']);
        }

        // Hapus file terkait untuk semua ID
        $temuans = $this->temuanModel->whereIn('id', $ids)->findAll();
        foreach ($temuans as $temuan) {
            if ($temuan['dokumen_pendukung']) {
                $filePath = FCPATH . 'uploads/dokumen/' . $temuan['dokumen_pendukung'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }

        try {
            $this->temuanModel->whereIn('id', $ids)->delete();
            return $this->respondDeleted(['message' => 'Temuan terpilih berhasil dihapus']);
        } catch (Exception $e) {
            log_message('error', 'Delete All Temuans Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus temuan: ' . $e->getMessage());
        }
    }
}
