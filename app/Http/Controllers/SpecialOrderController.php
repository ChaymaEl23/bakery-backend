<?php
namespace App\Http\Controllers;

use App\Models\SpecialOrder;
use App\Models\StockMovement;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpecialOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = SpecialOrder::with(['product', 'createdBy'])
            ->orderBy('delivery_date', 'asc');

        if ($request->status)         $query->where('status', $request->status);
        if ($request->payment_status) $query->where('payment_status', $request->payment_status);
        if ($request->date)           $query->whereDate('delivery_date', $request->date);
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('customer_name',  'like', "%{$request->search}%")
                  ->orWhere('customer_phone','like', "%{$request->search}%")
                  ->orWhere('order_number',  'like', "%{$request->search}%");
            });
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'  => 'required|string',
            'customer_phone' => 'required|string',
            'quantity'       => 'required|integer|min:1',
            'delivery_date'  => 'required|date',
        ]);

        $unitPrice    = (float)($request->unit_price    ?? 0);
        $depositAmount = (float)($request->deposit_amount ?? 0);
        $total        = $unitPrice * $request->quantity;

        $order = SpecialOrder::create([
            'customer_name'       => $request->customer_name,
            'customer_phone'      => $request->customer_phone,
            'product_id'          => $request->product_id,
            'product_description' => $request->product_description,
            'quantity'             => $request->quantity,
            'unit_price'           => $unitPrice,
            'total_amount'         => $total,
            'deposit_amount'       => $depositAmount,
            'payment_status'       => $request->payment_status ?? 'unpaid',
            'delivery_date'        => $request->delivery_date,
            'status'               => 'pending',
            'notes'                => $request->notes,
            'created_by'           => auth()->id(),
        ]);

        return response()->json($order->load('product'), 201);
    }

    public function update(Request $request, SpecialOrder $specialOrder)
    {
        $oldStatus = $specialOrder->status;
        $newStatus = $request->status ?? $oldStatus;

        $unitPrice     = (float)($request->unit_price     ?? $specialOrder->unit_price);
        $qty           = (int)($request->quantity         ?? $specialOrder->quantity);
        $depositAmount  = (float)($request->deposit_amount ?? $specialOrder->deposit_amount);
        $total         = $unitPrice * $qty;

        $data = array_merge(
            $request->only([
                'customer_name', 'customer_phone', 'product_id',
                'product_description', 'delivery_date', 'status',
                'payment_status', 'notes',
            ]),
            [
                'quantity'       => $qty,
                'unit_price'     => $unitPrice,
                'total_amount'   => $total,
                'deposit_amount' => $depositAmount,
            ]
        );

        if ($newStatus === 'delivered' && $oldStatus !== 'delivered') {
            DB::beginTransaction();
            try {
                if ($specialOrder->product_id) {
                    $product = Product::find($specialOrder->product_id);
                    if ($product && $product->stock_quantity >= $qty) {
                        $product->decrement('stock_quantity', $qty);
                        StockMovement::create([
                            'product_id'    => $product->id,
                            'movement_type' => 'exit',
                            'quantity'      => $qty,
                            'reason'        => 'Commande spéciale livrée — ' . $specialOrder->customer_name,
                            'performed_by'  => auth()->id(),
                        ]);
                    }
                }
                $specialOrder->update($data);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['message' => $e->getMessage()], 500);
            }
        } else {
            $specialOrder->update($data);
        }

        return response()->json($specialOrder->load('product'));
    }

    public function destroy(SpecialOrder $specialOrder)
    {
        $specialOrder->delete();
        return response()->json(['message' => 'Commande spéciale supprimée']);
    }
}