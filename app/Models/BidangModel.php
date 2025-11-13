<?php

namespace App\Models;

use CodeIgniter\Model;

class BidangModel extends Model
{
    protected $table = 'bidangs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $allowedFields = ['user_id', 'nama_bidang'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'user_id' => 'required|integer|greater_than[0]',
        'nama_bidang' => 'required|min_length[3]|max_length[100]',
    ];

    protected $validationMessages = [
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

    public function userExists(int $userId): bool
    {
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        return !empty($user);
    }

    public function uniqueBidangName(string $str, ?string $params = null): bool
    {
        if (empty($str)) {
            return false;
        }

        $params = explode(',', $params ?? '');
        $userId = isset($params[0]) ? (int) $params[0] : 0;
        $excludeId = isset($params[1]) ? (int) $params[1] : null;

        if (!$this->hasUserRole($userId)) {
            return false;
        }

        $builder = $this->where('nama_bidang', $str)->where('user_id', $userId);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() === 0;
    }

    public function hasUserRole(int $userId): bool
    {
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        return !empty($user) && $user['role'] === 'spi';
    }

    public function getBidangsWithUser(): array
    {
        return $this->select('bidangs.*, users.username')
            ->join('users', 'users.id = bidangs.user_id')
            ->findAll();
    }

    public function getBidangsByUser(int $userId): array
    {
        return $this->where('user_id', $userId)->findAll();
    }
}
