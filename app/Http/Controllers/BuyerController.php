<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use App\Services\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class BuyerController extends Controller
{
    public function index(Request $request)
    {
        return $this->dashboard($request);
    }

    public function dashboard(Request $request)
    {
        $user = auth()->user();
        $lat = $user ? $user->default_latitude : null;
        $lng = $user ? $user->default_longitude : null;
        
        // Handle radius (can be 'any' or an integer)
        $radius = $request->get('radius', $user->preferred_radius_km ?? 10);
        if ($user && $request->has('radius')) {
            $user->update(['preferred_radius_km' => $radius == 'any' ? 10000 : $radius]);
        }

        $query = Product::where('available', true)
            ->with(['farmer.farm', 'stockImage', 'farm']);

        // Distance filtering if location is set and radius is not 'any'
        if ($lat && $lng && $radius !== 'any') {
            $query->whereHas('farm', function($q) use ($lat, $lng, $radius) {
                $q->whereRaw("(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) <= ?", [$lat, $lng, $lat, $radius]);
            });
        }

        // Add distance column if location is set
        if ($lat && $lng) {
            $query->addSelect(['*', DB::raw("(SELECT (6371 * acos(cos(radians($lat)) * cos(radians(latitude)) * cos(radians(longitude) - radians($lng)) + sin(radians($lat)) * sin(radians(latitude)))) FROM farms WHERE farms.id = products.farm_id) AS distance")]);
        }

        if ($request->search) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->sort == 'nearest' && $lat && $lng) {
            $query->orderBy('distance', 'asc');
        } else {
            $query->latest();
        }

        $products = $query->paginate(12);

        if ($request->ajax()) {
            return view('buyer.partials.product-grid', compact('products'))->render();
        }

        return view('buyer.dashboard', compact('products', 'radius'));
    }

    public function updateLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'address' => 'nullable|string',
        ]);

        auth()->user()->update([
            'default_latitude' => $request->latitude,
            'default_longitude' => $request->longitude,
            'location' => $request->address,
        ]);

        return back()->with('success', 'Your location has been updated.');
    }

    public function showProduct(Product $product)
    {
        $product->load(['farmer.reviews', 'stockImage', 'farm']);
        $relatedProducts = Product::where('farmer_id', $product->farmer_id)
            ->where('id', '!=', $product->id)
            ->where('available', true)
            ->take(4)
            ->get();

        return view('buyer.product-detail', compact('product', 'relatedProducts'));
    }

    public function addToCart(Request $request, Product $product)
    {
        $cart = Session::get('cart', []);
        $qty = $request->input('quantity', 1);
        
        if (isset($cart[$product->id])) {
            $cart[$product->id]['quantity'] += $qty;
        } else {
            $cart[$product->id] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float)$product->price,
                'quantity' => $qty,
                'farmer_id' => $product->farmer_id,
                'farm_id' => $product->farm_id,
                'farmer_name' => $product->farmer->name,
                'image' => $product->stock_image_id ? $product->stockImage->file_path : $product->image_path,
                'unit' => $product->unit
            ];
        }

        Session::put('cart', $cart);

        if ($request->ajax()) {
            return response()->json(['message' => 'Added to cart', 'cart_count' => array_sum(array_column($cart, 'quantity'))]);
        }

        if ($request->redirect === 'checkout') {
            return redirect()->route('buyer.checkout');
        }

        return back()->with('success', 'Product added to cart');
    }

    public function viewCart()
    {
        $cart = Session::get('cart', []);
        $subtotal = collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);
        $deliveryFee = Setting::get('delivery_fee', 50);
        
        return view('buyer.cart', compact('cart', 'subtotal', 'deliveryFee'));
    }

    public function updateCart(Request $request, $id)
    {
        $cart = Session::get('cart', []);
        if (isset($cart[$id])) {
            $cart[$id]['quantity'] = max(1, (int)$request->quantity);
            Session::put('cart', $cart);
        }
        
        if ($request->ajax()) {
            $subtotal = collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);
            return response()->json([
                'item_subtotal' => number_format($cart[$id]['price'] * $cart[$id]['quantity']),
                'total_subtotal' => number_format($subtotal),
                'total' => number_format($subtotal + Setting::get('delivery_fee', 50))
            ]);
        }
        return back();
    }

    public function removeFromCart($id)
    {
        $cart = Session::get('cart', []);
        unset($cart[$id]);
        Session::put('cart', $cart);
        return back();
    }

    public function checkout()
    {
        $cart = Session::get('cart', []);
        if (empty($cart)) return redirect()->route('buyer.dashboard');

        $subtotal = collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);
        $deliveryFee = Setting::get('delivery_fee', 50);
        
        return view('buyer.checkout', compact('cart', 'subtotal', 'deliveryFee'));
    }

    public function placeOrder(Request $request)
    {
        $cart = Session::get('cart', []);
        if (empty($cart)) return redirect()->route('buyer.dashboard');

        $request->validate([
            'phone' => 'required',
            'delivery_method' => 'required',
            'delivery_address' => 'required_if:delivery_method,delivery',
        ]);

        // Group cart items by farmer (and farm)
        $groupedItems = [];
        foreach ($cart as $item) {
            $groupedItems[$item['farmer_id']][] = $item;
        }

        $ordersCreated = [];
        $deliveryFeePerOrder = $request->delivery_method == 'delivery' ? Setting::get('delivery_fee', 50) : 0;

        DB::transaction(function () use ($groupedItems, $request, $deliveryFeePerOrder, &$ordersCreated) {
            foreach ($groupedItems as $farmerId => $items) {
                $orderSubtotal = collect($items)->sum(fn($i) => $i['price'] * $i['quantity']);
                $farmId = $items[0]['farm_id'];
                
                $order = Order::create([
                    'buyer_id' => auth()->id(),
                    'farmer_id' => $farmerId,
                    'farm_id' => $farmId,
                    'total_amount' => $orderSubtotal + $deliveryFeePerOrder,
                    'delivery_fee' => $deliveryFeePerOrder,
                    'delivery_method' => $request->delivery_method,
                    'status' => 'pending_payment',
                    'delivery_address' => $request->delivery_address,
                    'delivery_lat' => $request->delivery_lat,
                    'delivery_lng' => $request->delivery_lng,
                ]);

                foreach ($items as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['price'],
                        'subtotal' => $item['price'] * $item['quantity'],
                    ]);
                }
                
                $ordersCreated[] = $order;
            }
        });

        Session::forget('cart');

        // Initiate STK Push for the first order (assuming one farmer for simplicity in MVP)
        // In multi-farmer scenario, you'd loop or show a payment summary page
        $firstOrder = $ordersCreated[0];
        
        // We'll call the STK push via a internal request or just use the service
        $mpesaService = app(MpesaService::class);
        $stkResponse = $mpesaService->stkPush($request->phone, $firstOrder->total_amount, $firstOrder->id);

        if ($stkResponse && isset($stkResponse['ResponseCode']) && $stkResponse['ResponseCode'] == '0') {
            Payment::create([
                'order_id' => $firstOrder->id,
                'checkout_request_id' => $stkResponse['CheckoutRequestID'],
                'amount' => $firstOrder->total_amount,
                'status' => 'pending',
                'payment_method' => 'mpesa_stk',
            ]);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'order_id' => $firstOrder->id,
                'message' => 'Order placed! M-Pesa request sent to ' . $request->phone,
                'redirect_url' => route('buyer.order.show', $firstOrder->id)
            ]);
        }

        return redirect()->route('buyer.order.show', $firstOrder->id)
            ->with('info', 'Order placed! M-Pesa request sent to ' . $request->phone);
    }

    public function showOrder(Order $order)
    {
        if ($order->buyer_id !== auth()->id()) abort(403);
        $order->load(['farmer', 'items.product', 'payment', 'farm']);
        return view('buyer.order-show', compact('order'));
    }

    public function getOrderStatus(Order $order)
    {
        if ($order->buyer_id !== auth()->id()) abort(403);
        return response()->json(['status' => $order->status]);
    }

    public function orders()
    {
        $orders = auth()->user()->buyerOrders()->with('farmer')->latest()->paginate(10);
        return view('buyer.orders', compact('orders'));
    }

    public function rateOrder(Request $request, Order $order)
    {
        if ($order->buyer_id !== auth()->id() || $order->status !== 'completed') abort(403);

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        Review::create([
            'order_id' => $order->id,
            'buyer_id' => auth()->id(),
            'farmer_id' => $order->farmer_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('success', 'Thank you for your rating!');
    }
}
