<?php

namespace App\Models\Concerns;

use App\Models\Portfolio;

trait BelongsToPortfolio
{
    public static function bootBelongsToPortfolio(): void
    {
        $flush = function ($model) {
            Portfolio::flushCacheFor($model->portfolio_id);
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
