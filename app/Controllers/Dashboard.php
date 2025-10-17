<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\UserModel;

class Dashboard extends Controller
{
    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/auth/login');
        }

        // Initialize Models
        $userModel = new UserModel();

        // Fetch logged-in user data
        $userId = session()->get('user_id');
        $user = $userModel->find($userId);

        if (!$user) {
            session()->destroy();
            return redirect()->to('/auth/login')->with('error', 'User not found');
        }

        // Fetch total users
        $totalUsers = $userModel->countAllResults();

        // Fetch all users for the table
        $users = $userModel->findAll();

        // Prepare data for the view
        $data = [
            'title' => 'Dashboard',
            'user' => $user,
            'totalUsers' => $totalUsers,
            'users' => $users,
        ];

        return view('dashboard/index', $data);
    }
}
