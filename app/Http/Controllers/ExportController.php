<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\WasteRecord;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportController extends Controller
{
    // ── Export PDF Rapport ───────────────────────────────────
    public function exportPDF(Request $request)
    {
        $start = $request->start ?? today()->startOfMonth()->toDateString();
        $end   = $request->end   ?? today()->toDateString();

        // Stats
        $orders = Order::whereBetween('order_date', [$start, $end . ' 23:59:59'])
            ->where('status', 'completed')
            ->with(['items.product', 'servedBy'])
            ->get();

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

        $profit    = $totalSales - $totalCost;
        $netProfit = $profit - $totalWaste;

        // Top products
        $topProducts = OrderItem::with('product')
            ->whereHas('order', fn($q) =>
                $q->whereBetween('order_date', [$start, $end . ' 23:59:59'])
                  ->where('status', 'completed'))
            ->selectRaw('product_id, SUM(quantity) as total_sold, SUM(subtotal) as total_revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        $data = [
            'start'        => $start,
            'end'          => $end,
            'total_sales'  => $totalSales,
            'total_orders' => $totalOrders,
            'avg_basket'   => $avgBasket,
            'total_cost'   => $totalCost,
            'gross_profit' => $profit,
            'total_waste'  => $totalWaste,
            'net_profit'   => $netProfit,
            'margin'       => $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 1) : 0,
            'top_products' => $topProducts,
            'orders'       => $orders->take(50),
            'generated_at' => now()->format('d/m/Y H:i'),
        ];

        $pdf = Pdf::loadView('exports.rapport', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download("rapport-boulangerie-{$start}-{$end}.pdf");
    }

    // ── Export Excel Commandes ───────────────────────────────
    public function exportOrdersExcel(Request $request)
    {
        $start = $request->start ?? today()->startOfMonth()->toDateString();
        $end   = $request->end   ?? today()->toDateString();

        $orders = Order::whereBetween('order_date', [$start, $end . ' 23:59:59'])
            ->where('status', 'completed')
            ->with(['items.product', 'servedBy'])
            ->get();

        // Create CSV (compatible Excel)
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=commandes-{$start}-{$end}.csv",
        ];

        $callback = function() use ($orders) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            // Header row
            fputcsv($file, [
                'N° Commande', 'Date', 'Heure', 'Vendeur',
                'Articles', 'Total (DH)', 'Paiement', 'Statut'
            ], ';');

            foreach ($orders as $order) {
                $articles = $order->items->map(fn($i) =>
                    "{$i->product?->name} ×{$i->quantity}"
                )->join(', ');

                fputcsv($file, [
                    $order->order_number,
                    \Carbon\Carbon::parse($order->order_date)->format('d/m/Y'),
                    \Carbon\Carbon::parse($order->order_date)->format('H:i'),
                    $order->servedBy?->name ?? '-',
                    $articles,
                    number_format($order->total_amount, 2, '.', ''),
                    $order->payment_method === 'cash' ? 'Espèces' : 'Carte',
                    $order->status === 'completed' ? 'Complété' : 'Annulé',
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Export Excel Produits ────────────────────────────────
    public function exportProductsExcel()
    {
        $products = Product::with('category')->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=produits-' . today()->format('Y-m-d') . '.csv',
        ];

        $callback = function() use ($products) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, [
                'ID', 'Nom', 'Catégorie', 'Prix Vente (DH)',
                'Coût (DH)', 'Marge (DH)', 'Marge %',
                'Stock', 'Seuil Alerte', 'Statut'
            ], ';');

            foreach ($products as $p) {
                $margin    = $p->price - $p->cost_price;
                $marginPct = $p->price > 0
                    ? round(($margin / $p->price) * 100, 1)
                    : 0;

                fputcsv($file, [
                    $p->id,
                    $p->name,
                    $p->category?->name ?? '-',
                    number_format($p->price, 2, '.', ''),
                    number_format($p->cost_price, 2, '.', ''),
                    number_format($margin, 2, '.', ''),
                    $marginPct . '%',
                    $p->stock_quantity,
                    $p->min_stock_alert,
                    $p->is_active ? 'Actif' : 'Inactif',
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Export Excel Pertes ──────────────────────────────────
    public function exportWasteExcel(Request $request)
    {
        $start = $request->start ?? today()->startOfMonth()->toDateString();
        $end   = $request->end   ?? today()->toDateString();

        $waste = WasteRecord::whereBetween('waste_date', [$start, $end])
            ->with(['product', 'recordedBy'])
            ->orderBy('waste_date', 'desc')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=pertes-{$start}-{$end}.csv",
        ];

        $callback = function() use ($waste) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, [
                'Date', 'Produit', 'Catégorie',
                'Quantité', 'Raison', 'Coût Impact (DH)',
                'Enregistré par'
            ], ';');

            foreach ($waste as $w) {
                fputcsv($file, [
                    \Carbon\Carbon::parse($w->waste_date)->format('d/m/Y'),
                    $w->product?->name ?? '-',
                    $w->product?->category?->name ?? '-',
                    $w->quantity_wasted,
                    $w->reason,
                    number_format($w->cost_impact, 2, '.', ''),
                    $w->recordedBy?->name ?? '-',
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}