<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description',
        'price', 'cost_price', 'stock_quantity',
        'min_stock_alert', 'image', 'is_active'
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function wasteRecords()
    {
        return $this->hasMany(WasteRecord::class);
    }

    public function salesPredictions()
    {
        return $this->hasMany(SalesPrediction::class);
    }

    public function checkAlert()
    {
        return $this->stock_quantity <= $this->min_stock_alert;
    }

    public function calculateProfit()
    {
        return $this->price - $this->cost_price;
    }
}