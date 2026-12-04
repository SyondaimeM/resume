<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PortfolioAnalyticsService
{
    public function record(Portfolio $portfolio, Request $request, string $event): void
    {
        $agent = strtolower((string) $request->userAgent());
        if ($agent === '' || preg_match('/bot|crawler|spider|slurp|preview|monitor|headless/i', $agent)) {
            return;
        }

        $day = Carbon::today();
        $visitorHash = hash_hmac('sha256', $request->ip().'|'.$day->toDateString(), (string) config('app.key'));
        if ($event === 'page_view' && $portfolio->analytics()
            ->where('event_type', $event)
            ->where('visitor_hash', $visitorHash)
            ->where('created_at', '>=', $day)
            ->exists()) {
            return;
        }

        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $source = $referrer ? substr($referrer, 0, 100) : 'direct';

        $portfolio->analytics()->create([
            'event_type' => $event,
            'visitor_hash' => $visitorHash,
            'referrer' => $referrer ? substr($referrer, 0, 255) : null,
            'source' => $source,
        ]);
    }

    public function summary(Portfolio $portfolio, Carbon $start, Carbon $end): array
    {
        $events = $portfolio->analytics()
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);

        return [
            'page_views' => (clone $events)->where('event_type', 'page_view')->count(),
            'unique_visitors' => (clone $events)->where('event_type', 'page_view')->distinct('visitor_hash')->count('visitor_hash'),
            'pdf_downloads' => (clone $events)->where('event_type', 'pdf_download')->count(),
            'referrers' => (clone $events)->whereNotNull('source')->select('source', DB::raw('COUNT(*) as total'))
                ->groupBy('source')->orderByDesc('total')->limit(10)->get(),
            'by_date' => (clone $events)->where('event_type', 'page_view')
                ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
                ->groupBy('date')->orderBy('date')->get(),
        ];
    }
}
