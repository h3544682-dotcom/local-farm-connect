<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\UssdSession;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\MpesaService;
use App\Jobs\SimulatePaymentSuccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BuyerUssdController extends Controller
{
    public function handle(Request $request)
    {
        $sessionId   = $request->input('sessionId');
        $phoneNumber = $request->input('phoneNumber');
        $text        = $request->input('text');


        $phone = ltrim($phoneNumber, '+');

        // 1. Get or create session
        $session = UssdSession::firstOrCreate(
            ['session_id' => $sessionId],
            [
                'phone_number'  => $phone,
                'mode'          => 'buyer',
                'current_menu'  => 'main',
                'last_activity' => now(),
            ]
        );

        $session->update(['last_activity' => now()]);

        // 2. Identify user
        $user = User::where('phone', $phone)->first();
        if ($user) {
            $session->update(['user_id' => $user->id]);
        } else {
            // Unregistered flow for buyer
            return $this->handleUnregistered($text, $session, $phone);
        }

        // 3. Process Input
        $levels = explode('*', $text);
        if (empty($text)) $levels = [];
        
        // Clean inputs (handle '0' as back)
        $levels = $this->cleanInputs($levels);

        $step = count($levels);
        $lastInput = end($levels);

        // Main Menu
        if ($step == 0) {
            $session->update(['current_menu' => 'main', 'temp_data' => null]);
            $cartCount = count($session->cart_data ?? []);
            return $this->response("CON Welcome to Local Farm Connect Buyer\n1. Browse Products\n2. My Cart ($cartCount items)\n3. My Orders\n0. Exit");
        }

        $mainChoice = $levels[0];

        switch ($mainChoice) {
            case '1': // Browse Products
                return $this->handleBrowse($levels, $session, $user);
            case '2': // My Cart
                return $this->handleCart($levels, $session, $user);
            case '3': // My Orders
                return $this->handleMyOrders($levels, $session, $user);
            case '0':
                return $this->response("END Goodbye!");
            default:
                return $this->response("CON Invalid option.\n1. Browse Products\n2. My Cart\n3. My Orders\n0. Exit");
        }
    }

    private function handleBrowse($levels, $session, $user)
    {
        $step = count($levels);

        // Categories
        if ($step == 1) {
            $categories = ProductCategory::take(4)->get();
            $menu = "CON Select category:\n";
            foreach ($categories as $index => $cat) {
                $menu .= ($index + 1) . ". {$cat->name}\n";
            }
            $menu .= "0. Back";
            return $this->response($menu);
        }

        // Product List
        if ($step == 2) {
            $catIdx = (int)$levels[1] - 1;
            $category = ProductCategory::skip($catIdx)->first();
            if (!$category) return $this->response("CON Invalid category.\n0. Back");

            $products = Product::where('category_id', $category->id)->where('available', true)->take(5)->get();
            if ($products->isEmpty()) return $this->response("CON No products in this category.\n0. Back");

            $menu = "CON {$category->name}:\n";
            $pIds = [];
            foreach ($products as $index => $p) {
                $menu .= ($index + 1) . ". {$p->name} (KES {$p->price}/{$p->unit})\n";
                $pIds[$index + 1] = $p->id;
            }
            $menu .= "0. Back";
            
            $temp = $session->temp_data ?? [];
            $temp['browse_product_ids'] = $pIds;
            $session->update(['temp_data' => $temp]);
            return $this->response($menu);
        }

        // Product Details
        if ($step == 3) {
            $pIdx = (int)$levels[2];
            if ($pIdx == 0) return $this->handleBrowse(array_slice($levels, 0, 1), $session, $user);

            $pIds = $session->temp_data['browse_product_ids'] ?? [];
            $productId = $pIds[$pIdx] ?? null;
            if (!$productId) return $this->response("CON Invalid product.\n0. Back");

            $product = Product::with('farmer')->find($productId);
            $menu = "CON {$product->name} (KES {$product->price}/{$product->unit})\n";
            $menu .= "Farmer: {$product->farmer->name}\n";
            $menu .= "Available: {$product->quantity}{$product->unit}\n";
            $menu .= "1. Add 1 {$product->unit}\n2. Add 2 {$product->unit}\n3. Add 5 {$product->unit}\n4. Enter Custom Qty\n0. Back";
            
            $temp = $session->temp_data;
            $temp['selected_product_id'] = $productId;
            $session->update(['temp_data' => $temp]);
            return $this->response($menu);
        }

        // Add to Cart / Qty Entry
        if ($step == 4) {
            $choice = $levels[3];
            if ($choice == '0') return $this->handleBrowse(array_slice($levels, 0, 2), $session, $user);

            $qtyMap = ['1' => 1, '2' => 2, '3' => 5];
            $qty = $qtyMap[$choice] ?? null;

            if ($choice == '4') {
                $unit = $session->temp_data['unit'] ?? 'unit';
                return $this->response("CON Enter quantity in $unit (1-100):");
            }

            if (!$qty && is_numeric($choice)) $qty = (int)$choice;
            
            if ($qty) {
                $product = Product::find($session->temp_data['selected_product_id']);
                $session->addToCart($product->id, $product->name, $product->price, $product->unit, $qty, $product->farmer_id);
                return $this->response("CON Added $qty {$product->unit} of {$product->name} to cart!\n1. Checkout Now\n2. Continue Shopping");
            }
        }

        // Post-Add Action
        if ($step == 5) {
            if ($levels[4] == '1') return $this->handleCart(['2'], $session, $user); // Go to cart
            return $this->handleBrowse([], $session, $user); // Restart browse
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function handleCart($levels, $session, $user)
    {
        $step = count($levels);
        $cart = $session->cart_data ?? [];

        if ($step == 1) {
            if (empty($cart)) return $this->response("CON Your cart is empty.\n1. Browse\n0. Back");

            $menu = "CON Your Cart:\n";
            $total = 0;
            foreach ($cart as $index => $item) {
                $menu .= ($index + 1) . ". {$item['product_name']} ({$item['quantity']}{$item['unit']}) - KES {$item['subtotal']}\n";
                $total += $item['subtotal'];
            }
            $menu .= "Total: KES $total\n1. Remove item\n2. Checkout\n0. Back";
            return $this->response($menu);
        }

        // Remove or Checkout
        if ($step == 2) {
            if ($levels[1] === '2') { // Checkout starts
                return $this->response("CON Delivery method:\n1. Farmer delivers (KES 50 fee)\n2. Pickup from farmer (free)");
            }
            if ($levels[1] === '1') {
                $menu = "CON Select item to remove:\n";
                foreach ($cart as $index => $item) {
                    $menu .= ($index + 1) . ". {$item['product_name']}\n";
                }
                $menu .= "0. Back";
                return $this->response($menu);
            }
        }

        // Remove Item Action OR Confirm Checkout
        if ($step == 3) {
            if ($levels[1] == '1') { // Removing
                $idx = (int)$levels[2] - 1;
                if (isset($cart[$idx])) {
                    array_splice($cart, $idx, 1);
                    $session->update(['cart_data' => $cart]);
                    return $this->response("END Item removed.");
                }
                return $this->response("CON Invalid item.\n0. Back");
            } else { // Delivery Choice
                $fee = ($levels[2] == '1') ? 50 : 0;
                $total = collect($cart)->sum('subtotal') + $fee;
                
                $menu = "CON Confirm order:\n";
                foreach ($cart as $item) {
                    $menu .= "{$item['product_name']} x{$item['quantity']} - KES {$item['subtotal']}\n";
                }
                if ($fee > 0) $menu .= "Delivery fee: KES $fee\n";
                $menu .= "Total: KES $total\n1. Confirm and Pay\n2. Cancel";
                
                $temp = $session->temp_data ?? [];
                $temp['checkout_fee'] = $fee;
                $temp['checkout_total'] = $total;
                $session->update(['temp_data' => $temp]);
                return $this->response($menu);
            }
        }

        // Process Payment
        if ($step == 4 && $levels[1] === '2' && $levels[3] == '1') {
            return $this->processCheckout($session, $user);
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function processCheckout($session, $user)
    {
        $cart = $session->cart_data;
        $temp = $session->temp_data;

        // Create Order
        $order = Order::create([
            'buyer_id' => $user->id,
            'farmer_id' => $cart[0]['farmer_id'], // Simplified for single farmer
            'order_number' => 'LFC-' . strtoupper(substr(uniqid(), -6)),
            'total_amount' => $temp['checkout_total'],
            'delivery_fee' => $temp['checkout_fee'],
            'delivery_method' => $temp['checkout_fee'] > 0 ? 'delivery' : 'pickup',
            'status' => 'pending_payment'
        ]);

        foreach ($cart as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'subtotal' => $item['subtotal']
            ]);
        }

        // Initiate STK Push
        $mpesa = new MpesaService();
        $stkResponse = $mpesa->stkPush($user->phone, $order->total_amount, $order->id);

        if ($stkResponse && isset($stkResponse['ResponseCode']) && $stkResponse['ResponseCode'] == '0') {
            Payment::create([
                'order_id' => $order->id,
                'checkout_request_id' => $stkResponse['CheckoutRequestID'],
                'amount' => $order->total_amount,
                'status' => 'pending',
                'payment_method' => 'mpesa_stk'
            ]);

            // Dispatch simulation job
            SimulatePaymentSuccess::dispatch($order->id)->delay(now()->addSeconds(30));

            $session->update(['cart_data' => [], 'temp_data' => null]);
            return $this->response("END Payment request sent to your phone. You will receive an SMS confirmation shortly.\nPlease dial *385# again later to check your order status.");
        }

        return $this->response("END Failed to initiate payment. Please try again later.");
    }

    private function handleMyOrders($levels, $session, $user)
    {
        $step = count($levels);

        if ($step == 1) {
            $orders = Order::where('buyer_id', $user->id)->latest()->take(5)->get();
            if ($orders->isEmpty()) return $this->response("CON No orders yet.\n0. Back");

            $menu = "CON My Orders:\n";
            foreach ($orders as $index => $order) {
                $menu .= ($index + 1) . ". #{$order->order_number} - " . strtoupper($order->status) . "\n";
            }
            $menu .= "0. Back";
            return $this->response($menu);
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function handleUnregistered($text, $session, $phone)
    {
        $levels = explode('*', $text);
        if (empty($text)) $levels = [];
        $step = count($levels);

        if ($step == 0) {
            return $this->response("CON Welcome to Local Farm Connect!\nYou are not registered.\n1. Register as Buyer\n0. Exit");
        }

        if ($levels[0] == '1') {
            if ($step == 1) return $this->response("CON Enter your full name:");
            if ($step == 2) return $this->response("CON Create a password (min 6 chars):");
            if ($step == 3) {
                User::create([
                    'name' => $levels[1],
                    'phone' => $phone,
                    'password' => \Illuminate\Support\Facades\Hash::make($levels[2]),
                    'role' => 'buyer',
                    'is_approved' => true
                ]);
                return $this->response("END Registration successful! Dial *385# to browse products.");
            }
        }

        return $this->response("END Goodbye!");
    }

    private function cleanInputs($inputs)
    {
        $cleaned = [];
        foreach ($inputs as $input) {
            if ($input === '0' && count($cleaned) > 0) {
                array_pop($cleaned);
            } elseif ($input !== '') {
                $cleaned[] = $input;
            }
        }
        return $cleaned;
    }

    private function response($text)
    {
        return response($text, 200)->header('Content-Type', 'text/plain');
    }
}
