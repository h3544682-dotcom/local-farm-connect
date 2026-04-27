<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'pin',
        'role',
        'is_approved',
        'needs_pin_reset',
        'location',
        'default_latitude',
        'default_longitude',
        'preferred_radius_km',
        'language',
        'is_active',
        'ussd_default_mode', // 'farmer' or 'buyer' – preference when user has both roles
    ];

    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'pin' => 'hashed',
        'is_approved' => 'boolean',
        'needs_pin_reset' => 'boolean',
        'default_latitude' => 'decimal:8',
        'default_longitude' => 'decimal:8',
    ];

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isFarmer()
    {
        return $this->role === 'farmer' || $this->role === 'both';
    }

    public function isBuyer()
    {
        return $this->role === 'buyer' || $this->role === 'both';
    }

    /**
     * Returns true when the user has both farmer and buyer roles.
     */
    public function hasBothRoles()
    {
        return $this->role === 'both';
    }

    public function farm()
    {
        return $this->hasOne(Farm::class, 'farmer_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'farmer_id');
    }

    public function farmerOrders()
    {
        return $this->hasMany(Order::class, 'farmer_id');
    }

    public function buyerOrders()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'farmer_id');
    }

    public function getAverageRatingAttribute()
    {
        return $this->reviews()->avg('rating') ?: 0;
    }

    /**
     * Route notifications for the Africa's Talking channel.
     */
    public function routeNotificationForAfricastalking($notification)
    {
        return $this->phone;
    }
}
