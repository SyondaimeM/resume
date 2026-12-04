<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioAnalytic extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'portfolio_analytics';

    protected $fillable = ['portfolio_id', 'event_type', 'visitor_hash', 'referrer', 'source', 'user_agent'];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
