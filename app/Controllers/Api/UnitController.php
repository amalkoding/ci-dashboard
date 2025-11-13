<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UnitModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

class UnitController extends BaseController
{
    use ResponseTrait;

    protected $unitModel;
    protected $userModel;

    public function __construct()
    {
        $this->unitModel = new UnitModel();
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $units = $this->unitModel->getUnitsWithUser();
        return $this->respond(['data' => $units], ResponseInterface::HTTP_OK);
    }

    public function show($id = null)
    {
        $unit = $this->unitModel->select('units.*, users.username')->join('users', 'users.id = units.user_id')->find($id);
        if (!$unit) {
            return $this->failNotFound('Unit tidak ditemukan');
        }
        return $this->respond(['data' => $unit], ResponseInterface::HTTP_OK);
    }

    public function create()
    {
        $data = $this->request->getJSON(true);

        $rules = [
            'user_id' => 'required|integer|greater_than[0]',
            'nama_unit' => 'required|min_length[3]|max_length[100]',
        ];

        $messages = [
            'user_id' => [
                'required' => 'User wajib dipilih.',
                'integer' => 'ID User harus berupa angka bulat.',
                'greater_than' => 'ID User harus lebih dari 0.',
            ],
            'nama_unit' => [
                'required' => 'Nama unit wajib diisi.',
                'min_length' => 'Nama unit minimal 3 karakter.',
                'max_length' => 'Nama unit maksimal 100 karakter.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userId = (int) $data['user_id'];
        if (!$this->unitModel->userExists($userId)) {
            return $this->failValidationErrors(['user_id' => 'User dengan ID tersebut tidak ditemukan.']);
        }
        if (!$this->unitModel->hasUserRole($userId)) {
            return $this->failValidationErrors(['user_id' => 'User harus memiliki role unit_kerja.']);
        }

        if (!$this->unitModel->uniqueUnitName($data['nama_unit'], (string) $userId)) {
            return $this->failValidationErrors(['nama_unit' => 'Nama unit sudah digunakan untuk user ini.']);
        }

        $unitData = [
            'user_id' => $userId,
            'nama_unit' => $data['nama_unit'],
        ];

        try {
            if ($this->unitModel->save($unitData)) {
                return $this->respondCreated(['message' => 'Unit berhasil dibuat']);
            }
            return $this->failServerError('Gagal menyimpan data unit ke database');
        } catch (Exception $e) {
            log_message('error', 'Create Unit Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menyimpan unit: ' . $e->getMessage());
        }
    }

    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        $existingUnit = $this->unitModel->find($id);
        if (!$existingUnit) {
            return $this->failNotFound('Unit tidak ditemukan');
        }

        $rules = [
            'user_id' => 'required|integer|greater_than[0]',
            'nama_unit' => 'required|min_length[3]|max_length[100]',
        ];

        $messages = [
            'user_id' => [
                'required' => 'User wajib dipilih.',
                'integer' => 'ID User harus berupa angka bulat.',
                'greater_than' => 'ID User harus lebih dari 0.',
            ],
            'nama_unit' => [
                'required' => 'Nama unit wajib diisi.',
                'min_length' => 'Nama unit minimal 3 karakter.',
                'max_length' => 'Nama unit maksimal 100 karakter.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userId = (int) $data['user_id'];
        if (!$this->unitModel->userExists($userId)) {
            return $this->failValidationErrors(['user_id' => 'User dengan ID tersebut tidak ditemukan.']);
        }
        if (!$this->unitModel->hasUserRole($userId)) {
            return $this->failValidationErrors(['user_id' => 'User harus memiliki role unit_kerja.']);
        }

        if (!$this->unitModel->uniqueUnitName($data['nama_unit'], $userId . ',' . $id)) {
            return $this->failValidationErrors(['nama_unit' => 'Nama unit sudah digunakan untuk user ini.']);
        }

        $unitData = [
            'id' => $id,
            'user_id' => $userId,
            'nama_unit' => $data['nama_unit'],
        ];

        try {
            if ($this->unitModel->save($unitData)) {
                return $this->respond(['message' => 'Unit berhasil diperbarui'], ResponseInterface::HTTP_OK);
            }
            return $this->failServerError('Gagal memperbarui data unit di database');
        } catch (Exception $e) {
            log_message('error', 'Update Unit Error: ' . $e->getMessage());
            return $this->failServerError('Error saat memperbarui unit: ' . $e->getMessage());
        }
    }

    public function delete($id = null)
    {
        $unit = $this->unitModel->find($id);
        if (!$unit) {
            return $this->failNotFound('Unit tidak ditemukan');
        }

        try {
            if ($this->unitModel->delete($id)) {
                return $this->respondDeleted(['message' => 'Unit berhasil dihapus']);
            }
            return $this->failServerError('Gagal menghapus unit dari database');
        } catch (Exception $e) {
            log_message('error', 'Delete Unit Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus unit: ' . $e->getMessage());
        }
    }

    public function data()
    {
        $postData = $this->request->getPost();
        $draw = $postData['draw'] ?? 1;
        $start = $postData['start'] ?? 0;
        $length = $postData['length'] ?? 10;
        $searchValue = $postData['search']['value'] ?? '';

        // Builder untuk data utama dengan join
        $dataBuilder = $this->unitModel->builder();
        $dataBuilder->select('units.*, u.username as username'); // Alias 'u' untuk users, hindari 'users'
        $dataBuilder->join('users u', 'u.id = units.user_id', 'left'); // Alias 'u' untuk users

        if (!empty($searchValue)) {
            $dataBuilder->groupStart()
                ->like('units.nama_unit', $searchValue)
                ->orLike('u.username', $searchValue)
                ->groupEnd();
        }

        // Sorting
        $order = $postData['order'][0] ?? null;
        if ($order) {
            $columnIdx = $order['column'];
            $column = $postData['columns'][$columnIdx]['data'];
            if ($column === 'username') {
                $column = 'u.username';
            }
            $dir = $order['dir'];
            $dataBuilder->orderBy($column, $dir);
        }

        // Total records (tanpa filter, tanpa join untuk sederhana)
        $totalBuilder = clone $this->unitModel->builder();
        $totalRecords = $totalBuilder->countAllResults();

        // Filtered count (dengan filter, tapi tanpa join penuh)
        $filteredBuilder = clone $dataBuilder;
        $filteredBuilder->select('COUNT(DISTINCT units.id) as count'); // DISTINCT untuk hindari duplikat
        $filteredBuilder->groupBy('units.id'); // Pastikan no duplikat
        $filteredCount = $filteredBuilder->get()->getRowArray()['count'] ?? 0;

        // Data untuk display (limit)
        $dataBuilder->limit($length, $start);
        $units = $dataBuilder->get()->getResultArray();

        $response = [
            'draw'            => (int)$draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => $units,
        ];

        return $this->respond($response, ResponseInterface::HTTP_OK);
    }

    public function deleteAll()
    {
        $ids = $this->request->getPost('ids');
        if (empty($ids) || !is_array($ids)) {
            return $this->failValidationErrors(['ids' => 'Tidak ada ID yang dipilih untuk dihapus']);
        }

        try {
            $this->unitModel->whereIn('id', $ids)->delete();
            return $this->respondDeleted(['message' => 'Unit terpilih berhasil dihapus']);
        } catch (Exception $e) {
            log_message('error', 'Delete All Units Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus unit: ' . $e->getMessage());
        }
    }
}
