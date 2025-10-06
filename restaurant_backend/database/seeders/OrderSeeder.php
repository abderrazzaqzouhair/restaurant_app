<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Product;

class OrderSeeder extends Seeder
{
    public function run()
    {
        $user = User::first();

        $products = Product::take(3)->get();

        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => 0, // on mettra à jour après
            'status' => 'pending'
        ]);

        $total = 0;

        foreach ($products as $product) {
            $quantity = rand(1, 3); // quantité aléatoire entre 1 et 3
            $price = $product->price;

            // Créer l'item de commande
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $price
            ]);

            $total += $price * $quantity;
        }

        // Mettre à jour le total de la commande
        $order->update(['total_price' => $total]);
    }
}
