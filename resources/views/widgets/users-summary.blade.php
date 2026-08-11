@php
    $total = \App\Models\User::count();
    $thisMonth = \App\Models\User::where('created_at', '>=', now()->startOfMonth())->count();
    $admins = \App\Models\User::where('role_id', \App\Models\Role::where('slug', 'super-admin')->first()?->id)->count();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Total Users</h3>
    <div class="text-3xl font-bold text-gray-800 dark:text-white/90">{{ number_format($total) }}</div>
    <div class="text-sm text-gray-500 mt-1">{{ $thisMonth }} new this month · {{ $admins }} admin{{ $admins > 1 ? 's' : '' }}</div>
    <a href="{{ route('users') }}" class="block mt-3 text-xs text-indigo-600 hover:underline">Manage users →</a>
</div>
