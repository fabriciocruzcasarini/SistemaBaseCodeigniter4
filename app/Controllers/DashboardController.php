<?php

declare(strict_types=1);

namespace App\Controllers;

final class DashboardController extends BaseController
{
    public function index(): string
    {
        $userModel  = auth()->getProvider();
        $totalUsers = $userModel->countAllResults();

        return view('admin/dashboard', [
            'title'      => 'Dashboard',
            'pageTitle'  => 'Visão Geral',
            'totalUsers' => $totalUsers,
        ]);
    }
}
