<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PortfolioProject extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_projects';

    protected $fillable = [
        'title', 'slug', 'description', 'technologies', 'project_url', 'github_url',
        'thumbnail', 'display_order', 'is_featured',
    ];

    protected $casts = ['is_featured' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $project) {
            if (!$project->slug) {
                $base = Str::slug($project->title) ?: 'project';
                $slug = $base;
                $n = 2;
                while (static::where('portfolio_id', $project->portfolio_id)
                    ->where('slug', $slug)->where('id', '!=', $project->id ?? 0)->exists()) {
                    $slug = $base.'-'.$n++;
                }
                $project->slug = $slug;
            }
        });
    }

    public function technologyList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->technologies))));
    }
}
