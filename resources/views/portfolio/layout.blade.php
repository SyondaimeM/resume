@php
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $portfolio->profile?->full_name ?? $portfolio->name,
        'jobTitle' => $portfolio->profile?->professional_title,
        'description' => $portfolio->profile?->professional_summary,
        'url' => $portfolio->url(),
        'sameAs' => array_values(array_filter([$portfolio->profile?->linkedin_url, $portfolio->profile?->github_url])),
    ];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $portfolio->seo_title ?: trim(($portfolio->profile?->full_name ?? $portfolio->name).' · '.($portfolio->profile?->professional_title ?? 'Professional Portfolio')) }}</title>
    @if($portfolio->seo_description)<meta name="description" content="{{ $portfolio->seo_description }}">@elseif($portfolio->profile?->professional_summary)<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($portfolio->profile->professional_summary), 300) }}">@endif
    <link rel="canonical" href="{{ $portfolio->url() }}">
    @if($preview)<meta name="robots" content="noindex,nofollow">@endif
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $portfolio->seo_title ?: $portfolio->name }}">
    @if($portfolio->seo_description)<meta property="og:description" content="{{ $portfolio->seo_description }}">@endif
    <meta property="og:url" content="{{ $portfolio->url() }}">
    @if($portfolio->og_image)<meta property="og:image" content="{{ str_starts_with($portfolio->og_image, 'http') ? $portfolio->og_image : url('/storage/'.$portfolio->og_image) }}">@elseif($portfolio->profile?->profile_photo)<meta property="og:image" content="{{ url('/storage/'.$portfolio->profile->profile_photo) }}">@endif
    <meta name="color-scheme" content="{{ $theme['mode'] }}">
    <script type="application/ld+json">@json($structuredData)</script>
    <style>
        :root{font-family:{{ $theme['font_stack'] }};color-scheme:{{ $theme['mode'] }};--primary:{{ $theme['primary_color'] }};--accent:{{ $theme['secondary_color'] }}}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:#f7f8fa;color:#19212d;line-height:1.65}
        body.mode-dark{background:#0d1420;color:#e5edf6}a{color:var(--accent);text-underline-offset:3px}a:focus-visible,button:focus-visible{outline:3px solid var(--accent);outline-offset:3px}
        .skip-link{position:absolute;left:-10000px;top:8px;background:#fff;padding:10px;z-index:5}.skip-link:focus{left:8px}
        .portfolio-shell{--surface:#fff;--muted:#5e6978;max-width:1060px;margin:0 auto;padding:32px 28px 72px}
        .mode-dark .portfolio-shell{--surface:#141e2c;--muted:#a9b5c5}
        .portfolio-header{background:var(--surface);border-radius:18px;padding:clamp(24px,5vw,56px);box-shadow:0 12px 40px rgba(20,35,55,.07);border-top:5px solid var(--primary)}
        .portfolio-header.header-layout-left{display:flex;align-items:center;gap:32px}.portfolio-header.header-layout-center{text-align:center}.portfolio-header.header-layout-split{display:grid;grid-template-columns:1fr auto;align-items:center;gap:24px}
        .profile-photo{width:128px;height:128px;object-fit:cover;border-radius:50%;border:4px solid var(--accent);flex:none}.portfolio-header.header-layout-center .profile-photo{margin:0 auto 18px}.portfolio-header.header-layout-split .profile-photo{grid-column:2;grid-row:1}
        .hero-copy{min-width:0}.portfolio-header.header-layout-split .hero-copy{grid-column:1;grid-row:1}
        .eyebrow{color:var(--accent);font-weight:700;letter-spacing:.08em;text-transform:uppercase;font-size:.82rem}
        h1{color:var(--primary);font-size:clamp(2rem,5vw,3.55rem);line-height:1.12;margin:.25rem 0}.mode-dark h1{color:#f5f8fc}
        .professional-title{font-size:1.2rem;font-weight:650;margin:.5rem 0}.profile-summary{max-width:75ch;color:var(--muted);white-space:pre-line}
        .social-links,.hero-actions,.section-nav{display:flex;flex-wrap:wrap;gap:12px;align-items:center}.header-layout-center .social-links,.header-layout-center .hero-actions{justify-content:center}
        .action-link{display:inline-flex;padding:10px 16px;border-radius:999px;background:var(--primary);color:#fff;text-decoration:none;font-weight:700}.action-link:hover{filter:brightness(1.12);color:#fff}
        .section-nav{position:sticky;top:0;z-index:2;margin:20px 0;padding:12px 0;background:rgba(247,248,250,.94);backdrop-filter:blur(8px)}
        .mode-dark .section-nav{background:rgba(13,20,32,.94)}.section-nav a{padding:5px 10px;border-radius:999px;text-decoration:none;color:inherit;font-size:.92rem}.section-nav a:hover{background:var(--surface)}
        .portfolio-section{background:var(--surface);border-radius:14px;padding:clamp(20px,4vw,36px);margin:18px 0;box-shadow:0 8px 26px rgba(20,35,55,.045);scroll-margin-top:82px}
        h2{color:var(--primary);font-size:1.5rem;line-height:1.25;margin:0 0 20px}.mode-dark h2{color:#f3f6fa}
        .content-item{padding:0 0 20px;margin:0 0 20px;border-bottom:1px solid rgba(120,135,150,.22)}.content-item:last-child{padding-bottom:0;margin-bottom:0;border:0}
        .item-heading{display:flex;justify-content:space-between;align-items:baseline;gap:16px;flex-wrap:wrap}.item-heading h3{margin:0;color:var(--primary);font-size:1.1rem}.mode-dark .item-heading h3{color:#eaf2fc}
        .item-meta,.muted{color:var(--muted);font-size:.92rem}.item-meta{margin:.15rem 0 .65rem}
        .tag-list{display:flex;flex-wrap:wrap;gap:7px;padding:0;list-style:none}.tag-list li{border:1px solid rgba(120,135,150,.32);border-radius:999px;padding:3px 10px;font-size:.84rem}
        .portfolio-footer{text-align:center;color:var(--muted);font-size:.88rem;margin-top:30px}
        .template-modern-developer .portfolio-header{border-top:0;border-left:5px solid var(--accent);border-radius:4px 20px 20px 4px}
        .template-modern-developer .portfolio-section{border:1px solid rgba(120,135,150,.2);border-radius:8px}
        .template-modern-developer .tag-list li{background:color-mix(in srgb,var(--accent) 12%,transparent);border-color:transparent}
        .template-executive-professional .portfolio-shell{max-width:950px}
        .template-executive-professional .portfolio-header{border-top:1px solid rgba(120,135,150,.35);border-bottom:4px solid var(--primary);border-radius:0;text-align:center;box-shadow:none}
        .template-executive-professional .portfolio-section{border-radius:0;box-shadow:none;border-bottom:1px solid rgba(120,135,150,.24)}
        .template-executive-professional h1,.template-executive-professional h2{letter-spacing:.02em}
        @media(max-width:680px){.portfolio-shell{padding:16px 14px 44px}.portfolio-header.header-layout-left,.portfolio-header.header-layout-split{display:block}.profile-photo{width:100px;height:100px;margin-bottom:14px}.section-nav{position:static}.template-modern-developer .portfolio-header{border-left:0;border-top:5px solid var(--accent)}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{animation-duration:.01ms!important;transition-duration:.01ms!important}}
    </style>
</head>
<body class="mode-{{ $theme['mode'] }} {{ trim($__env->yieldContent('templateClass')) }}">
<a class="skip-link" href="#main-content">Skip to content</a>
<main class="portfolio-shell">
    @yield('content')
    <footer class="portfolio-footer">© {{ date('Y') }} {{ $portfolio->profile?->full_name ?? $portfolio->name }}</footer>
</main>
@if($preview)<div style="position:fixed;right:12px;bottom:12px;background:#111827;color:#fff;padding:8px 12px;border-radius:6px;z-index:10">Private preview — not public</div>@endif
</body>
</html>
