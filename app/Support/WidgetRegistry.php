<?php

namespace App\Support;

class WidgetRegistry
{
    public const WIDGETS = [
        'revenue'          => ['component' => 'widgets.revenue-overview',       'label' => 'Revenue Overview',       'icon' => '💰', 'position' => 0],
        'pending'          => ['component' => 'widgets.pending-actions',        'label' => 'Requires Attention',     'icon' => '🔴', 'position' => 1],
        'products'         => ['component' => 'widgets.products-overview',      'label' => 'Active Products',        'icon' => '📦', 'position' => 2],
        'orders-recent'    => ['component' => 'widgets.recent-orders',          'label' => 'Recent Orders',          'icon' => '🧾', 'position' => 3],
        'traffic'          => ['component' => 'widgets.traffic-analytics',      'label' => 'Traffic & Analytics',    'icon' => '📊', 'position' => 4],
        'low-stock'        => ['component' => 'widgets.low-stock',             'label' => 'Low Stock Alert',        'icon' => '⚠️',  'position' => 5],
        'appointments'     => ['component' => 'widgets.today-appointments',     'label' => "Today's Appointments",   'icon' => '📅', 'position' => 6],
        'reviews'          => ['component' => 'widgets.reviews-summary',        'label' => 'Reviews',                'icon' => '⭐', 'position' => 7],
        'activity'         => ['component' => 'widgets.recent-activity',        'label' => 'Recent Activity',        'icon' => '📋', 'position' => 8],
        'users'            => ['component' => 'widgets.users-summary',          'label' => 'Total Users',            'icon' => '👥', 'position' => 9],
        'seo'              => ['component' => 'widgets.seo-summary',            'label' => 'SEO Overview',           'icon' => '🔍', 'position' => 10],
        'health'           => ['component' => 'widgets.system-health',          'label' => 'System Health',          'icon' => '🏥', 'position' => 11],
        'notes'            => ['component' => 'widgets.dashboard-notes',        'label' => 'Dashboard Notes',        'icon' => '📝', 'position' => 12],
        'calendar'         => ['component' => 'widgets.calendar',              'label' => 'Upcoming Events',        'icon' => '📆', 'position' => 13],
    ];

    public static function list(): array { return self::WIDGETS; }

    public static function get(string $id): ?array { return self::WIDGETS[$id] ?? null; }
}
