<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;
use Exception; // Tambah ini untuk catch

class UserController extends BaseController
{
    use ResponseTrait;

    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $users = $this->userModel->findAll();
        return $this->respond(['data' => $users], ResponseInterface::HTTP_OK);
    }

    public function show($id = null)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return $this->failNotFound('User tidak ditemukan');
        }
        return $this->respond(['data' => $user], ResponseInterface::HTTP_OK);
    }

    public function create()
    {
        $data = $this->request->getJSON(true);
        $rules = [
            'username' => 'required|min_length[3]|max_length[50]|is_unique[users.username]',
            'password' => 'required|min_length[8]',
            'role'     => 'required|in_list[admin,spi,unit_kerja,direktur,auditor]',
        ];

        $messages = [
            'username' => [
                'required' => 'Username wajib diisi.',
                'min_length' => 'Username minimal 3 karakter.',
                'max_length' => 'Username maksimal 50 karakter.',
                'is_unique' => 'Username sudah digunakan.',
            ],
            'password' => [
                'required' => 'Password wajib diisi.',
                'min_length' => 'Password minimal 8 karakter.',
            ],
            'role' => [
                'required' => 'Role wajib dipilih.',
                'in_list' => 'Role harus salah satu: admin, spi, unit_kerja, direktur, atau auditor.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userData = [
            'username' => $data['username'],
            'password' => $data['password'], // Will be hashed by UserModel
            'role'     => $data['role'] ?? 'auditor',
        ];

        try {
            if ($this->userModel->save($userData)) {
                return $this->respondCreated(['message' => 'User berhasil dibuat']);
            }
            return $this->failServerError('Gagal menyimpan data user ke database');
        } catch (Exception $e) {
            // Log exception untuk debug
            log_message('error', 'Create User Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menyimpan user: ' . $e->getMessage());
        }
    }

    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        $existingUser = $this->userModel->find($id);
        if (!$existingUser) {
            return $this->failNotFound('User tidak ditemukan');
        }

        $rules = [
            'username' => 'required|min_length[3]|max_length[50]|is_unique[users.username,id,' . $id . ']',
            'role'     => 'required|in_list[admin,spi,unit_kerja,direktur,auditor]',
        ];

        $messages = [
            'username' => [
                'required' => 'Username wajib diisi.',
                'min_length' => 'Username minimal 3 karakter.',
                'max_length' => 'Username maksimal 50 karakter.',
                'is_unique' => 'Username sudah digunakan.',
            ],
            'role' => [
                'required' => 'Role wajib dipilih.',
                'in_list' => 'Role harus salah satu: admin, spi, unit_kerja, direktur, atau auditor.',
            ],
        ];

        // Only validate password if provided
        if (!empty($data['password'])) {
            $rules['password'] = 'min_length[8]';
            $messages['password'] = [
                'min_length' => 'Password minimal 8 karakter.',
            ];
        }

        if (!$this->validate($rules, $messages)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userData = [
            'id'       => $id,
            'username' => $data['username'],
            'role'     => $data['role'],
        ];

        if (!empty($data['password'])) {
            $userData['password'] = $data['password']; // Will be hashed by UserModel
        }

        try {
            if ($this->userModel->save($userData)) {
                return $this->respond(['message' => 'User berhasil diperbarui'], ResponseInterface::HTTP_OK);
            }
            return $this->failServerError('Gagal memperbarui data user di database');
        } catch (Exception $e) {
            // Log exception untuk debug
            log_message('error', 'Update User Error: ' . $e->getMessage());
            return $this->failServerError('Error saat memperbarui user: ' . $e->getMessage());
        }
    }

    public function delete($id = null)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return $this->failNotFound('User tidak ditemukan');
        }

        try {
            if ($this->userModel->delete($id)) {
                return $this->respondDeleted(['message' => 'User berhasil dihapus']);
            }
            return $this->failServerError('Gagal menghapus user dari database');
        } catch (Exception $e) {
            log_message('error', 'Delete User Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus user: ' . $e->getMessage());
        }
    }

    public function data()
    {
        $postData = $this->request->getPost();
        $draw = $postData['draw'] ?? 1;
        $start = $postData['start'] ?? 0;
        $length = $postData['length'] ?? 10;
        $searchValue = $postData['search']['value'] ?? '';

        $builder = $this->userModel->builder();

        if (!empty($searchValue)) {
            $builder->like('username', $searchValue);
        }

        // Sorting
        $order = $postData['order'][0] ?? null;
        if ($order) {
            $columnIdx = $order['column'];
            $column = $postData['columns'][$columnIdx]['data'];
            $dir = $order['dir'];
            $builder->orderBy($column, $dir);
        }

        $totalRecords = $this->userModel->countAllResults(false);
        $builder->limit($length, $start);
        $users = $builder->get()->getResultArray();

        $response = [
            'draw'            => (int)$draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data'            => $users,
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
            $this->userModel->whereIn('id', $ids)->delete();
            return $this->respondDeleted(['message' => 'User terpilih berhasil dihapus']);
        } catch (Exception $e) {
            log_message('error', 'Delete All Users Error: ' . $e->getMessage());
            return $this->failServerError('Error saat menghapus user: ' . $e->getMessage());
        }
    }
}
