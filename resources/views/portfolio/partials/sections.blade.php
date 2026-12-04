@php
    $sectionTitles = [
        'summary' => 'Professional Summary',
        'highlights' => 'Career Highlights',
        'experience' => 'Experience',
        'skills' => 'Skills',
        'projects' => 'Selected Projects',
        'education' => 'Education',
        'certifications' => 'Certifications',
    ];
@endphp
@foreach($visibleSections as $section)
    <section class="portfolio-section" id="{{ $section }}" aria-labelledby="{{ $section }}-title">
        <h2 id="{{ $section }}-title">{{ $sectionTitles[$section] }}</h2>
        @if($section === 'summary')
            <p class="profile-summary">{{ $portfolio->profile->professional_summary }}</p>
        @elseif($section === 'highlights')
            <ul>@foreach($highlights as $highlight)<li>{{ $highlight }}</li>@endforeach</ul>
        @elseif($section === 'experience')
            @foreach($portfolio->experiences as $experience)
                <article class="content-item">
                    <div class="item-heading"><h3>{{ $experience->position }} · {{ $experience->company_name }}</h3><span class="item-meta">{{ $experience->period() }}</span></div>
                    <p class="item-meta">{{ implode(' · ', array_filter([$experience->employment_type, $experience->location])) }}</p>
                    @if($experience->description)<p>{{ $experience->description }}</p>@endif
                    @if($experience->responsibilityLines())<ul>@foreach($experience->responsibilityLines() as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
                    @if($experience->achievementLines())<ul aria-label="Achievements">@foreach($experience->achievementLines() as $line)<li><strong>{{ $line }}</strong></li>@endforeach</ul>@endif
                </article>
            @endforeach
        @elseif($section === 'skills')
            @foreach($portfolio->skills->groupBy(fn ($skill) => $skill->category ?: 'Skills') as $category => $skills)
                <div class="content-item"><h3>{{ $category }}</h3><ul class="tag-list">@foreach($skills as $skill)<li>{{ $skill->skill_name }}</li>@endforeach</ul></div>
            @endforeach
        @elseif($section === 'projects')
            <div class="project-grid">
            @foreach($portfolio->projects as $project)
                <article class="content-item">
                    <div class="item-heading"><h3>{{ $project->title }}</h3>@if($project->is_featured)<span class="eyebrow">Featured</span>@endif</div>
                    @if($project->description)<p>{{ $project->description }}</p>@endif
                    @if($project->technologies)<ul class="tag-list">@foreach($project->technologyList() as $technology)<li>{{ $technology }}</li>@endforeach</ul>@endif
                    <div class="social-links">
                        @if($project->project_url)<a href="{{ $project->project_url }}" target="_blank" rel="noopener">Project</a>@endif
                        @if($project->github_url)<a href="{{ $project->github_url }}" target="_blank" rel="noopener">Source code</a>@endif
                    </div>
                </article>
            @endforeach
            </div>
        @elseif($section === 'education')
            @foreach($portfolio->educations as $education)
                <article class="content-item"><div class="item-heading"><h3>{{ $education->degree }}@if($education->field_of_study), {{ $education->field_of_study }}@endif</h3><span class="item-meta">{{ $education->period() }}</span></div><p>{{ $education->institution }}</p>@if($education->description)<p>{{ $education->description }}</p>@endif</article>
            @endforeach
        @elseif($section === 'certifications')
            @foreach($portfolio->certifications as $certification)
                <article class="content-item"><div class="item-heading"><h3>{{ $certification->certification_name }}</h3>@if($certification->issue_date)<span class="item-meta">{{ $certification->issue_date->format('M Y') }}</span>@endif</div>@if($certification->issuing_organization)<p>{{ $certification->issuing_organization }}</p>@endif @if($certification->credential_url)<a href="{{ $certification->credential_url }}" target="_blank" rel="noopener">View credential</a>@endif</article>
            @endforeach
        @endif
    </section>
@endforeach
