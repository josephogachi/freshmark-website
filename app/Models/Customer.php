<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'branch_id',
        'referral_code',
        'loyalty_balance',
        'google_id', // For Google OAuth login/registration
        'avatar',    // For storing user's Google profile photo
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_id', // Best practice to hide provider IDs from API responses
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',       // Automatically hashes passwords (Laravel 10+)
        'loyalty_balance' => 'float', // Ensures points are always returned as numbers, not strings
    ];

    /**
     * Define the relationship: A customer has many orders.
     * (This fixes the Call to undefined method orders() crash).
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * Define the relationship: A customer belongs to a specific branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}