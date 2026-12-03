<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteRequestComment extends Model
{
    protected $fillable = [
        'quote_request_id',
        'user_id',
        'body',
    ];

    public function quoteRequest()
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
