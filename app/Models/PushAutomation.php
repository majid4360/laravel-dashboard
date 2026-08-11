<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushAutomation extends Model
{
    protected $fillable = [
        'event', 'name', 'category', 'is_enabled', 'title', 'message', 'image',
        'icon', 'badge', 'url', 'action_buttons', 'priority', 'ttl', 'conditions',
        'delay_minutes', 'schedule_type', 'scheduled_at', 'schedule_cron',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'action_buttons' => 'array',
            'conditions' => 'array',
            'ttl' => 'integer',
            'scheduled_at' => 'datetime',
        ];
    }

    public static function allEvents(): array
    {
        return [
            // Product events
            'product.created' => ['name' => 'New Product Published', 'category' => 'product'],
            'product.updated' => ['name' => 'Product Updated', 'category' => 'product'],
            'product.back_in_stock' => ['name' => 'Product Back In Stock', 'category' => 'product'],
            'product.low_stock' => ['name' => 'Low Stock', 'category' => 'product'],
            'product.out_of_stock' => ['name' => 'Out Of Stock', 'category' => 'product'],
            'product.price_increased' => ['name' => 'Product Price Increased', 'category' => 'product'],
            'product.price_decreased' => ['name' => 'Product Price Decreased', 'category' => 'product'],
            'product.featured' => ['name' => 'Product Featured', 'category' => 'product'],
            // Category events
            'category.created' => ['name' => 'New Category Created', 'category' => 'category'],
            // Customer events
            'customer.welcome' => ['name' => 'Welcome After Registration', 'category' => 'customer'],
            'customer.first_login' => ['name' => 'First Login', 'category' => 'customer'],
            'customer.birthday' => ['name' => 'Birthday Greeting', 'category' => 'customer'],
            // Cart events
            'cart.abandoned' => ['name' => 'Cart Abandoned', 'category' => 'cart'],
            'cart.reminder' => ['name' => 'Cart Reminder', 'category' => 'cart'],
            'cart.abandoned_discount' => ['name' => 'Discount After Abandoned Cart', 'category' => 'cart'],
            'cart.wishlist_reminder' => ['name' => 'Wishlist Reminder', 'category' => 'cart'],
            // Order events
            'order.created' => ['name' => 'Order Created', 'category' => 'order'],
            'order.payment_received' => ['name' => 'Payment Received', 'category' => 'order'],
            'order.confirmed' => ['name' => 'Order Confirmed', 'category' => 'order'],
            'order.preparing' => ['name' => 'Preparing Order', 'category' => 'order'],
            'order.packed' => ['name' => 'Order Packed', 'category' => 'order'],
            'order.shipped' => ['name' => 'Order Shipped', 'category' => 'order'],
            'order.out_for_delivery' => ['name' => 'Out For Delivery', 'category' => 'order'],
            'order.delivered' => ['name' => 'Delivered', 'category' => 'order'],
            'order.cancelled' => ['name' => 'Order Cancelled', 'category' => 'order'],
            'order.refunded' => ['name' => 'Order Refunded', 'category' => 'order'],
            'order.return_approved' => ['name' => 'Return Approved', 'category' => 'order'],
            // Appointment events
            'appointment.created' => ['name' => 'Appointment Created', 'category' => 'appointment'],
            'appointment.approved' => ['name' => 'Appointment Approved', 'category' => 'appointment'],
            'appointment.reminder' => ['name' => 'Appointment Reminder', 'category' => 'appointment'],
            'appointment.cancelled' => ['name' => 'Appointment Cancelled', 'category' => 'appointment'],
            'appointment.completed' => ['name' => 'Appointment Completed', 'category' => 'appointment'],
            // Coupon events
            'coupon.welcome' => ['name' => 'Welcome Coupon', 'category' => 'coupon'],
            'coupon.birthday' => ['name' => 'Birthday Coupon', 'category' => 'coupon'],
            'coupon.first_purchase' => ['name' => 'First Purchase Coupon', 'category' => 'coupon'],
            'coupon.loyalty' => ['name' => 'Loyalty Coupon', 'category' => 'coupon'],
            'coupon.expiring' => ['name' => 'Coupon Expiring Soon', 'category' => 'coupon'],
            // Review events
            'review.approved' => ['name' => 'Review Approved', 'category' => 'review'],
            'review.replied' => ['name' => 'Review Replied', 'category' => 'review'],
            'review.request' => ['name' => 'Review Request After Purchase', 'category' => 'review'],
            // Blog events
            'blog.published' => ['name' => 'New Blog Published', 'category' => 'blog'],
            'blog.announcement' => ['name' => 'New Announcement', 'category' => 'blog'],
            'blog.maintenance' => ['name' => 'Maintenance Notice', 'category' => 'blog'],
        ];
    }
}
