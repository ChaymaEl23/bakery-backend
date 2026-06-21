<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\WasteRecord;
use Illuminate\Http\Request;
use App\Models\SpecialOrder;

class ReportController extends Controller
{
    public function dashboard()
    {
        $today = today();

        // Today stats
        $todaySales  = Order::whereDate('order_date', $today)
            ->where('status', 'completed')->sum('total_amount');
        $todayOrders = Order::whereDate('order_date', $today)
            ->where('status', 'completed')->count();
        $todayCost   = OrderItem::whereHas('order', fn($q) =>
            $q->whereDate('order_date', $today)->where('status', 'completed'))
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(order_items.quantity * products.cost_price) as total')
            ->value('total') ?? 0;
        $todayWaste  = WasteRecord::whereDate('waste_date', $today)
            ->sum('cost_impact');
        
        // Add special orders delivered today
        $todaySpecialSales = SpecialOrder::where('status', 'delivered')
            ->whereDate('updated_at', $today)
            ->sum('total_amount');
        $todaySales = (float)$todaySales + (float)$todaySpecialSales;
        
        $todayGrossProfit = $todaySales - $todayCost - $todayWaste;

        // Weekly sales
        $weeklySales = collect(range(6, 0))->map(function($d) {
            $date = today()->subDays($d);
            return [
                'date'   => $date->format('D d/m'),
                'sales'  => (float) Order::whereDate('order_date', $date)
                    ->where('status', 'completed')->sum('total_amount'),
                'orders' => Order::whereDate('order_date', $date)
                    ->where('status', 'completed')->count(),
            ];
        });

        // Top products (all time)
        $topProducts = OrderItem::with('product')
            ->whereHas('order', fn($q) => $q->where('status', 'completed'))
            ->selectRaw('product_id, SUM(quantity) as total_sold, SUM(subtotal) as total_revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(5)->get();

        // Stock alerts
        $stockAlerts = Product::whereRaw('stock_quantity <= min_stock_alert')
            ->where('is_active', true)->get();

        return response()->json([
            'today_sales'        => (float) $todaySales,
            'today_orders'       => $todayOrders,
            'today_gross_profit' => (float) $todayGrossProfit,
            'today_waste'        => (float) $todayWaste,
            'weekly_sales'       => $weeklySales,
            'top_products'       => $topProducts,
            'stock_alerts'       => $stockAlerts,
        ]);
    }

    public function financial(Request $request)
    {
        $start = $request->start ?? today()->startOfMonth()->toDateString();
        $end   = $request->end   ?? today()->toDateString();

        $orders = Order::whereBetween('order_date', [$start, $end . ' 23:59:59'])
            ->where('status', 'completed');

        $totalSales  = $orders->sum('total_amount');
        $totalOrders = $orders->count();
        $avgBasket   = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        $totalCost = OrderItem::whereHas('order', fn($q) =>
            $q->whereBetween('order_date', [$start, $end . ' 23:59:59'])
              ->where('status', 'completed'))
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(order_items.quantity * products.cost_price) as total')
            ->value('total') ?? 0;

        $totalWaste = WasteRecord::whereBetween('waste_date', [$start, $end])
            ->sum('cost_impact');

        // Add special orders delivered in the period
        $specialSales = SpecialOrder::where('status', 'delivered')
            ->whereBetween('updated_at', [$start, $end . ' 23:59:59'])
            ->sum('total_amount');
        $totalSales = (float)$totalSales + (float)$specialSales;

        $profit = $totalSales - $totalCost;
        $grossProfit = $profit - $totalWaste;

        // By payment method
        $cashSales = Order::whereBetween('order_date', [$start, $end . ' 23:59:59'])
            ->where('status', 'completed')
            ->where('payment_method', 'cash')->sum('total_amount');
        $cardSales = Order::whereBetween('order_date', [$start, $end . ' 23:59:59'])
            ->where('status', 'completed')
            ->where('payment_method', 'card')->sum('total_amount');

        return response()->json([
            'period'             => ['start' => $start, 'end' => $end],
            'total_sales'        => (float) $totalSales,
            'total_orders'       => $totalOrders,
            'avg_basket'         => (float) $avgBasket,
            'total_cost'         => (float) $totalCost,
            'gross_profit'       => (float) $profit,
            'total_waste'        => (float) $totalWaste,
            'gross_profit_final' => (float) $grossProfit,
            'margin'             => $totalSales > 0 ? round(($grossProfit / $totalSales) * 100, 1) : 0,
            'cash_sales'         => (float) $cashSales,
            'card_sales'         => (float) $cardSales,
        ]);
    }
}