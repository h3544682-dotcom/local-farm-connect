<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Payout;
use App\Models\Setting;
use App\Models\Farm;
use App\Models\Payment;
use App\Services\MpesaService;
use App\Services\SMSService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class FarmerController extends Controller
{
    public function dashboard()
    {
        $farmer = auth()->user();
        
        // Redirect to farm setup if not done
        if (!$farmer->farm) {
            return redirect()->route('farmer.farm-setup');
        }

        $stats = [
            'new_orders' => Order::where('farmer_id', $farmer->id)->where('status', 'paid')->count(),
            'active_products' => Product::where('farmer_id', $farmer->id)->where('available', true)->count(),
            'monthly_earnings' => Payout::where('farmer_id', $farmer->id)->where('status', 'completed')->whereMonth('created_at', now()->month)->sum('amount'),
        ];

        return view('farmer.dashboard', compact('stats'));
    }

    public function showFarmSetup()
    {
        $farmer = auth()->user();
        $farm = $farmer->farm;
        return view('farmer.farm-setup', compact('farm'));
    }

    public function storeFarmSetup(Request $request)
    {
        $request->validate([
            'farm_name' => 'required|min:5|max:100',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'address' => 'nullable|string',
            'delivery_radius_km' => 'required|integer|min:1|max:50',
            'farm_description' => 'nullable|string',
            'farm_photo' => 'nullable|image|max:2048',
        ]);

        $farmer = auth()->user();
        
        $data = [
            'farmer_id' => $farmer->id,
            'farm_name' => $request->farm_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'address' => $request->address,
            'delivery_radius_km' => $request->delivery_radius_km,
            'farm_description' => $request->farm_description,
        ];

        if ($request->hasFile('farm_photo')) {
            $data['farm_photo_path'] = $request->file('farm_photo')->store('farms', 'public');
        }

        if ($farmer->farm) {
            $farmer->farm->update($data);
        } else {
            Farm::create($data);
        }

        return redirect()->route('farmer.dashboard')->with('success', 'Farm profile updated successfully.');
    }

    public function orders(Request $request)
    {
        $orders = Order::where('farmer_id', auth()->id())
            ->with(['buyer', 'items.product'])
            ->latest()
            ->get();

        return view('farmer.orders', compact('orders'));
    }

    public function acceptOrder(Order $order)
    {
        if ($order->farmer_id !== auth()->id()) abort(403);
        $order->update(['status' => 'accepted']);
        return back()->with('success', __('farmer.orders.accepted_msg'));
    }

    public function rejectOrder(Order $order)
    {
        if ($order->farmer_id !== auth()->id()) abort(403);
        $order->update(['status' => 'cancelled']);
        return back()->with('success', __('farmer.orders.rejected_msg'));
    }

    public function confirmPayment(Request $request, Order $order)
    {
        if ($order->farmer_id !== auth()->id()) abort(403);
        
        $request->validate([
            'mpesa_receipt' => 'required|string|min:10',
        ]);

        $order->update(['status' => 'paid']);

        $payment = Payment::where('order_id', $order->id)->first();
        if ($payment) {
            $payment->update([
                'status' => 'completed',
                'mpesa_receipt_number' => $request->mpesa_receipt,
            ]);
        } else {
            Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total_amount,
                'status' => 'completed',
                'payment_method' => 'manual_mpesa',
                'mpesa_receipt_number' => $request->mpesa_receipt,
            ]);
        }

        return back()->with('success', 'Payment confirmed manually!');
    }

    public function markDelivered(Order $order)
    {
        if ($order->farmer_id !== auth()->id()) abort(403);
        
        $order->update(['status' => 'delivered']);

        // Notify Buyer
        if ($order->buyer) {
            $smsService = new SMSService();
            $message = "Your order #{$order->order_number} has been delivered. Thank you for supporting local farmers! Rate your experience at [link].";
            $smsService->send($order->buyer->phone, $message);
        }

        // Calculate share (commission from settings)
        $commissionRate = Setting::get('commission_rate', 5);
        $farmerShare = $order->total_amount * (1 - ($commissionRate / 100));

        // Create Payout
        $payout = Payout::create([
            'order_id' => $order->id,
            'farmer_id' => auth()->id(),
            'amount' => $farmerShare,
            'status' => 'processing',
        ]);

        // Simulate M-Pesa B2C
        $mpesaService = app(MpesaService::class);
        $b2cResponse = $mpesaService->b2cPayout($order->farmer->phone, $farmerShare, $order->id);

        if ($b2cResponse['ResultCode'] == 0) {
            $payout->update([
                'status' => 'completed',
                'b2c_conversation_id' => $b2cResponse['ConversationID'],
                'paid_at' => now(),
            ]);
            $order->update(['status' => 'completed']);
        }

        return back()->with('success', __('farmer.orders.payout_processing') . ' (Simulated for Sandbox)');
    }

    public function products()
    {
        if (!auth()->user()->farm) {
            return redirect()->route('farmer.farm-setup')->with('error', 'Please set up your farm location first.');
        }

        $products = Product::where('farmer_id', auth()->id())->latest()->get();
        $categories = \App\Models\ProductCategory::with('stockImages')->get();
        return view('farmer.products.index', compact('products', 'categories'));
    }

    public function storeProduct(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'price' => 'required|numeric',
            'unit' => 'required',
            'category_id' => 'required|exists:product_categories,id',
            'stock_image_id' => 'nullable|exists:product_stock_images,id',
            'image' => 'nullable|image|max:2048|required_without:stock_image_id',
        ]);

        $farmer = auth()->user();
        if (!$farmer->farm) {
            return back()->with('error', 'Please set up your farm location first.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }
        
        $voicePath = null;
        if ($request->hasFile('voice')) {
            $voicePath = $request->file('voice')->store('voices', 'public');
        }

        Product::create([
            'farmer_id' => $farmer->id,
            'farm_id' => $farmer->farm->id,
            'name' => $request->name == 'Other' ? $request->other_name : $request->name,
            'price' => $request->price,
            'unit' => $request->unit,
            'category' => \App\Models\ProductCategory::find($request->category_id)->name,
            'category_id' => $request->category_id,
            'stock_image_id' => $request->stock_image_id,
            'image_path' => $imagePath,
            'voice_path' => $voicePath,
            'available' => true,
        ]);

        return back()->with('success', __('farmer.products.added_msg'));
    }

    public function toggleProduct(Product $product)
    {
        if ($product->farmer_id !== auth()->id()) abort(403);
        $product->update(['available' => !$product->available]);
        return back();
    }

    public function money()
    {
        $farmer = auth()->user();
        $monthlyEarnings = Payout::where('farmer_id', $farmer->id)->where('status', 'completed')->whereMonth('created_at', now()->month)->sum('amount');
        $payouts = Payout::where('farmer_id', $farmer->id)->latest()->paginate(10);
        
        return view('farmer.money', compact('monthlyEarnings', 'payouts'));
    }

    public function updateLanguage(Request $request)
    {
        auth()->user()->update(['language' => $request->language]);
        session(['locale' => $request->language]);
        return back();
    }

    public function showPinReset()
    {
        return view('farmer.pin-reset');
    }

    public function updatePin(Request $request)
    {
        $request->validate([
            'pin' => 'required|digits:4|confirmed',
        ]);

        auth()->user()->update([
            'password' => Hash::make($request->pin),
            'needs_pin_reset' => false
        ]);

        return redirect()->route('farmer.dashboard')->with('success', 'PIN updated successfully.');
    }
}
