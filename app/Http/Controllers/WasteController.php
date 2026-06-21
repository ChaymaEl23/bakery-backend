<?php
namespace App\Http\Controllers;

use App\Models\WasteRecord;
use App\Models\Product;
use Illuminate\Http\Request;

class WasteController extends Controller
{
    public function index()
    {
        $waste = WasteRecord::with(['product', 'recordedBy'])
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();
        return response()->json($waste);
    }

    public function store(Request $request)
{
    $request->validate([
        'product_id'      => 'required|exists:products,id',
        'quantity_wasted' => 'required|integer|min:1',
        'reason'          => 'required|string',
        'waste_date'      => 'required|date',
    ]);

    $product = Product::findOrFail($request->product_id);

    // ✅ تحقق من Stock قبل ما نحذف
    if ($product->stock_quantity < $request->quantity_wasted) {
        return response()->json([
            'message' => "Stock insuffisant! Stock actuel: {$product->stock_quantity}"
        ], 400);
    }

    $cost_impact = $product->cost_price * $request->quantity_wasted;

    $waste = WasteRecord::create([
        'product_id'      => $request->product_id,
        'quantity_wasted' => $request->quantity_wasted,
        'reason'          => $request->reason,
        'cost_impact'     => $cost_impact,
        'recorded_by'     => auth()->id(),
        'waste_date'      => $request->waste_date,
    ]);

    $product->decrement('stock_quantity', $request->quantity_wasted);

    return response()->json($waste->load(['product', 'recordedBy']), 201);
}

    public function stats()
    {
        $totalWaste = WasteRecord::sum('cost_impact');
        $todayWaste = WasteRecord::whereDate('waste_date', today())
            ->sum('cost_impact');
        $monthWaste = WasteRecord::whereMonth('waste_date', now()->month)
            ->sum('cost_impact');

        $byProduct = WasteRecord::with('product')
            ->selectRaw('product_id, SUM(quantity_wasted) as total_qty, SUM(cost_impact) as total_cost')
            ->groupBy('product_id')
            ->orderByDesc('total_cost')
            ->take(5)
            ->get();

        return response()->json([
            'total_waste' => $totalWaste,
            'today_waste' => $todayWaste,
            'month_waste' => $monthWaste,
            'by_product'  => $byProduct,
        ]);
    }
}