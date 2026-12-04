<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Portfolio extends Model
{
    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';
    public const ARCHIVED = 'archived';
    public const STATUSES = [self::DRAFT, self::PUBLISHED, self::ARCHIVED];

    protected $fillable = [
        'name', 'slug', 'domain', 'template_id', 'theme_configuration',
        'seo_title', 'seo_description', 'og_image', 'status', 'published_at',
    ];

    protected $casts = [
        'theme_configuration' => 'array',
        'is_primary' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $portfolio) {
            if ($portfolio->isDirty('slug')) {
                Cache::forget(self::cacheKey($portfolio->getOriginal('slug')));
            }
            if ($portfolio->isDirty('domain')) {
                Cache::forget(self::domainCacheKey($portfolio->getOriginal('domain')));
            }
        });
        static::saved(function (self $portfolio) {
            self::flushCacheFor($portfolio->id);
            Cache::forget(self::cacheKey($portfolio->getOriginal('slug')));
            Cache::forget(self::domainCacheKey($portfolio->getOriginal('domain')));
            Cache::forget(self::domainCacheKey($portfolio->domain));
            Cache::forget('portfolio.sitemap');
        });
        static::deleting(function (self $portfolio) {
            // Child rows are removed by foreign-key cascade, so delete stored files first.
            $portfolio->documents->each->delete();
            foreach (array_filter([$portfolio->og_image, $portfolio->profile?->profile_photo]) as $path) {
                if (!preg_match('/^https?:\/\//i', $path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            $portfolio->projects->pluck('thumbnail')->filter()->each(function ($path) {
                if (!preg_match('/^https?:\/\//i', $path)) {
                    Storage::disk('public')->delete($path);
                }
            });
        });
        static::deleted(function (self $portfolio) {
            self::flushCacheFor($portfolio->id, $portfolio->slug, $portfolio->domain);
            Cache::forget('portfolio.sitemap');
        });
    }

    public static function primary(): self
    {
        return static::where('is_primary', true)->first() ?? tap(new static(), function (self $portfolio) {
            $portfolio->forceFill([
                'name' => config('portfolio.profile.name', 'Primary portfolio'),
                'status' => self::PUBLISHED,
                'is_primary' => true,
                'published_at' => now(),
            ])->save();
        });
    }

    public static function cacheKey(?string $slug): string
    {
        return 'portfolio.public.'.$slug;
    }

    public static function domainCacheKey(?string $domain): string
    {
        return 'portfolio.domain.'.$domain;
    }

    public static function flushCacheFor(?int $id, ?string $slug = null, ?string $domain = null): void
    {
        $portfolio = $id ? static::query()->find($id, ['slug', 'domain']) : null;
        Cache::forget(self::cacheKey($slug ?? $portfolio?->slug));
        Cache::forget(self::domainCacheKey($domain ?? $portfolio?->domain));
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function template()
    {
        return $this->belongsTo(PortfolioTemplate::class, 'template_id');
    }

    public function profile()
    {
        return $this->hasOne(PortfolioProfile::class);
    }

    public function experiences()
    {
        return $this->hasMany(PortfolioExperience::class)->orderBy('display_order')->orderBy('id');
    }

    public function educations()
    {
        return $this->hasMany(PortfolioEducation::class)->orderBy('display_order')->orderBy('id');
    }

    public function skills()
    {
        return $this->hasMany(PortfolioSkill::class)->orderBy('display_order')->orderBy('id');
    }

    public function projects()
    {
        return $this->hasMany(PortfolioProject::class)->orderBy('display_order')->orderBy('id');
    }

    public function certifications()
    {
        return $this->hasMany(PortfolioCertification::class)->orderBy('display_order')->orderBy('id');
    }

    public function documents()
    {
        return $this->hasMany(PortfolioDocument::class);
    }

    public function activeDocument()
    {
        return $this->hasOne(PortfolioDocument::class)->where('is_active', true)->latestOfMany();
    }

    public function analytics()
    {
        return $this->hasMany(PortfolioAnalytic::class);
    }

    public function url(): string
    {
        if ($this->is_primary) {
            return url('/');
        }
        if ($this->domain) {
            return 'https://'.$this->domain;
        }

        return url('/'.$this->slug);
    }

    public function resumeUrl(): string
    {
        return rtrim($this->url(), '/').'/resume.pdf';
    }
}
