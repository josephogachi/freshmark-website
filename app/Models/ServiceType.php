<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'long_description', // Added for detailed content
        'turnaround_hours',
        'image_url', 
        'gallery',          // Added for multi-image arrays
    ];

    protected $casts = [
        'gallery' => 'array', // Automatically encodes/decodes JSON gallery array
    ];

    public function pricingRules()
    {
        return $this->hasMany(PricingRule::class);
    }
}