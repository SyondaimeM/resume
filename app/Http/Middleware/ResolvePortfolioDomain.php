<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PortfolioPublicController;
use App\Models\Portfolio;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ResolvePortfolioDomain
{
    public function handle(Request $request, Closure $next)
    {
        $host = strtolower($request->getHost());
        $applicationHost = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));
        if ($host === '' || $host === $applicationHost) {
            return $next($request);
        }

        $portfolio = Portfolio::where('domain', $host)->first();
        if (!$portfolio) {
            return $next($request);
        }
        abort_unless($portfolio->isPublished(), 404);
        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);

        $path = '/'.ltrim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }
        if (!in_array($path, ['/', '/resume.pdf', '/sitemap.xml'], true)) {
            abort(404);
        }

        $limit = $path === '/resume.pdf' ? 30 : 60;
        $key = 'custom-portfolio:'.$host.':'.$path.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response('Too many requests.', 429)
                ->header('Retry-After', RateLimiter::availableIn($key));
        }
        RateLimiter::hit($key, 60);

        if ($path === '/sitemap.xml') {
            return app(PortfolioPublicController::class)->sitemap();
        }

        $response = app()->call(
            [app(PortfolioPublicController::class), $path === '/resume.pdf' ? 'resumeDomain' : 'showDomain'],
            ['request' => $request, 'domain' => $host]
        );

        return $response instanceof View ? response($response->render()) : $response;
    }
}
