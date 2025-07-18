<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 0;
    public const STATUS_COMPLETED = 1;
    public const STATUS_FAILED = 2;
    public const STATUS_REFUND_CREATED = 3;
    public const STATUS_REFUND_REFUNDED = 4;
    public const STATUS_REFUND_REJECTED = 5;

    protected $fillable = [
        'user_id',
        'payment_id',
        'status',
        'is_express',
        'cancel_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
