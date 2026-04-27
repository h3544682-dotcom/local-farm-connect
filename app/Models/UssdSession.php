<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UssdSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'phone_number',
        'user_id',
        'mode',
        'current_menu',
        'cart_data',
        'temp_data',
        'last_activity',
    ];

    protected $casts = [
        'cart_data'     => 'array',
        'temp_data'     => 'array',
        'last_activity' => 'datetime',
    ];

    /**
     * The user associated with this session (may be null for unregistered users).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Convenience: add a product to the cart stored in this session.
     *
     * @param int    $productId
     * @param string $productName
     * @param float  $price
     * @param string $unit
     * @param int    $quantity
     * @param int    $farmerId
     */
    public function addToCart(int $productId, string $productName, float $price, string $unit, int $quantity, int $farmerId): void
    {
        $cart = $this->cart_data ?? [];

        // Check if item already in cart → increase quantity
        foreach ($cart as &$item) {
            if ($item['product_id'] === $productId) {
                $item['quantity'] += $quantity;
                $item['subtotal']  = $item['unit_price'] * $item['quantity'];
                $this->update(['cart_data' => $cart]);
                return;
            }
        }
        unset($item);

        $cart[] = [
            'product_id'   => $productId,
            'product_name' => $productName,
            'unit_price'   => $price,
            'unit'         => $unit,
            'quantity'     => $quantity,
            'subtotal'     => $price * $quantity,
            'farmer_id'    => $farmerId,
        ];

        $this->update(['cart_data' => $cart]);
    }

    /**
     * Convenience: clear the cart.
     */
    public function clearCart(): void
    {
        $this->update(['cart_data' => []]);
    }

    /**
     * Convenience: compute cart total.
     */
    public function cartTotal(): float
    {
        return collect($this->cart_data ?? [])->sum('subtotal');
    }

    /**
     * Convenience: count cart items.
     */
    public function cartCount(): int
    {
        return count($this->cart_data ?? []);
    }
}
