<?php

namespace App\Models;

use CodeIgniter\Model;

class UnitModel extends Model
{
    protected $table = 'units';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $allowedFields = ['user_id', 'nama_unit'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validasi dasar (callback tanpa params kompleks)
    protected $validationRules = [
        'user_id' => 'required|integer|greater_than[0]',
        'nama_unit' => 'required|min_length[3]|max_length[100]',
    ];

    protected $validationMessages = [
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

    // Callback untuk cek user exists (tanpa prefix "validate")
    public function userExists(int $userId): bool
    {
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        return !empty($user);
    }

    // Callback untuk unique nama_unit per user (handle params di Controller)
    public function uniqueUnitName(string $str, ?string $params = null): bool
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

        $builder = $this->where('nama_unit', $str)->where('user_id', $userId);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() === 0;
    }

    // Method untuk cek role (dipanggil dari callback atau Controller)
    public function hasUserRole(int $userId): bool
    {
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        return !empty($user) && $user['role'] === 'unit_kerja';
    }

    /**
     * Get unit by user_id
     * @param int $userId
     * @return array|null
     */
    public function getUnitByUserId(int $userId): ?array
    {
        return $this->where('user_id', $userId)->first();
    }

    /**
     * Get unit by nama_unit
     * @param string $namaUnit
     * @return array|null
     */
    public function getUnitByNamaUnit(string $namaUnit): ?array
    {
        return $this->where('nama_unit', $namaUnit)->first();
    }

    /**
     * Get all units with user details
     * @return array
     */
    public function getUnitsWithUser(): array
    {
        return $this->select('units.*, users.username')
            ->join('users', 'users.id = units.user_id')
            ->findAll();
    }

    /**
     * Get units by user_id
     * @param int $userId
     * @return array
     */
    public function getUnitsByUser(int $userId): array
    {
        return $this->where('user_id', $userId)->findAll();
    }
}
