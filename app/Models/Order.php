<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
        'order_date',
        'payment_reference',
        'paid_at',
        'delivered_at',
        'shipping_address',
        'shipping_city',
        'shipping_state',
        'shipping_country',
        'shipping_phone',
    ];

    protected $casts = [
        'total_amount' => 'float',
        'order_date' => 'datetime',
        'paid_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    // Waiting for payment.
    public const STATUS_PENDING = 'Pending';
    // Paid, being prepared or on its way.
    public const STATUS_ONGOING = 'Ongoing';
    public const STATUS_DELIVERED = 'Delivered';
    // Older name for a completed order; kept because the admin page uses it.
    public const STATUS_SUCCESSFUL = 'Successfully';
    public const STATUS_CANCELED = 'Cancelled';
    public const STATUS_RETURNED = 'Returned';
    public const STATUS_FAILED = 'Failed';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ONGOING,
        self::STATUS_DELIVERED,
        self::STATUS_SUCCESSFUL,
        self::STATUS_CANCELED,
        self::STATUS_RETURNED,
        self::STATUS_FAILED,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }
}
