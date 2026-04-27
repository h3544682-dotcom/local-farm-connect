<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use App\Models\Payout;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total_farmers' => User::where('role', 'farmer')->count(),
            'new_farmers_month' => User::where('role', 'farmer')->whereMonth('created_at', now()->month)->count(),
            'total_buyers' => User::where('role', 'buyer')->count(),
            'total_orders' => Order::count(),
            'revenue' => Order::where('status', 'completed')->sum('total_amount') * (Setting::get('commission_rate', 5) / 100),
        ];

        $alerts = [
            'pending_farmers' => User::where('role', 'farmer')->where('is_approved', false)->count(),
            'failed_payouts' => Payout::where('status', 'failed')->count(),
            'disputed_orders' => Order::where('dispute_flag', true)->count(),
        ];

        $recentOrders = Order::with(['buyer', 'farmer'])->latest()->take(5)->get();
        
        // Sales data for Chart.js (last 7 days)
        $salesData = Order::whereIn('status', ['paid', 'completed'])
            ->where('created_at', '>=', now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total_amount) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('admin.dashboard', compact('stats', 'alerts', 'recentOrders', 'salesData'));
    }

    // Farmer Management
    public function farmers(Request $request)
    {
        $query = User::where('role', 'farmer');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('location', 'like', "%{$request->search}%");
            });
        }

        if ($request->filter == 'pending') $query->where('is_approved', false);
        if ($request->filter == 'approved') $query->where('is_approved', true)->where('is_active', true);
        if ($request->filter == 'suspended') $query->where('is_active', false);

        $farmers = $query->withCount('products')->latest()->paginate(20);
        return view('admin.farmers.index', compact('farmers'));
    }

    public function approveFarmer(User $user)
    {
        $user->update(['is_approved' => true, 'is_active' => true]);
        // Send SMS logic...
        return back()->with('success', "Farmer {$user->name} approved.");
    }

    public function suspendFarmer(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'unsuspended' : 'suspended';
        return back()->with('success', "Farmer {$user->name} {$status}.");
    }

    public function resetFarmerPin(User $user)
    {
        $user->update([
            'password' => Hash::make('0000'), // Use password field as implemented in AuthController
            'needs_pin_reset' => true
        ]);
        // Send SMS logic...
        return back()->with('success', "PIN for {$user->name} reset to 0000. Farmer will be prompted to change it on next login.");
    }

    // Buyer Management
    public function buyers(Request $request)
    {
        $query = User::where('role', 'buyer');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $buyers = $query->withCount('buyerOrders')->latest()->paginate(20);
        return view('admin.buyers.index', compact('buyers'));
    }

    public function suspendBuyer(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'unsuspended' : 'suspended';
        return back()->with('success', "Buyer {$user->name} {$status}.");
    }

    // Order Management
    public function orders(Request $request)
    {
        $query = Order::with(['buyer', 'farmer']);

        if ($request->status) $query->where('status', $request->status);
        if ($request->disputed) $query->where('dispute_flag', true);

        $orders = $query->latest()->paginate(20);
        return view('admin.orders.index', compact('orders'));
    }

    public function resolveDispute(Order $order, Request $request)
    {
        $action = $request->action;
        if ($action == 'refund') {
            $order->update(['status' => 'cancelled', 'dispute_flag' => false]);
            // Refund logic...
        } elseif ($action == 'release') {
            $order->update(['status' => 'completed', 'dispute_flag' => false]);
            // Payout logic...
        } else {
            $order->update(['dispute_flag' => false]);
        }
        return back()->with('success', 'Dispute resolved.');
    }

    // Payout Management
    public function payouts(Request $request)
    {
        $query = Payout::with(['farmer', 'order']);
        if ($request->filter == 'failed') $query->where('status', 'failed');
        $payouts = $query->latest()->paginate(20);
        return view('admin.payouts.index', compact('payouts'));
    }

    public function retryPayout(Payout $payout)
    {
        // Call MpesaController payout logic...
        return back()->with('success', 'Payout retry initiated.');
    }

    // Settings
    public function settings()
    {
        return view('admin.settings');
    }

    public function updateSettings(Request $request)
    {
        foreach ($request->except('_token') as $key => $value) {
            Setting::set($key, $value);
        }
        return back()->with('success', 'Settings updated.');
    }

    // Product Management
    public function products(Request $request)
    {
        $query = Product::with(['farmer', 'stockImage', 'productCategory']);

        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->latest()->paginate(20);
        $categories = ProductCategory::all();
        $stockImages = ProductStockImage::all();

        return view('admin.products.index', compact('products', 'categories', 'stockImages'));
    }

    public function updateProduct(Product $product, Request $request)
    {
        $product->update($request->only(['stock_image_id', 'category_id', 'available']));
        return back()->with('success', 'Product updated.');
    }
}
