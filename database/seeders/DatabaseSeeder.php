<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProductCategorySeeder::class,
            ProductStockImageSeeder::class,
        ]);

        // Admin
        User::create([
            'name' => 'System Admin',
            'email' => 'admin@example.com',
            'phone' => '254700000000',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_approved' => true,
        ]);

        // Approved Farmer
        $farmer = User::create([
            'name' => 'Farmer Joseph',
            'phone' => '254711111111',
            'pin' => Hash::make('1234'),
            'role' => 'farmer',
            'location' => 'Nakuru',
            'is_approved' => true,
        ]);

        // Products for Farmer
        $p1 = Product::create([
            'farmer_id' => $farmer->id,
            'name' => 'Organic Tomatoes',
            'price' => 50,
            'unit' => 'kg',
            'category' => 'Vegetables',
            'image_path' => 'products/tomatoes.jpg',
            'available' => true,
            'is_featured' => true,
        ]);

        $p2 = Product::create([
            'farmer_id' => $farmer->id,
            'name' => 'Fresh Maize',
            'price' => 2000,
            'unit' => 'bag',
            'category' => 'Grains',
            'image_path' => 'products/maize.jpg',
            'available' => true,
            'is_featured' => true,
        ]);

        // Buyer
        $buyer = User::create([
            'name' => 'John Buyer',
            'phone' => '254722222222',
            'password' => Hash::make('password'),
            'role' => 'buyer',
            'is_approved' => true,
        ]);

        // Sample Paid Order
        $order = Order::create([
            'buyer_id' => $buyer->id,
            'farmer_id' => $farmer->id,
            'total_amount' => 1050,
            'delivery_fee' => 50,
            'delivery_method' => 'farmer_delivery',
            'status' => 'paid',
            'delivery_address' => '123 Garden Estate, Nairobi'
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $p1->id,
            'quantity' => 20,
            'unit_price' => 50,
            'subtotal' => 1000
        ]);
    }
}
