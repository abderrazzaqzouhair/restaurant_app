<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $products = [
            [
                'name' => 'Burger Classique',
                'description' => 'Steak, fromage, salade, sauce spéciale',
                'price' => 6.00,
                'image' => 'burger_classique.jpg',
                'category' => 'Burgers',
                'is_available' => true,
            ],
            [
                'name' => 'Pizza Margherita',
                'description' => 'Tomate, mozzarella, basilic',
                'price' => 8.50,
                'image' => 'pizza_margherita.jpg',
                'category' => 'Pizzas',
                'is_available' => true,
            ],
            [
                'name' => 'Pasta Carbonara',
                'description' => 'Pâtes, lardons, crème, parmesan',
                'price' => 7.50,
                'image' => 'pasta_carbonara.jpg',
                'category' => 'Pâtes',
                'is_available' => true,
            ],
            [
                'name' => 'Salade César',
                'description' => 'Salade, poulet, croûtons, sauce césar',
                'price' => 5.50,
                'image' => 'salade_cesar.jpg',
                'category' => 'Salades',
                'is_available' => true,
            ],
            [
                'name' => 'Coca Cola',
                'description' => 'Boisson gazeuse au choix',
                'price' => 2.50,
                'image' => 'coca_cola.jpg',
                'category' => 'Boissons',
                'is_available' => true,
            ],
            [
                'name' => 'Eau Minérale',
                'description' => 'Eau minérale naturelle',
                'price' => 1.50,
                'image' => 'eau_minerale.jpg',
                'category' => 'Boissons',
                'is_available' => true,
            ],
            [
                'name' => 'Tiramisu',
                'description' => 'Dessert italien au café',
                'price' => 4.00,
                'image' => 'tiramisu.jpg',
                'category' => 'Desserts',
                'is_available' => true,
            ],
            [
                'name' => 'Tarte aux Pommes',
                'description' => 'Tarte aux pommes maison',
                'price' => 3.50,
                'image' => 'tarte_pommes.jpg',
                'category' => 'Desserts',
                'is_available' => false, // Temporarily unavailable
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}