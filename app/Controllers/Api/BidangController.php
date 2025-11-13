<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\BidangModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

class BidangController extends BaseController
{
    use ResponseTrait;

    protected $bidangModel;
    protected $userModel;

    public function __construct()
    {
        $this->bidangModel = new BidangModel();
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $bidangs = $this->bidangModel->getBidangsWithUser();
        return $this->respond(['data' => $bidangs], ResponseInterface::HTTP_OK);
    }

    public function show($id = null)
    {
        $bidang = $this->bidangModel->select('bidangs.*, users.username')->join('users', 'users.id = bidangs.user_id')->find($id);
        if (!$bidang) {
            return $this->failNotFound('Bidang tidak ditemukan');
        }
        return $this->respond(['data' => $bidang], ResponseInterface::HTTP_OK);
    }

    public function create()
    {
        $data = $this->request->getJSON(true);

        $rules = [
            'user_id' => 'required|integer|greater_than[0]',
            'nama_bidang' => 'required|min_length[3]|max_length[100]',
        ];

        $messages = [
            'user_id' => [
                'required' => 'User wajib dipilih.',
                'integer' => 'ID User harus berupa angka bulat.',
                'greater_than' => 'ID User harus lebih dari 0.',
            ],
            'nama_bidang' => [
                'required' => 'Nama bidang wajib diisi.',
                'min_length' => 'Nama bidang minimal 3 karakter.',
                'max_length' => 'Nama bidang maksimal 100 karakter.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userId = (int) $data['user_id'];
        if (!$this->bidangModel->userExists($userId)) {
            return $this->failValidationErrors(['user_id' => 'User dengan ID tersebut tidak ditemukan.']);
        }
        if (!$this->bidangModel->hasUserRole($userId)) {
            return $this->failValidationErrors(['user_id' => 'User harus memiliki role spi.']);
        }

        if (!$this->bidangModel->uniqueBidangName($data['nama_bidang'], (string) $userId)) {
            return $this->failValidationErrors(['nama_bidang' => 'Nama bidang sudah digunakan untuk user ini.']);
        }

        $bidangData = [
            'user_id' => $userId,
            'nama_bidang' => $data['nama_bidang'],
        ];

        try {
            if ($this->bidangModel->save($bidangData)) {
                return $this->respondCreated(['message' => 'Bidang berhasil dibuat']);
            }
            return $this->failServerError('Gagal menyimpan data bidang ke database');
        } catch (Exception $e) {
            log_message('error', 'Create Bidang Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menyimpan bidang: ' . $e->getMessage());
        }
    }

    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        $existingBidang = $this->bidangModel->find($id);
        if (!$existingBidang) {
            return $this->failNotFound('Bidang tidak ditemukan');
        }

        $rules = [
            'user_id' => 'required|integer|greater_than[0]',
            'nama_bidang' => 'required|min_length[3]|max_length[100]',
        ];

        $messages = [
            'user_id' => [
                'required' => 'User wajib dipilih.',
                'integer' => 'ID User harus berupa angka bulat.',
                'greater_than' => 'ID User harus lebih dari 0.',
            ],
            'nama_bidang' => [
                'required' => 'Nama bidang wajib diisi.',
                'min_length' => 'Nama bidang minimal 3 karakter.',
                'max_length' => 'Nama bidang maksimal 100 karakter.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userId = (int) $data['user_id'];
        if (!$this->bidangModel->userExists($userId)) {
            return $this->failValidationErrors(['user_id' => 'User dengan ID tersebut tidak ditemukan.']);
        }
        if (!$this->bidangModel->hasUserRole($userId)) {
            return $this->failValidationErrors(['user_id' => 'User harus memiliki role spi.']);
        }

        if (!$this->bidangModel->uniqueBidangName($data['nama_bidang'], $userId . ',' . $id)) {
            return $this->failValidationErrors(['nama_bidang' => 'Nama bidang sudah digunakan untuk user ini.']);
        }

        $bidangData = [
            'id' => $id,
            'user_id' => $userId,
            'nama_bidang' => $data['nama_bidang'],
        ];

        try {
            if ($this->bidangModel->save($bidangData)) {
                return $this->respond(['message' => 'Bidang berhasil diperbarui'], ResponseInterface::HTTP_OK);
            }
            return $this->failServerError('Gagal memperbarui data bidang di database');
        } catch (Exception $e) {
            log_message('error', 'Update Bidang Error: ' . $e->getMessage());
            return $this->failServerError('Error saat memperbarui bidang: ' . $e->getMessage());
        }
    }

    public function delete($id = null)
    {
        $bidang = $this->bidangModel->find($id);
        if (!$bidang) {
            return $this->failNotFound('Bidang tidak ditemukan');
        }

        try {
            if ($this->bidangModel->delete($id)) {
                return $this->respondDeleted(['message' => 'Bidang berhasil dihapus']);
            }
            return $this->failServerError('Gagal menghapus bidang dari database');
        } catch (Exception $e) {
            log_message('error', 'Delete Bidang Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus bidang: ' . $e->getMessage());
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
        $dataBuilder = $this->bidangModel->builder();
        $dataBuilder->select('bidangs.*, u.username as username'); // Alias 'u' untuk users
        $dataBuilder->join('users u', 'u.id = bidangs.user_id', 'left'); // Alias 'u' untuk users

        if (!empty($searchValue)) {
            $dataBuilder->groupStart()
                ->like('bidangs.nama_bidang', $searchValue)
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

        // Total records (tanpa filter, tanpa join)
        $totalBuilder = clone $this->bidangModel->builder();
        $totalRecords = $totalBuilder->countAllResults();

        // Filtered count
        $filteredBuilder = clone $dataBuilder;
        $filteredBuilder->select('COUNT(DISTINCT bidangs.id) as count');
        $filteredBuilder->groupBy('bidangs.id');
        $filteredCount = $filteredBuilder->get()->getRowArray()['count'] ?? 0;

        // Data untuk display
        $dataBuilder->limit($length, $start);
        $bidangs = $dataBuilder->get()->getResultArray();

        $response = [
            'draw'            => (int)$draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => $bidangs,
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
            $this->bidangModel->whereIn('id', $ids)->delete();
            return $this->respondDeleted(['message' => 'Bidang terpilih berhasil dihapus']);
        } catch (Exception $e) {
            log_message('error', 'Delete All Bidangs Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus bidang: ' . $e->getMessage());
        }
    }
}
