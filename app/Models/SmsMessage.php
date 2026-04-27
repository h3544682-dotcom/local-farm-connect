<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    protected $fillable = [
        'user_id',
        'recipient_phone',
        'message',
        'type',
        'status',
        'africastalking_message_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
