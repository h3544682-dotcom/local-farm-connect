<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\UssdSession;
use App\Models\Payout;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UssdController extends Controller
{
    /**
     * Handle incoming USSD requests from Africa's Talking.
     */
    public function handle(Request $request)
    {
        $sessionId   = $request->input('sessionId');
        $phoneNumber = $request->input('phoneNumber');
        $text        = $request->input('text');


        // Clean phone number (remove +)
        $phone = ltrim($phoneNumber, '+');

        // 1. Retrieve or Create Session
        $session = UssdSession::firstOrCreate(
            ['session_id' => $sessionId],
            [
                'phone_number'  => $phone,
                'current_menu'  => 'main',
                'last_activity' => now(),
            ]
        );

        $session->update(['last_activity' => now()]);

        // 2. Identify User
        $user = User::where('phone', $phone)->first();
        if ($user) {
            $session->update(['user_id' => $user->id]);
        }

        // 3. Process Input
        $inputArray = explode('*', $text);
        if (empty($text)) $inputArray = [];
        
        // Clean inputs (handle '0' as back)
        $inputArray = $this->cleanInputs($inputArray);
        
        $lastInput  = end($inputArray);

        // 4. Determine Flow
        if (!$user) {
            return $this->handleRegistrationFlow($inputArray, $session, $phone);
        }

        // Handle Dual Role Selection if not yet decided for this session
        if ($user->hasBothRoles() && !$session->mode) {
            if (empty($text)) {
                return $this->response("CON Welcome back, {$user->name}!\nChoose mode:\n1. Farmer Mode\n2. Buyer Mode");
            }
            if ($lastInput == '1') {
                $session->update(['mode' => 'farmer', 'current_menu' => 'farmer_main']);
                return $this->handleFarmerFlow([], $session, $user); // Start fresh farmer menu
            } elseif ($lastInput == '2') {
                $session->update(['mode' => 'buyer', 'current_menu' => 'buyer_main']);
                return $this->handleBuyerFlow([], $session, $user);
            } else {
                return $this->response("CON Invalid choice. Choose mode:\n1. Farmer Mode\n2. Buyer Mode");
            }
        }

        // Set default mode if not set (single role users)
        if (!$session->mode) {
            $mode = $user->isFarmer() ? 'farmer' : 'buyer';
            $session->update(['mode' => $mode]);
        }

        // Route to specific flow
        if ($session->mode === 'farmer') {
            return $this->handleFarmerFlow($inputArray, $session, $user);
        } else {
            return $this->handleBuyerFlow($inputArray, $session, $user);
        }
    }

    /**
     * Handle Farmer USSD Flow
     */
    private function handleFarmerFlow($inputArray, $session, $user)
    {
        // If not approved, block access
        if (!$user->is_approved) {
            return $this->response("END Your farmer account is pending approval. You will receive an SMS once approved.");
        }

        // Get relative inputs (strip mode selection if dual role)
        $relativeInputs = $inputArray;
        if ($user->hasBothRoles() && count($inputArray) > 0 && ($inputArray[0] == '1' || $inputArray[0] == '2')) {
            array_shift($relativeInputs);
        }

        $step = count($relativeInputs);
        $lastInput = end($relativeInputs);

        // Main Farmer Menu
        if ($step == 0 || (empty($lastInput) && $step == 1)) {
            $session->update(['current_menu' => 'farmer_main', 'temp_data' => null]);
            return $this->response("CON Welcome {$user->name}!\n1. My Orders\n2. My Products\n3. My Earnings\n4. Call Support\n0. Exit");
        }

        $mainChoice = $relativeInputs[0];

        switch ($mainChoice) {
            case '1': // My Orders
                return $this->handleFarmerOrders($relativeInputs, $session, $user);
            case '2': // My Products
                return $this->handleFarmerProducts($relativeInputs, $session, $user);
            case '3': // My Earnings
                return $this->handleFarmerEarnings($user);
            case '4': // Call Support
                return $this->response("END Call support at 0700000000 (charged at normal rates). Press End to hang up.");
            case '0':
                return $this->response("END Goodbye!");
            default:
                return $this->response("CON Invalid choice.\n1. My Orders\n2. My Products\n3. My Earnings\n4. Call Support\n0. Exit");
        }
    }

    /**
     * Farmer Order Management
     */
    private function handleFarmerOrders($inputs, $session, $user)
    {
        $step = count($inputs);

        // Order Sub-Menu
        if ($step == 1) {
            $newCount = Order::where('farmer_id', $user->id)->where('status', 'paid')->count();
            $acceptedCount = Order::where('farmer_id', $user->id)->where('status', 'accepted')->count();
            
            $menu = "CON Your orders:\n";
            $menu .= "1. New orders ($newCount)\n";
            $menu .= "2. Accepted orders ($acceptedCount)\n";
            $menu .= "0. Back";
            return $this->response($menu);
        }

        // List New or Accepted Orders
        if ($step == 2) {
            $status = ($inputs[1] == '1') ? 'paid' : 'accepted';
            $orders = Order::where('farmer_id', $user->id)->where('status', $status)->latest()->take(5)->get();

            if ($orders->isEmpty()) {
                return $this->response("CON No " . ($status == 'paid' ? 'new' : 'accepted') . " orders.\n0. Back");
            }

            $menu = "CON Select order:\n";
            $orderIds = [];
            foreach ($orders as $index => $order) {
                $menu .= ($index + 1) . ". #{$order->order_number} - KES {$order->total_amount}\n";
                $orderIds[$index + 1] = $order->id;
            }
            $menu .= "0. Back";
            
            $temp = $session->temp_data ?? [];
            $temp['list_order_ids'] = $orderIds;
            $session->update(['temp_data' => $temp]);
            return $this->response($menu);
        }

        // Order Details & Action
        if ($step == 3) {
            $idx = (int)$inputs[2];
            if ($idx == 0) return $this->handleFarmerOrders(array_slice($inputs, 0, 1), $session, $user);

            $orderIds = $session->temp_data['list_order_ids'] ?? [];
            $orderId = $orderIds[$idx] ?? null;
            if (!$orderId) return $this->response("CON Invalid order.\n0. Back");

            $order = Order::with('items.product', 'buyer')->find($orderId);
            $commissionRate = Setting::get('commission_rate', 5);
            $farmerShare = $order->total_amount * (1 - ($commissionRate / 100));

            $menu = "CON Order #{$order->order_number}\n";
            foreach ($order.items as $item) {
                $menu .= "- {$item->product->name} {$item->quantity}{$item->product->unit}\n";
            }
            $menu .= "Total: KES {$order->total_amount}\n";
            $menu .= "Your Share: KES " . number_format($farmerShare, 2) . "\n";
            $menu .= "Buyer: {$order->buyer->name} ({$order->buyer->phone})\n";

            if ($order->status == 'paid') {
                $menu .= "1. ACCEPT\n2. REJECT\n0. Back";
            } else {
                $menu .= "1. MARK AS DELIVERED\n0. Back";
            }

            $temp = $session->temp_data;
            $temp['selected_order_id'] = $orderId;
            $session->update(['temp_data' => $temp]);
            return $this->response($menu);
        }

        // Process Action
        if ($step == 4) {
            $action = $inputs[3];
            $orderId = $session->temp_data['selected_order_id'] ?? null;
            $order = Order::find($orderId);

            if (!$order) return $this->response("END Order not found.");

            if ($order->status == 'paid') {
                if ($action == '1') {
                    $order->update(['status' => 'accepted']);
                    
                    // Notify Buyer
                    try {
                        $order->buyer->notify(new \App\Notifications\OrderAcceptedNotification($order));
                    } catch (\Exception $e) {
                        Log::error("Failed to send order acceptance notification: " . $e->getMessage());
                    }

                    return $this->response("END Order #{$order->order_number} accepted! Buyer will be notified.");
                } elseif ($action == '2') {
                    $order->update(['status' => 'cancelled']);
                    return $this->response("END Order #{$order->order_number} rejected. Buyer notified.");
                }
            } elseif ($order->status == 'accepted') {
                if ($action == '1') {
                    return $this->processDelivery($order, $user);
                }
            }
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function processDelivery($order, $user)
    {
        $order->update(['status' => 'delivered']);
        
        $commissionRate = Setting::get('commission_rate', 5);
        $farmerShare = $order->total_amount * (1 - ($commissionRate / 100));

        // Trigger Simulated B2C Payout
        $mpesa = app(\App\Services\MpesaService::class);
        $mpesa->b2cPayout($user->phone, $farmerShare, $order->id);

        // Create Payout Record
        $payout = Payout::create([
            'farmer_id' => $user->id,
            'order_id' => $order->id,
            'amount' => $farmerShare,
            'status' => 'completed', // Simulated completed in sandbox
            'paid_at' => now(),
            'transaction_id' => 'SIM-' . strtoupper(substr(uniqid(), -6))
        ]);

        // Notify Buyer and Farmer
        try {
            $order->buyer->notify(new \App\Notifications\OrderDeliveredNotification($order));
            $order->farmer->notify(new \App\Notifications\PayoutCompletedNotification($payout));
        } catch (\Exception $e) {
            Log::error("Failed to send delivery/payout notifications: " . $e->getMessage());
        }

        return $this->response("END Delivery confirmed. Payment of KES " . number_format($farmerShare, 2) . " has been sent to your M-Pesa.");
    }

    /**
     * Farmer Product Management
     */
    private function handleFarmerProducts($inputs, $session, $user)
    {
        $step = count($inputs);

        $productsByCategory = [
            1 => ['name' => 'Vegetables', 'items' => ['Tomatoes', 'Onions', 'Cabbage', 'Kales (Sukuma)', 'Spinach', 'Carrots', 'Capsicum']],
            2 => ['name' => 'Fruits', 'items' => ['Avocado', 'Mangoes', 'Bananas', 'Oranges', 'Pawpaw']],
            3 => ['name' => 'Dairy', 'items' => ['Milk', 'Yoghurt', 'Cheese']],
            4 => ['name' => 'Grains', 'items' => ['Maize', 'Beans', 'Rice', 'Wheat Flour']]
        ];

        // Product List (Step 1)
        if ($step == 1) {
            $products = Product::where('farmer_id', $user->id)->where('available', true)->latest()->take(5)->get();
            $menu = "CON My Products:\n";
            if ($products->isEmpty()) {
                $menu .= "You have no products.\n1. Add New Product\n0. Back";
            } else {
                foreach ($products as $index => $p) {
                    $menu .= ($index + 1) . ". {$p->name} - KES {$p->price}/{$p->unit}\n";
                }
                $menu .= "0. Add new product\n";
            }
            return $this->response($menu);
        }

        // Add Product Flow
        if ($inputs[1] == '0' || ($inputs[1] == '1' && Product::where('farmer_id', $user->id)->count() == 0)) {
            $addStep = $step - 1; // Since choice '0' was index 1
            if ($inputs[1] == '1' && Product::where('farmer_id', $user->id)->count() == 0) $addStep = $step - 1;

            // Step A: Category selection
            if ($addStep == 1) {
                $menu = "CON Select category:\n";
                foreach ($productsByCategory as $id => $cat) {
                    $menu .= "$id. {$cat['name']}\n";
                }
                $menu .= "0. Back";
                return $this->response($menu);
            }

            // Step B: Product name selection
            if ($addStep == 2) {
                $catId = (int)$inputs[2];
                if (!isset($productsByCategory[$catId])) return $this->response("CON Invalid category.\n0. Back");
                
                $category = $productsByCategory[$catId];
                $menu = "CON Select product:\n";
                foreach ($category['items'] as $index => $item) {
                    $menu .= ($index + 1) . ". $item\n";
                }
                $menu .= "0. Back";
                
                $temp = $session->temp_data ?? [];
                $temp['add_prod_cat_id'] = $catId;
                $session->update(['temp_data' => $temp]);
                return $this->response($menu);
            }

            // Step C: Price input
            if ($addStep == 3) {
                $catId = $session->temp_data['add_prod_cat_id'];
                $itemIdx = (int)$inputs[3] - 1;
                $itemName = $productsByCategory[$catId]['items'][$itemIdx] ?? null;
                
                if (!$itemName) return $this->response("CON Invalid product.\n0. Back");

                $temp = $session->temp_data;
                $temp['add_prod_name'] = $itemName;
                $session->update(['temp_data' => $temp]);
                return $this->response("CON Enter price in KES (numbers only):");
            }

            // Step D: Unit selection
            if ($addStep == 4) {
                $price = $inputs[4];
                if (!is_numeric($price)) return $this->response("CON Invalid price. Enter numbers only:");

                $temp = $session->temp_data;
                $temp['add_prod_price'] = $price;
                $session->update(['temp_data' => $temp]);
                return $this->response("CON Select unit:\n1. kg\n2. piece\n3. bunch\n4. litre");
            }

            // Step E: Confirmation
            if ($addStep == 5) {
                $units = ['1' => 'kg', '2' => 'piece', '3' => 'bunch', '4' => 'litre'];
                $unit = $units[$inputs[5]] ?? 'kg';
                
                $temp = $session->temp_data;
                $temp['add_prod_unit'] = $unit;
                $session->update(['temp_data' => $temp]);

                $catName = $productsByCategory[$temp['add_prod_cat_id']]['name'];
                return $this->response("CON Confirm:\nCat: $catName\nProd: {$temp['add_prod_name']}\nPrice: KES {$temp['add_prod_price']} per $unit\n1. SAVE\n2. CANCEL");
            }

            // Save Action
            if ($addStep == 6) {
                if ($inputs[6] == '1') {
                    $temp = $session->temp_data;
                    Product::create([
                        'farmer_id' => $user->id,
                        'name' => $temp['add_prod_name'],
                        'price' => $temp['add_prod_price'],
                        'unit' => $temp['add_prod_unit'],
                        'available' => true,
                        'category_id' => $temp['add_prod_cat_id']
                    ]);
                    return $this->response("END Product saved! Your product list has been updated.");
                }
                return $this->response("END Product addition cancelled.");
            }
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    /**
     * Check Farmer Earnings
     */
    private function handleFarmerEarnings($user)
    {
        $earnings = Payout::where('farmer_id', $user->id)
            ->where('status', 'completed')
            ->whereMonth('paid_at', Carbon::now()->month)
            ->whereYear('paid_at', Carbon::now()->year)
            ->sum('amount');

        return $this->response("END Your total earnings this month is KES " . number_format($earnings, 2) . ".");
    }

    /**
     * Unregistered User Registration Flow
     */
    private function handleRegistrationFlow($inputs, $session, $phone)
    {
        $step = count($inputs);
        if (empty($inputs[0])) $step = 0;

        if ($step == 0) {
            return $this->response("CON Welcome to Local Farm Connect!\nYou are not registered.\n1. Register as Farmer\n2. Register as Buyer\n0. Exit");
        }

        if ($inputs[0] == '1') { // Farmer Registration
            if ($step == 1) return $this->response("CON Enter your full name:");
            if ($step == 2) {
                $temp = ['name' => $inputs[1]];
                $session->update(['temp_data' => $temp]);
                return $this->response("CON Enter 4-digit PIN:");
            }
            if ($step == 3) {
                if (!preg_match('/^[0-9]{4}$/', $inputs[2])) {
                    return $this->response("CON Invalid PIN. Enter 4-digit PIN:");
                }
                $temp = $session->temp_data;
                User::create([
                    'name'        => $temp['name'],
                    'phone'       => $phone,
                    'password'    => Hash::make($inputs[2]), // PIN as password for farmer
                    'role'        => 'farmer',
                    'is_approved' => false,
                    'is_active'   => true
                ]);
                return $this->response("END Registration submitted! Please wait for admin approval. You will receive an SMS soon.");
            }
        }

        if ($inputs[0] == '2') { // Buyer Registration (Optional Placeholder)
            if ($step == 1) return $this->response("CON Enter your full name:");
            if ($step == 2) return $this->response("CON Create a password (min 6 chars):");
            if ($step == 3) {
                User::create([
                    'name'        => $inputs[1],
                    'phone'       => $phone,
                    'password'    => Hash::make($inputs[2]),
                    'role'        => 'buyer',
                    'is_approved' => true,
                    'is_active'   => true
                ]);
                return $this->response("END Buyer registration successful! You can now browse products on our web portal or USSD.");
            }
        }

        return $this->response("END Invalid input.");
    }

    /**
     * Handle Buyer USSD Flow
     */
    private function handleBuyerFlow($inputArray, $session, $user)
    {
        // Get relative inputs (strip mode selection if dual role)
        $relativeInputs = $inputArray;
        if ($user->hasBothRoles() && count($inputArray) > 0 && ($inputArray[0] == '1' || $inputArray[0] == '2')) {
            array_shift($relativeInputs);
        }

        $step = count($relativeInputs);
        $lastInput = end($relativeInputs);

        // Main Buyer Menu
        if ($step == 0 || (empty($lastInput) && $step == 1)) {
            $session->update(['current_menu' => 'buyer_main', 'temp_data' => null]);
            $cartCount = count($session->cart_data ?? []);
            return $this->response("CON Welcome to Local Farm Connect Buyer\n1. Browse Products\n2. My Cart ($cartCount items)\n3. My Orders\n0. Exit");
        }

        $mainChoice = $relativeInputs[0];

        switch ($mainChoice) {
            case '1': // Browse Products
                return $this->handleBuyerBrowse($relativeInputs, $session, $user);
            case '2': // My Cart
                return $this->handleBuyerCart($relativeInputs, $session, $user);
            case '3': // My Orders
                return $this->handleBuyerOrders($relativeInputs, $session, $user);
            case '0':
                return $this->response("END Goodbye!");
            default:
                return $this->response("CON Invalid option.\n1. Browse Products\n2. My Cart\n3. My Orders\n0. Exit");
        }
    }

    private function handleBuyerBrowse($levels, $session, $user)
    {
        $step = count($levels);

        // Categories
        if ($step == 1) {
            $categories = \App\Models\ProductCategory::take(4)->get();
            $menu = "CON Select category:\n";
            foreach ($categories as $index => $cat) {
                $menu .= ($index + 1) . ". {$cat->name}\n";
            }
            $menu .= "0. Back";
            return $this->response($menu);
        }

        // Product List
        if ($step == 2) {
            if ($levels[1] === '0') return $this->handleBuyerFlow([], $session, $user);

            $catIdx = (int)$levels[1] - 1;
            if ($catIdx < 0) return $this->response("CON Invalid selection.\n0. Back");

            $category = \App\Models\ProductCategory::skip($catIdx)->first();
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
            if ($pIdx == 0) return $this->handleBuyerBrowse(array_slice($levels, 0, 1), $session, $user);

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
            if ($choice === '0') return $this->handleBuyerBrowse(array_slice($levels, 0, 2), $session, $user);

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
            if ($levels[4] == '1') return $this->handleBuyerCart(['2'], $session, $user); // Go to cart
            return $this->handleBuyerBrowse([], $session, $user); // Restart browse
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function handleBuyerCart($levels, $session, $user)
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
            if ($levels[1] === 'b') return $this->handleBuyerFlow([], $session, $user);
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
            return $this->processBuyerCheckout($session, $user);
        }

        return $this->response("CON Invalid input.\n0. Back");
    }

    private function processBuyerCheckout($session, $user)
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
        $mpesa = app(\App\Services\MpesaService::class);
        $stkResponse = $mpesa->stkPush($user->phone, $order->total_amount, $order->id);

        if ($stkResponse && isset($stkResponse['ResponseCode']) && $stkResponse['ResponseCode'] == '0') {
            \App\Models\Payment::create([
                'order_id' => $order->id,
                'checkout_request_id' => $stkResponse['CheckoutRequestID'],
                'amount' => $order->total_amount,
                'status' => 'pending',
                'payment_method' => 'mpesa_stk'
            ]);

            // Dispatch simulation job
            \App\Jobs\SimulatePaymentSuccess::dispatch($order->id)->delay(now()->addSeconds(30));

            $session->update(['cart_data' => [], 'temp_data' => null]);
            return $this->response("END Payment request sent to your phone. You will receive an SMS confirmation shortly.\nPlease dial our USSD service again later to check your order status.");
        }

        return $this->response("END Failed to initiate payment. Please try again later.");
    }

    private function handleBuyerOrders($levels, $session, $user)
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

    /**
     * Clean inputs by handling '0' as a "Back" command.
     * e.g., ['1', '2', '0'] becomes ['1']
     */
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

    /**
     * Format response for Africa's Talking
     */
    private function response($text)
    {
        return response($text, 200)->header('Content-Type', 'text/plain');
    }
}
