<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #333; }

        .header { background: #1E3A5F; color: white; padding: 20px; margin-bottom: 20px; }
        .header h1 { font-size: 22px; margin-bottom: 5px; }
        .header p { font-size: 11px; opacity: 0.8; }

        .section { margin-bottom: 20px; padding: 0 20px; }
        .section-title {
            font-size: 13px; font-weight: bold;
            color: #1E3A5F; border-bottom: 2px solid #1E3A5F;
            padding-bottom: 5px; margin-bottom: 10px;
        }

        .stats-grid { display: table; width: 100%; margin-bottom: 15px; }
        .stat-card {
            display: table-cell; width: 25%;
            background: #f8f9fa; border: 1px solid #dee2e6;
            padding: 12px; text-align: center;
            border-radius: 4px;
        }
        .stat-value { font-size: 18px; font-weight: bold; color: #1E3A5F; }
        .stat-label { font-size: 10px; color: #666; margin-top: 3px; }

        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th { background: #1E3A5F; color: white; padding: 8px; text-align: left; }
        td { padding: 6px 8px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) td { background: #f8f9fa; }

        .financial-table td:last-child { text-align: right; font-weight: bold; }
        .positive { color: #27AE60; }
        .negative { color: #E74C3C; }
        .total-row td { background: #1E3A5F !important; color: white; font-weight: bold; }

        .footer {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: #1E3A5F; color: white;
            padding: 8px 20px; font-size: 9px;
            display: flex; justify-content: space-between;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <h1>🥖 Rapport Boulangerie</h1>
        <p>Période: {{ \Carbon\Carbon::parse($start)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($end)->format('d/m/Y') }}</p>
        <p>Généré le: {{ $generated_at }}</p>
    </div>

    <!-- Stats Cards -->
    <div class="section">
        <div class="section-title">📊 Vue d'Ensemble</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value">{{ number_format($total_sales, 2) }} DH</div>
                <div class="stat-label">Chiffre d'Affaires</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $total_orders }}</div>
                <div class="stat-label">Commandes</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($net_profit, 2) }} DH</div>
                <div class="stat-label">Profit Net</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $margin }}%</div>
                <div class="stat-label">Marge Bénéficiaire</div>
            </div>
        </div>
    </div>

    <!-- Bilan Financier -->
    <div class="section">
        <div class="section-title">💰 Bilan Financier</div>
        <table class="financial-table">
            <tr>
                <td>Chiffre d'affaires</td>
                <td class="positive">{{ number_format($total_sales, 2) }} DH</td>
            </tr>
            <tr>
                <td>Coût de production</td>
                <td class="negative">- {{ number_format($total_cost, 2) }} DH</td>
            </tr>
            <tr>
                <td>Profit brut</td>
                <td class="positive">{{ number_format($gross_profit, 2) }} DH</td>
            </tr>
            <tr>
                <td>Pertes / Gaspillage</td>
                <td class="negative">- {{ number_format($total_waste, 2) }} DH</td>
            </tr>
            <tr class="total-row">
                <td>PROFIT NET</td>
                <td>{{ number_format($net_profit, 2) }} DH</td>
            </tr>
            <tr>
                <td>Panier moyen</td>
                <td>{{ number_format($avg_basket, 2) }} DH</td>
            </tr>
        </table>
    </div>

    <!-- Top Produits -->
    @if($top_products->count() > 0)
    <div class="section">
        <div class="section-title">🔥 Top Produits</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Produit</th>
                    <th>Quantité Vendue</th>
                    <th>Chiffre d'Affaires</th>
                </tr>
            </thead>
            <tbody>
                @foreach($top_products as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->product?->name ?? '-' }}</td>
                    <td>{{ $item->total_sold }} unités</td>
                    <td>{{ number_format($item->total_revenue, 2) }} DH</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Dernières Commandes -->
    @if($orders->count() > 0)
    <div class="section">
        <div class="section-title">📋 Dernières Commandes</div>
        <table>
            <thead>
                <tr>
                    <th>N° Commande</th>
                    <th>Date</th>
                    <th>Vendeur</th>
                    <th>Total</th>
                    <th>Paiement</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders->take(20) as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->servedBy?->name ?? '-' }}</td>
                    <td>{{ number_format($order->total_amount, 2) }} DH</td>
                    <td>{{ $order->payment_method === 'cash' ? 'Espèces' : 'Carte' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <span>🥖 Bakery Management System</span>
        <span>Rapport généré le {{ $generated_at }}</span>
    </div>

</body>
</html>