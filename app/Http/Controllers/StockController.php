<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->orderBy('stock_quantity', 'asc')
            ->get()
            ->map(function($p) {
                $p->is_low_stock = $p->stock_quantity <= $p->min_stock_alert;
                return $p;
            });

        return response()->json($products);
    }

    public function adjust(Request $request, Product $product)
    {
        $request->validate([
            'movement_type' => 'required|in:entry,exit,adjustment',
            'quantity'      => 'required|integer|min:1',
            'reason'        => 'required|string',
        ]);

        if ($request->movement_type === 'adjustment') {
            $product->update(['stock_quantity' => $request->quantity]);
            $diff = $request->quantity - $product->stock_quantity;
        } elseif ($request->movement_type === 'entry') {
            $product->increment('stock_quantity', $request->quantity);
        } else {
            if ($product->stock_quantity < $request->quantity) {
                return response()->json([
                    'message' => 'Stock insuffisant!'
                ], 400);
            }
            $product->decrement('stock_quantity', $request->quantity);
        }

        StockMovement::create([
            'product_id'    => $product->id,
            'movement_type' => $request->movement_type,
            'quantity'      => $request->quantity,
            'reason'        => $request->reason,
            'performed_by'  => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Stock mis à jour!',
            'product' => $product->fresh(),
        ]);
    }

    public function movements(Product $product)
    {
        $movements = StockMovement::with('performedBy')
            ->where('product_id', $product->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        return response()->json($movements);
    }
}