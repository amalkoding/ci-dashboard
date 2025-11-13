<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BidangModel;
use App\Models\UserModel;

class Bidang extends BaseController
{
    protected $bidangModel;
    protected $userModel;

    public function __construct()
    {
        $this->bidangModel = new BidangModel();
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Bidang Management',
            'users' => $this->userModel->where('role', 'spi')->findAll(), // Hanya user role spi
        ];
        return view('bidang/index', $data);
    }

    public function create()
    {
        $data = [
            'title' => 'Create New Bidang',
            'users' => $this->userModel->where('role', 'spi')->findAll(), // Hanya user role spi
            'validation' => \Config\Services::validation(),
        ];
        return view('bidang/create', $data);
    }

    public function edit($id = null)
    {
        $bidang = $this->bidangModel->select('bidangs.*, users.username')->join('users', 'users.id = bidangs.user_id')->find($id);
        if (!$bidang) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Bidang not found');
        }

        $data = [
            'title' => 'Edit Bidang',
            'bidang' => $bidang,
            'users' => $this->userModel->where('role', 'spi')->findAll(), // Hanya user role spi
            'validation' => \Config\Services::validation(),
        ];
        return view('bidang/edit', $data);
    }
}
