<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\OrderItem;
use App\Models\SalesPrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PredictionController extends Controller
{
    private $pythonApiUrl = 'http://127.0.0.1:5000';

    public function generate()
    {
        try {
            // 1. Récupérer tous les produits actifs
            $products = Product::where('is_active', true)->get();

            $productsData = [];

            foreach ($products as $product) {
                // 2. Récupérer historique ventes (90 derniers jours)
                $historical = OrderItem::where('product_id', $product->id)
                    ->whereHas('order', function($q) {
                        $q->where('status', 'completed')
                          ->where('order_date', '>=', now()->subDays(90));
                    })
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->selectRaw('DATE(orders.order_date) as date, SUM(order_items.quantity) as quantity')
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get()
                    ->map(fn($item) => [
                        'date'     => $item->date,
                        'quantity' => (int) $item->quantity,
                    ])
                    ->toArray();

                // Si pas d'historique → données simulées
                if (empty($historical)) {
                    $historical = $this->generateSimulatedData($product);
                }

                $productsData[] = [
                    'product_id'      => $product->id,
                    'product_name'    => $product->name,
                    'historical_data' => $historical,
                    'current_stock'   => $product->stock_quantity,
                    'price'           => (float) $product->price,
                    'cost_price'      => (float) $product->cost_price,
                ];
            }

            // 3. Appeler Python API
            $response = Http::timeout(30)->post("{$this->pythonApiUrl}/predict", [
                'products' => $productsData,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erreur API Python'
                ], 500);
            }

            $result = $response->json();

            // 4. Sauvegarder prédictions en DB
            foreach ($result['predictions'] as $pred) {
                SalesPrediction::updateOrCreate(
                    [
                        'product_id'      => $pred['product_id'],
                        'prediction_date' => now()->addDay()->toDateString(),
                    ],
                    [
                        'predicted_quantity' => $pred['predicted_quantity'],
                        'confidence_score'   => $pred['confidence_score'],
                        'actual_quantity'    => null,
                    ]
                );
            }

            return response()->json([
                'success'         => true,
                'predictions'     => $result['predictions'],
                'recommendations' => $result['recommendations'],
                'potential_savings' => $result['potential_savings'],
                'predicted_total_sales' => $result['predicted_total_sales'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    public function latest()
    {
        $predictions = SalesPrediction::with('product')
            ->where('prediction_date', now()->addDay()->toDateString())
            ->orWhere('prediction_date', now()->toDateString())
            ->orderBy('prediction_date', 'desc')
            ->get();

        return response()->json($predictions);
    }

    // Données simulées si pas d'historique
    private function generateSimulatedData($product)
    {
        $data = [];
        $base = match(true) {
            str_contains(strtolower($product->name), 'baguette') => 80,
            str_contains(strtolower($product->name), 'croissant') => 50,
            str_contains(strtolower($product->name), 'pain') => 40,
            default => 20,
        };

        for ($i = 30; $i >= 0; $i--) {
            $date       = now()->subDays($i)->format('Y-m-d');
            $dayOfWeek  = now()->subDays($i)->dayOfWeek;
            $multiplier = in_array($dayOfWeek, [5, 6]) ? 1.4 : 1.0;
            $quantity   = max(1, (int)($base * $multiplier * (0.8 + mt_rand(0, 40) / 100)));

            $data[] = [
                'date'     => $date,
                'quantity' => $quantity,
            ];
        }

        return $data;
    }
}