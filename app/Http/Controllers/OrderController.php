<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['items.product', 'servedBy', 'customer'])
            ->orderBy('created_at', 'desc');

        if ($request->date) {
            $query->whereDate('order_date', $request->date);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        return response()->json($query->take(100)->get());
    }

    public function show(Order $order)
    {
        return response()->json(
            $order->load(['items.product', 'servedBy', 'customer'])
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'items'          => 'required|array|min:1',
            'total_amount'   => 'required|numeric',
            'paid_amount'    => 'required|numeric',
            'payment_method' => 'required|in:cash,card',
        ]);

        DB::beginTransaction();
        try {
            $order = Order::create([
                'total_amount'   => $request->total_amount,
                'paid_amount'    => $request->paid_amount,
                'payment_method' => $request->payment_method,
                'status'         => 'completed',
                'served_by'      => auth()->id(),
                'order_date'     => now(),
            ]);

            foreach ($request->items as $item) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity'   => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal'   => $item['subtotal'],
                ]);

                Product::where('id', $item['product_id'])
                    ->decrement('stock_quantity', $item['quantity']);

                StockMovement::create([
                    'product_id'    => $item['product_id'],
                    'movement_type' => 'exit',
                    'quantity'      => $item['quantity'],
                    'reason'        => 'Vente #' . $order->order_number,
                    'performed_by'  => auth()->id(),
                ]);
            }

            DB::commit();
            return response()->json([
                'message'      => 'Vente enregistrée!',
                'order_number' => $order->order_number,
                'order'        => $order,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, Order $order)
    {
        // Annuler commande + restore stock
        if ($request->status === 'cancelled' && $order->status !== 'cancelled') {
            DB::beginTransaction();
            try {
                foreach ($order->items as $item) {
                    Product::where('id', $item->product_id)
                        ->increment('stock_quantity', $item->quantity);

                    StockMovement::create([
                        'product_id'    => $item->product_id,
                        'movement_type' => 'entry',
                        'quantity'      => $item->quantity,
                        'reason'        => 'Annulation #' . $order->order_number,
                        'performed_by'  => auth()->id(),
                    ]);
                }
                $order->update(['status' => 'cancelled']);
                DB::commit();
                return response()->json(['message' => 'Commande annulée']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['message' => $e->getMessage()], 500);
            }
        }
        return response()->json(['message' => 'Action non supportée'], 400);
    }

    // Stats pour Dashboard
    public function stats()
    {
        $today = today();

        $todaySales  = Order::whereDate('order_date', $today)
            ->where('status', 'completed')->sum('total_amount');
        $todayOrders = Order::whereDate('order_date', $today)
            ->where('status', 'completed')->count();
        $todayCost   = OrderItem::whereHas('order', function($q) use ($today) {
            $q->whereDate('order_date', $today)->where('status', 'completed');
        })->join('products', 'order_items.product_id', '=', 'products.id')
          ->selectRaw('SUM(order_items.quantity * products.cost_price) as total_cost')
          ->value('total_cost') ?? 0;

        $todayProfit = $todaySales - $todayCost;

        // Top products today
        $topProducts = OrderItem::whereHas('order', function($q) use ($today) {
            $q->whereDate('order_date', $today)->where('status', 'completed');
        })->with('product')
          ->selectRaw('product_id, SUM(quantity) as total_sold, SUM(subtotal) as total_revenue')
          ->groupBy('product_id')
          ->orderByDesc('total_sold')
          ->take(5)->get();

        // Stock alerts
        $stockAlerts = Product::whereRaw('stock_quantity <= min_stock_alert')
            ->where('is_active', true)->get();

        // Weekly sales (last 7 days)
        $weeklySales = collect(range(6, 0))->map(function($daysAgo) {
            $date = today()->subDays($daysAgo);
            return [
                'date'  => $date->format('D'),
                'sales' => Order::whereDate('order_date', $date)
                    ->where('status', 'completed')->sum('total_amount'),
            ];
        });

        return response()->json([
            'today_sales'   => $todaySales,
            'today_orders'  => $todayOrders,
            'today_profit'  => $todayProfit,
            'stock_alerts'  => $stockAlerts,
            'top_products'  => $topProducts,
            'weekly_sales'  => $weeklySales,
        ]);
    }
}