<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WasteRecord extends Model
{
    protected $fillable = [
        'product_id', 'quantity_wasted',
        'reason', 'cost_impact',
        'recorded_by', 'waste_date'
    ];

    protected $casts = ['waste_date' => 'date'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}