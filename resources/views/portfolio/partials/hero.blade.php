<div class="hero-copy">
    @if($portfolio->profile?->availability_status)<div class="eyebrow">{{ $portfolio->profile->availability_status }}</div>@endif
    <h1>{{ $portfolio->profile?->full_name ?? $portfolio->name }}</h1>
    @if($portfolio->profile?->professional_title)<p class="professional-title">{{ $portfolio->profile->professional_title }}</p>@endif
    @if($portfolio->profile?->location)<p class="muted">{{ $portfolio->profile->location }}</p>@endif
    @if($theme['show_social'])
        <div class="social-links" aria-label="Professional links">
            @if($portfolio->profile?->email)<a href="mailto:{{ $portfolio->profile->email }}">Email</a>@endif
            @if($portfolio->profile?->website)<a href="{{ $portfolio->profile->website }}" rel="me noopener">Website</a>@endif
            @if($portfolio->profile?->linkedin_url)<a href="{{ $portfolio->profile->linkedin_url }}" rel="me noopener" target="_blank">LinkedIn</a>@endif
            @if($portfolio->profile?->github_url)<a href="{{ $portfolio->profile->github_url }}" rel="me noopener" target="_blank">GitHub</a>@endif
        </div>
    @endif
    @php
        $resumeLink = null;
        if ($portfolio->activeDocument) {
            $resumeLink = $preview
                ? route('admin.portfolios.document.download', [$portfolio, $portfolio->activeDocument])
                : route('portfolios.resume', $portfolio->slug);
        }
    @endphp
    @if($resumeLink)<div class="hero-actions mt-3"><a class="action-link" href="{{ $resumeLink }}">{{ $theme['cta_text'] }}</a></div>@endif
</div>
@if($theme['show_photo'] && $portfolio->profile?->profile_photo)
    <img class="profile-photo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($portfolio->profile->profile_photo) }}" alt="Portrait of {{ $portfolio->profile->full_name }}">
@endif
