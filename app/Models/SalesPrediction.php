<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SalesPrediction extends Model
{
    protected $fillable = [
        'product_id', 'prediction_date',
        'predicted_quantity', 'confidence_score',
        'actual_quantity'
    ];

    protected $casts = ['prediction_date' => 'date'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}