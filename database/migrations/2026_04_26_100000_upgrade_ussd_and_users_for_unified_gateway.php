<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Upgrades:
     *  1. users        → add ussd_default_mode, needs_pin_reset already exists
     *  2. users        → broaden role enum to include 'both'
     *  3. orders       → add order_number (unique, auto-generated)
     *  4. ussd_sessions→ replace old farmer-only schema with unified schema
     */
    public function up(): void
    {
        // ── 1. Add ussd_default_mode to users ─────────────────────────────
        if (!Schema::hasColumn('users', 'ussd_default_mode')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('ussd_default_mode')->default('buyer')->after('language');
                // Note: SQLite does not support native enum ALTER, so we use string
            });
        }

        // ── 2. Add order_number to orders (if not present) ────────────────
        if (!Schema::hasColumn('orders', 'order_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('order_number')->nullable()->unique()->after('id');
            });

            // Back-fill existing rows with a generated order number
            $orders = DB::table('orders')->whereNull('order_number')->get();
            foreach ($orders as $order) {
                DB::table('orders')
                    ->where('id', $order->id)
                    ->update(['order_number' => 'LFC-' . str_pad($order->id, 5, '0', STR_PAD_LEFT)]);
            }
        }

        // ── 3. Upgrade ussd_sessions to unified schema ────────────────────
        // Drop the old table and recreate with the full unified schema.
        Schema::dropIfExists('ussd_sessions');

        Schema::create('ussd_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->string('phone_number', 20);
            // user_id replaces farmer_id — nullable because user may not be registered yet
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            // mode tracks whether this session is operating in 'farmer' or 'buyer' context
            $table->enum('mode', ['farmer', 'buyer'])->nullable();
            // current_menu tracks the state-machine position
            $table->string('current_menu')->default('main');
            // cart_data holds buyer's in-progress cart items as JSON
            $table->json('cart_data')->nullable();
            // temp_data holds multi-step input during registration / product creation
            $table->json('temp_data')->nullable();
            $table->timestamp('last_activity')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore the original ussd_sessions schema
        Schema::dropIfExists('ussd_sessions');
        Schema::create('ussd_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->string('phone_number');
            $table->foreignId('farmer_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('current_menu')->default('main');
            $table->json('data')->nullable();
            $table->timestamp('last_activity')->useCurrent();
            $table->timestamps();
        });

        if (Schema::hasColumn('users', 'ussd_default_mode')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('ussd_default_mode');
            });
        }

        if (Schema::hasColumn('orders', 'order_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('order_number');
            });
        }
    }
};
