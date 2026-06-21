<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DailyReport extends Model
{
    protected $fillable = [
        'report_date', 'total_sales',
        'total_orders', 'total_cost',
        'profit', 'waste_amount'
    ];

    protected $casts = ['report_date' => 'date'];
}