<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TemuanModel;
use App\Models\UserModel;
use App\Models\UnitModel;
use App\Models\BidangModel; // Asumsi BidangModel ada untuk bidang_spi

class Temuan extends BaseController
{
    protected $temuanModel;
    protected $userModel;
    protected $unitModel;
    protected $bidangModel;

    public function __construct()
    {
        $this->temuanModel = new TemuanModel();
        $this->userModel = new UserModel();
        $this->unitModel = new UnitModel();
        $this->bidangModel = new BidangModel();
    }

    public function index()
    {
        $role = session()->get('role');
        $userId = session()->get('user_id');

        // Filter data berdasarkan role
        $temuans = $this->temuanModel->getTemuansWithDetailsByRole($role, $userId);

        $data = [
            'title' => 'Temuan Management',
            'temuans' => $temuans, // Untuk fallback jika tidak pakai API
            'role' => $role, // Untuk conditional di view
            'canCreate' => in_array($role, ['admin', 'spi']), // Hanya admin/spi boleh create
            'canEdit' => in_array($role, ['admin', 'spi', 'unit_kerja']), // Berdasarkan akses update
            'canDelete' => in_array($role, ['admin', 'spi']), // admin/spi boleh delete
        ];
        return view('temuan/index', $data);
    }

    public function create()
    {
        $role = session()->get('role');
        if (!in_array($role, ['admin', 'spi'])) {
            return redirect()->to('/temuan')->with('error', 'Akses ditolak. Hanya admin atau SPI yang dapat membuat temuan.');
        }

        $userId = session()->get('user_id');
        $selected_bidang_id = null;
        if ($role === 'spi') {
            $bidang = $this->bidangModel->where('user_id', $userId)->first();
            if ($bidang) {
                $selected_bidang_id = $bidang['id'];
            }
        }

        $data = [
            'title' => 'Create New Temuan',
            'auditors' => $this->userModel->where('role', 'auditor')->findAll(), // Hanya user role auditor untuk auditor_id
            'spis' => $this->userModel->where('role', 'spi')->findAll(), // User role spi untuk auditor_spi_id
            'units' => $this->unitModel->findAll(), // Untuk unit_kerja_terkait_id
            'bidangs' => $this->bidangModel->findAll(), // Untuk bidang_spi_id
            'selected_bidang_id' => $selected_bidang_id,
            'role' => $role, // Untuk conditional fields di view
            'allowedFields' => $this->temuanModel->getAllowedFieldsByRole($role),
            'validation' => \Config\Services::validation(),
        ];
        return view('temuan/create', $data);
    }

    public function edit($id = null)
    {
        $role = session()->get('role');
        $userId = session()->get('user_id');

        if (!in_array($role, ['admin', 'spi', 'unit_kerja'])) {
            return redirect()->to('/temuan')->with('error', 'Akses ditolak. Hanya admin, SPI, atau Unit Kerja yang dapat mengedit temuan.');
        }

        $temuan = $this->temuanModel->getTemuanByIdWithDetails((int)$id, $role, $userId);
        if (!$temuan) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Temuan not found atau akses ditolak');
        }

        $selected_bidang_id = null;
        if ($role === 'spi') {
            $bidang = $this->bidangModel->where('user_id', $userId)->first();
            if ($bidang) {
                $selected_bidang_id = $bidang['id'];
            }
        }

        $data = [
            'title' => 'Edit Temuan',
            'temuan' => $temuan,
            'auditors' => $this->userModel->where('role', 'auditor')->findAll(), // Hanya user role auditor
            'spis' => $this->userModel->where('role', 'spi')->findAll(), // User role spi untuk auditor_spi_id
            'units' => $this->unitModel->findAll(), // Untuk unit_kerja_terkait_id
            'bidangs' => $this->bidangModel->findAll(), // Untuk bidang_spi_id
            'selected_bidang_id' => $selected_bidang_id,
            'role' => $role, // Untuk conditional fields di view
            'allowedFields' => $this->temuanModel->getAllowedFieldsByRole($role),
            'validation' => \Config\Services::validation(),
        ];
        return view('temuan/edit', $data);
    }
}
