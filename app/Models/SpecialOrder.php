<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecialOrder extends Model
{
    protected $fillable = [
        'order_number', 'customer_name', 'customer_phone',
        'product_id', 'product_description', 'quantity',
        'unit_price', 'total_amount', 'deposit_amount',
        'payment_status', 'delivery_date', 'status',
        'notes', 'created_by',
    ];


    protected static function boot()
    {
        parent::boot();
        static::creating(function ($order) {
            $order->order_number = 'SP-' . now()->format('Ymd') . '-' .
                str_pad(static::whereDate('created_at', now())->count() + 1, 3, '0', STR_PAD_LEFT);
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}