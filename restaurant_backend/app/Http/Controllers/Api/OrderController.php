<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('items.product')
            ->where('user_id', Auth::id())
            ->get();
        return response()->json($orders);
    }

    public function show($id)
    {
        $order = Order::with('items.product')
            ->where('user_id', Auth::id())
            ->findOrFail($id);
        return response()->json($order);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1'
        ]);

        $order = DB::transaction(function() use ($request) {
            $order = Order::create([
                'user_id' => Auth::id(),
                'total_price' => 0,
                'status' => 'pending'
            ]);

            $total = 0;
            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                if (!$product) {
                    throw new \Exception('Product not found.');
                }

                // Check if product is available (not stock-based)
                if (!$product->is_available) {
                    throw new \Exception('Product "'.$product->name.'" is currently unavailable.');
                }

                $price = $product->price;
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $price
                ]);
                $total += $price * $item['quantity'];
            }

            $order->update(['total_price' => $total]);
            return $order;
        });

        return response()->json($order->load('items.product'), 201);
    }

    public function update(Request $request, $id)
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);
        $order->update($request->only(['status']));
        return response()->json($order);
    }

    public function destroy($id)
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);
        $order->delete();
        return response()->json(['message'=>'Order deleted']);
    }
}

