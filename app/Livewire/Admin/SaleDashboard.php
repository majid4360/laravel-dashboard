<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Livewire\Component;

class SaleDashboard extends Component
{
    public function render()
    {
        $today = Order::whereDate('created_at', now()->toDateString())->sum('total');
        $week = Order::where('created_at', '>=', now()->startOfWeek())->sum('total');
        $month = Order::where('created_at', '>=', now()->startOfMonth())->sum('total');
        $totalRevenue = Order::sum('total');
        $totalOrders = Order::count();

        $statusCounts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $lowStock = Product::where('manage_stock', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('stock_qty', '>', 0)->count();
        $outOfStock = Product::where('manage_stock', true)->where('stock_qty', '<=', 0)->count();

        $newCustomers = Customer::where('created_at', '>=', now()->startOfMonth())->count();
        $returningCustomers = Customer::has('appointments', '>', 0)->count(); // placeholder

        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $topProducts = Product::withCount(['orderItems as sold' => fn ($q) => $q->selectRaw('coalesce(sum(quantity),0)')])
            ->orderByDesc('sold')
            ->take(5)
            ->get();

        $recentOrders = Order::with('customer')->latest()->take(8)->get();
        $recentCustomers = Customer::latest()->take(6)->get();

        return view('livewire.admin.sale-dashboard', compact(
            'today', 'week', 'month', 'totalRevenue', 'totalOrders', 'statusCounts',
            'lowStock', 'outOfStock', 'newCustomers', 'returningCustomers',
            'averageOrderValue', 'topProducts', 'recentOrders', 'recentCustomers'
        ));
    }
}
