<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\PortfolioDocument;
use App\Services\PortfolioAnalyticsService;
use App\Services\PortfolioResolverService;
use App\Services\PortfolioTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PortfolioPublicController extends Controller
{
    public function show(
        string $slug,
        PortfolioResolverService $resolver,
        PortfolioAnalyticsService $analytics,
        PortfolioTemplateService $templates,
        Request $request
    ) {
        $portfolio = $resolver->publishedSlug($slug);

        return $this->render($portfolio, $request, $analytics, $templates);
    }

    public function showDomain(
        Request $request,
        string $domain,
        PortfolioResolverService $resolver,
        PortfolioAnalyticsService $analytics,
        PortfolioTemplateService $templates
    ) {
        $portfolio = $resolver->publishedDomain($domain);

        return $this->render($portfolio, $request, $analytics, $templates);
    }

    public function resumeDomain(
        Request $request,
        string $domain,
        PortfolioResolverService $resolver,
        PortfolioAnalyticsService $analytics
    ) {
        $portfolio = $resolver->publishedDomain($domain);

        return $this->download($portfolio, $request, $analytics);
    }

    public function resumeCurrentDomain(
        Request $request,
        PortfolioResolverService $resolver,
        PortfolioAnalyticsService $analytics
    ) {
        $portfolio = $resolver->publishedDomain($request->getHost());

        return $this->download($portfolio, $request, $analytics);
    }

    private function render(Portfolio $portfolio, Request $request, PortfolioAnalyticsService $analytics, PortfolioTemplateService $templates)
    {
        $analytics->record($portfolio, $request, 'page_view');

        return view('portfolio.render', [
            'portfolio' => $portfolio,
            'theme' => $templates->theme($portfolio),
            'preview' => false,
        ]);
    }

    public function resume(
        string $slug,
        PortfolioResolverService $resolver,
        PortfolioAnalyticsService $analytics,
        Request $request
    ) {
        $portfolio = $resolver->publishedSlug($slug);

        return $this->download($portfolio, $request, $analytics);
    }

    private function download(Portfolio $portfolio, Request $request, PortfolioAnalyticsService $analytics)
    {
        $document = $portfolio->activeDocument;
        abort_unless($document instanceof PortfolioDocument && $document->exists(), 404);
        $analytics->record($portfolio, $request, 'pdf_download');

        return response()->download(
            Storage::disk(PortfolioDocument::DISK)->path($document->file_path),
            $portfolio->slug.'-resume.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    public function sitemap()
    {
        $xml = Cache::remember('portfolio.sitemap', now()->addHour(), function () {
            $urls = [rtrim(config('app.url'), '/')];
            foreach (Portfolio::published()->where('is_primary', false)->get(['slug', 'domain', 'updated_at']) as $portfolio) {
                $urls[] = $portfolio->url();
            }
            $items = collect($urls)->unique()->map(fn ($url) => '<url><loc>'.e($url).'</loc></url>')->implode('');

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$items.'</urlset>';
        });

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
