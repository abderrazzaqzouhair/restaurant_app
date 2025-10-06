<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user.profile', 'items.product']);
        
        // Filter by user (by user ID or email)
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        if ($request->has('user_email')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('email', 'like', "%{$request->user_email}%");
            });
        }
        
        // Filter by product (orders containing specific product)
        if ($request->has('product_id')) {
            $query->whereHas('items', function($q) use ($request) {
                $q->where('product_id', $request->product_id);
            });
        }
        
        if ($request->has('product_name')) {
            $query->whereHas('items.product', function($q) use ($request) {
                $q->where('name', 'like', "%{$request->product_name}%");
            });
        }
        
        // Filter by order status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        // Filter by price range
        if ($request->has('min_total')) {
            $query->where('total_price', '>=', $request->min_total);
        }
        
        if ($request->has('max_total')) {
            $query->where('total_price', '<=', $request->max_total);
        }
        
        // Search by order ID or user name
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhereHas('user.profile', function($profileQuery) use ($search) {
                      $profileQuery->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('email', 'like', "%{$search}%");
                  });
            });
        }
        
        // Sort by different fields
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        $orders = $query->paginate($request->get('per_page', 15));
        
        return response()->json($orders);
    }
    
    public function show($id)
    {
        $order = Order::with(['user.profile', 'items.product'])->findOrFail($id);
        return response()->json($order);
    }
    
    public function update(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        
        $request->validate([
            'status' => 'sometimes|in:pending,confirmed,preparing,ready,delivered,cancelled',
            'total_price' => 'sometimes|numeric|min:0',
        ]);
        
        $order->update($request->all());
        
        return response()->json($order->load(['user.profile', 'items.product']));
    }
    
    
    // Get orders statistics for admin dashboard
    public function statistics(Request $request)
    {
        $query = Order::query();
        
        // Apply same filters as index if provided
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        $stats = [
            'total_orders' => $query->count(),
            'total_revenue' => $query->sum('total_price'),
            'pending_orders' => $query->where('status', 'pending')->count(),
            'completed_orders' => $query->where('status', 'delivered')->count(),
            'cancelled_orders' => $query->where('status', 'cancelled')->count(),
            'average_order_value' => $query->avg('total_price'),
        ];
        
        // Orders by status
        $orders_by_status = $query->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');
        
        $stats['orders_by_status'] = $orders_by_status;
        
        return response()->json($stats);
    }
    
    // Get users list for filtering
    public function users()
    {
        $users = User::with('profile')
            ->select('id', 'email', 'created_at')
            ->whereHas('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->profile->name ?? 'No Name',
                    'created_at' => $user->created_at,
                ];
            });
        
        return response()->json($users);
    }
    
    // Get products list for filtering
    public function products()
    {
        $products = Product::select('id', 'name', 'category', 'price')
            ->get();
        
        return response()->json($products);
    }
}
