<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\User;
use Livewire\Component;

class DashboardStats extends Component
{
    public function render()
    {
        $totalUsers = User::count();
        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();
        $totalProducts = Product::count();
        $activeProducts = Product::where('status', 'active')->count();
        $totalRevenue = Product::sum('price');
        $lowStock = Product::where('stock', '<', 10)->count();

        return view('livewire.admin.dashboard-stats', [
            'totalUsers' => $totalUsers,
            'newUsersThisMonth' => $newUsersThisMonth,
            'totalProducts' => $totalProducts,
            'activeProducts' => $activeProducts,
            'totalRevenue' => $totalRevenue,
            'lowStock' => $lowStock,
        ]);
    }
}
