<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UnitModel;
use App\Models\UserModel;

class Unit extends BaseController
{
    protected $unitModel;
    protected $userModel;

    public function __construct()
    {
        $this->unitModel = new UnitModel();
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Unit Management',
            'users' => $this->userModel->where('role', 'unit_kerja')->findAll(), // Hanya user role unit_kerja untuk select
        ];
        return view('unit/index', $data);
    }

    public function create()
    {
        $data = [
            'title' => 'Create New Unit',
            'users' => $this->userModel->where('role', 'unit_kerja')->findAll(), // Hanya user role unit_kerja
            'validation' => \Config\Services::validation(),
        ];
        return view('unit/create', $data);
    }

    public function edit($id = null)
    {
        $unit = $this->unitModel->select('units.*, users.username')->join('users', 'users.id = units.user_id')->find($id);
        if (!$unit) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Unit not found');
        }

        $data = [
            'title' => 'Edit Unit',
            'unit' => $unit,
            'users' => $this->userModel->where('role', 'unit_kerja')->findAll(), // Hanya user role unit_kerja
            'validation' => \Config\Services::validation(),
        ];
        return view('unit/edit', $data);
    }
}
