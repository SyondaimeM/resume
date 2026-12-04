@php
    $templateSlug = $portfolio->template?->slug;
    if (!array_key_exists($templateSlug, config('portfolio_templates.templates', []))) {
        $templateSlug = config('portfolio_templates.default', 'minimal-professional');
    }
    $theme = $theme ?? app(\App\Services\PortfolioTemplateService::class)->theme($portfolio);
    $highlights = $portfolio->experiences->flatMap(fn ($experience) => $experience->achievementLines())->values();
    $sectionHasContent = [
        'summary' => (bool) $portfolio->profile?->professional_summary,
        'highlights' => $highlights->isNotEmpty(),
        'experience' => $portfolio->experiences->isNotEmpty(),
        'skills' => $portfolio->skills->isNotEmpty(),
        'projects' => $portfolio->projects->isNotEmpty(),
        'education' => $portfolio->educations->isNotEmpty(),
        'certifications' => $portfolio->certifications->isNotEmpty(),
    ];
    $visibleSections = collect($theme['section_order'])
        ->reject(fn ($section) => in_array($section, $theme['hidden_sections'], true) || empty($sectionHasContent[$section]))
        ->values();
@endphp
@include('portfolio.templates.'.$templateSlug)
