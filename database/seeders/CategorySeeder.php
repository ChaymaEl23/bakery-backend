<?php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Pain',        'icon' => '🥖'],
            ['name' => 'Viennoiserie','icon' => '🥐'],
            ['name' => 'Pâtisserie',  'icon' => '🍰'],
            ['name' => 'Boissons',    'icon' => '☕'],
        ];

        foreach ($categories as $cat) {
            $category = Category::create($cat);

            if ($cat['name'] === 'Pain') {
                Product::create([
                    'category_id'     => $category->id,
                    'name'            => 'Baguette',
                    'price'           => 1.50,
                    'cost_price'      => 0.60,
                    'stock_quantity'  => 50,
                    'min_stock_alert' => 10,
                    'is_active'       => true,
                ]);
                Product::create([
                    'category_id'     => $category->id,
                    'name'            => 'Pain complet',
                    'price'           => 2.00,
                    'cost_price'      => 0.80,
                    'stock_quantity'  => 30,
                    'min_stock_alert' => 10,
                    'is_active'       => true,
                ]);
            }

            if ($cat['name'] === 'Viennoiserie') {
                Product::create([
                    'category_id'     => $category->id,
                    'name'            => 'Croissant',
                    'price'           => 3.00,
                    'cost_price'      => 1.20,
                    'stock_quantity'  => 8,
                    'min_stock_alert' => 10,
                    'is_active'       => true,
                ]);
                Product::create([
                    'category_id'     => $category->id,
                    'name'            => 'Pain au chocolat',
                    'price'           => 3.50,
                    'cost_price'      => 1.40,
                    'stock_quantity'  => 15,
                    'min_stock_alert' => 10,
                    'is_active'       => true,
                ]);
            }

            if ($cat['name'] === 'Pâtisserie') {
                Product::create([
                    'category_id'     => $category->id,
                    'name'            => 'Gâteau Chocolat',
                    'price'           => 80.00,
                    'cost_price'      => 35.00,
                    'stock_quantity'  => 3,
                    'min_stock_alert' => 2,
                    'is_active'       => true,
                ]);
            }
               }
    }
}