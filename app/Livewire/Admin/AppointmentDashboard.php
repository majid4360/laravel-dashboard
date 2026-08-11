<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Customer;
use Livewire\Component;

class AppointmentDashboard extends Component
{
    public function render()
    {
        $today = Appointment::whereDate('starts_at', now()->toDateString())->whereNotIn('status', ['cancelled', 'no_show'])->count();
        $upcoming = Appointment::where('starts_at', '>=', now())->whereIn('status', ['pending', 'confirmed'])->count();
        $cancelled = Appointment::where('status', 'cancelled')->count();
        $total = Appointment::count();

        $thisMonth = Appointment::whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->count();

        $popular = AppointmentService::withCount('appointments')->orderByDesc('appointments_count')->take(5)->get();

        return view('livewire.admin.appointment-dashboard', compact('today', 'upcoming', 'cancelled', 'total', 'thisMonth', 'popular'));
    }
}
