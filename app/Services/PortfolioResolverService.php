<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Support\Facades\Cache;

class PortfolioResolverService
{
    public function publishedSlug(string $slug): Portfolio
    {
        $portfolio = Cache::remember(Portfolio::cacheKey($slug), now()->addMinutes(10), function () use ($slug) {
            return Portfolio::published()
                ->where('is_primary', false)
                ->where('slug', $slug)
                ->with([
                    'profile', 'template', 'experiences', 'educations', 'skills', 'projects',
                    'certifications', 'activeDocument',
                ])
                ->firstOrFail();
        });
        if ($portfolio->profile) {
            app(PortfolioIdentityService::class)->apply($portfolio->profile);
        }

        return $portfolio;
    }

    public function publishedDomain(string $domain): Portfolio
    {
        $portfolio = Cache::remember(Portfolio::domainCacheKey($domain), now()->addMinutes(10), function () use ($domain) {
            return Portfolio::published()
                ->where('domain', strtolower($domain))
                ->with([
                    'profile', 'template', 'experiences', 'educations', 'skills', 'projects',
                    'certifications', 'activeDocument',
                ])
                ->firstOrFail();
        });
        if ($portfolio->profile) {
            app(PortfolioIdentityService::class)->apply($portfolio->profile);
        }

        return $portfolio;
    }
}
