<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One bulk price change (see PriceAdjustmentController). */
class PriceAdjustment extends Model
{
    protected $fillable = [
        'user_id', 'settings', 'description', 'products_changed', 'variations_changed',
        'changes', 'undone_at', 'undone_by',
    ];

    protected $casts = [
        'settings'  => 'array',
        'undone_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function undoneBy()
    {
        return $this->belongsTo(User::class, 'undone_by');
    }
}
