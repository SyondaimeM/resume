<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioTemplate extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'preview_image', 'configuration', 'is_active'];

    protected $casts = ['configuration' => 'array', 'is_active' => 'boolean'];

    public function portfolios()
    {
        return $this->hasMany(Portfolio::class, 'template_id');
    }
}
