@extends('admin.layouts.admin_app')

@section('content')
@php
    $editing = $portfolio->exists;
    $selectedTemplate = old('template_id', $portfolio->template_id ?: $templates->firstWhere('slug', config('portfolio_templates.default'))?->id);
    $themeDefaults = $selectedTemplate
        ? ($templates->firstWhere('id', (int) $selectedTemplate)?->configuration ?? $defaultTheme)
        : $defaultTheme;
    $theme = array_merge($themeDefaults, old('theme_configuration', $portfolio->theme_configuration ?? []));
    $profile = $portfolio->profile;
    $jsonFor = function ($relation, $key) use ($portfolio) {
        $rows = $portfolio->exists ? $portfolio->{$relation}->map(fn ($item) => $item->makeHidden(['id', 'portfolio_id', 'created_at', 'updated_at'])->toArray())->values()->all() : [];
        return old($key, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    };
    $sectionOrder = $theme['section_order'] ?? config('portfolio_templates.sections');
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">{{ $editing ? 'Edit portfolio' : 'Create portfolio' }}</h1><p class="text-muted mb-0">Private drafts are visible only to you until published.</p></div>
    <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.portfolios.index') }}">Back to portfolios</a>
</div>
@if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card"><div class="card-body">
<form method="post" action="{{ $editing ? route('admin.portfolios.update', $portfolio) : route('admin.portfolios.store') }}" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif
    <h2 class="h5">Portfolio details</h2>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="name">Portfolio name</label><input class="form-control" id="name" name="name" maxlength="120" required value="{{ old('name', $portfolio->name) }}"></div>
        <div class="form-group col-md-6"><label for="slug">Public URL slug</label><div class="input-group"><div class="input-group-prepend"><span class="input-group-text">{{ rtrim(config('app.url'), '/') }}/</span></div><input class="form-control" id="slug" name="slug" maxlength="60" pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="{{ old('slug', $portfolio->slug) }}"></div><small class="form-text text-muted">Lowercase letters, numbers, and hyphens. Reserved application paths cannot be used.</small></div>
    </div>
    <div class="form-group"><label for="domain">Custom domain (optional)</label><input class="form-control" id="domain" name="domain" placeholder="resume.example.com" value="{{ old('domain', $portfolio->domain) }}"><small class="form-text text-muted">Enter a hostname only, without scheme or path. Configure DNS, HTTPS, and your web server to point this domain to the application. Published portfolios respond on their custom domain.</small></div>
    <div class="form-group"><label for="template_id">Template</label><select class="form-control" id="template_id" name="template_id" required>@foreach($templates as $template)<option value="{{ $template->id }}" @selected((int) $selectedTemplate === $template->id)>{{ $template->name }} — {{ $template->description }}</option>@endforeach</select></div>

    <hr><h2 class="h5">Professional profile</h2>
    <p class="text-muted">Name and personal contact details are shared with the existing primary profile. Professional title and summary remain specific to this portfolio.</p>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="full_name">Full name</label><input class="form-control" id="full_name" name="profile[full_name]" readonly required value="{{ old('profile.full_name', $sharedIdentity['full_name'] ?? $profile?->full_name) }}"></div>
        <div class="form-group col-md-6"><label for="professional_title">Professional title</label><input class="form-control" id="professional_title" name="profile[professional_title]" value="{{ old('profile.professional_title', $profile?->professional_title) }}"></div>
        <div class="form-group col-md-6"><label for="location">Location</label><input class="form-control" id="location" name="profile[location]" readonly value="{{ old('profile.location', $sharedIdentity['location'] ?? $profile?->location) }}"></div>
        <div class="form-group col-md-6"><label for="email">Email</label><input class="form-control" id="email" type="email" name="profile[email]" readonly value="{{ old('profile.email', $sharedIdentity['email'] ?? $profile?->email) }}"></div>
        <div class="form-group col-md-6"><label for="phone">Phone</label><input class="form-control" id="phone" name="profile[phone]" readonly value="{{ old('profile.phone', $sharedIdentity['phone'] ?? $profile?->phone) }}"></div>
        <div class="form-group col-md-6"><label for="website">Website</label><input class="form-control" id="website" type="url" name="profile[website]" value="{{ old('profile.website', $profile?->website) }}"></div>
        <div class="form-group col-md-6"><label for="linkedin_url">LinkedIn URL</label><input class="form-control" id="linkedin_url" type="url" name="profile[linkedin_url]" readonly value="{{ old('profile.linkedin_url', $sharedIdentity['linkedin_url'] ?? $profile?->linkedin_url) }}"></div>
        <div class="form-group col-md-6"><label for="github_url">GitHub URL</label><input class="form-control" id="github_url" type="url" name="profile[github_url]" readonly value="{{ old('profile.github_url', $sharedIdentity['github_url'] ?? $profile?->github_url) }}"></div>
        <div class="form-group col-md-12"><label for="availability_status">Availability (optional)</label><input class="form-control" id="availability_status" name="profile[availability_status]" value="{{ old('profile.availability_status', $profile?->availability_status) }}"></div>
    </div>
    <div class="form-group"><label for="professional_summary">Professional summary</label><textarea class="form-control" id="professional_summary" name="profile[professional_summary]" rows="5">{{ old('profile.professional_summary', $profile?->professional_summary) }}</textarea></div>
    <div class="form-group"><label for="profile_photo_upload">Profile photo (JPG, PNG, or WebP; up to 5 MB)</label><input class="form-control-file" id="profile_photo_upload" type="file" name="profile_photo_upload" accept="image/jpeg,image/png,image/webp">@if($profile?->profile_photo)<small class="form-text text-muted">A profile photo is already uploaded. Leave empty to keep it.</small>@endif</div>

    <hr><h2 class="h5">Independent content</h2>
    <p class="text-muted">Enter each section as a JSON array. Use the supplied examples as a guide; omitted sections may be left as <code>[]</code>. Content is stored only for this portfolio.</p>
    @php
        $jsonFields = [
            'experiences_json' => ['Employment history', 'experiences', [['company_name' => 'Company name', 'position' => 'Role', 'employment_type' => 'Full-time', 'location' => 'City, Region', 'start_date' => '2024-01-01', 'end_date' => null, 'is_current' => true, 'description' => 'Role overview', 'responsibilities' => "Responsibility one\nResponsibility two", 'achievements' => 'Key achievement', 'display_order' => 0]]],
            'skills_json' => ['Skills', 'skills', [['skill_name' => 'Skill name', 'category' => 'Backend', 'proficiency' => null, 'display_order' => 0]]],
            'projects_json' => ['Projects', 'projects', [['title' => 'Project name', 'slug' => 'project-name', 'description' => 'Project description', 'technologies' => 'PHP, Laravel', 'project_url' => 'https://example.com', 'github_url' => 'https://github.com/example/project', 'display_order' => 0, 'is_featured' => true]]],
            'educations_json' => ['Education', 'educations', [['institution' => 'Institution', 'degree' => 'Degree', 'field_of_study' => 'Field of study', 'start_date' => '2018-01-01', 'end_date' => '2022-01-01', 'description' => 'Additional details', 'display_order' => 0]]],
            'certifications_json' => ['Certifications', 'certifications', [['certification_name' => 'Certification', 'issuing_organization' => 'Organization', 'issue_date' => '2024-01-01', 'expiration_date' => null, 'credential_url' => 'https://example.com/credential', 'display_order' => 0]]],
        ];
    @endphp
    @foreach($jsonFields as $field => [$label, $relation, $example])
        <div class="form-group"><label for="{{ $field }}">{{ $label }}</label><textarea class="form-control font-monospace" id="{{ $field }}" name="{{ $field }}" rows="9" spellcheck="false">{{ $jsonFor($relation, $field) }}</textarea><small class="form-text text-muted">Example: <code>{{ json_encode($example[0], JSON_UNESCAPED_SLASHES) }}</code></small></div>
    @endforeach

    <hr><h2 class="h5">Visual theme</h2>
    <div class="form-row">
        <div class="form-group col-md-3"><label for="primary_color">Primary color</label><input class="form-control" id="primary_color" type="color" name="theme_configuration[primary_color]" value="{{ old('theme_configuration.primary_color', $theme['primary_color'] ?? '#1f2937') }}"></div>
        <div class="form-group col-md-3"><label for="secondary_color">Accent color</label><input class="form-control" id="secondary_color" type="color" name="theme_configuration[secondary_color]" value="{{ old('theme_configuration.secondary_color', $theme['secondary_color'] ?? '#2563eb') }}"></div>
        <div class="form-group col-md-3"><label for="font">Typography</label><select class="form-control" id="font" name="theme_configuration[font]">@foreach(config('portfolio_templates.fonts') as $fontKey => $font)<option value="{{ $fontKey }}" @selected(($theme['font'] ?? 'sans') === $fontKey)>{{ $font['label'] }}</option>@endforeach</select></div>
        <div class="form-group col-md-3"><label for="mode">Appearance</label><select class="form-control" id="mode" name="theme_configuration[mode]"><option value="light" @selected(($theme['mode'] ?? 'light') === 'light')>Light</option><option value="dark" @selected(($theme['mode'] ?? 'light') === 'dark')>Dark</option></select></div>
        <div class="form-group col-md-4"><label for="header_layout">Header layout</label><select class="form-control" id="header_layout" name="theme_configuration[header_layout]">@foreach(config('portfolio_templates.header_layouts') as $layout)<option value="{{ $layout }}" @selected(($theme['header_layout'] ?? 'left') === $layout)>{{ ucfirst($layout) }}</option>@endforeach</select></div>
        <div class="form-group col-md-8"><label for="cta_text">Resume button text</label><input class="form-control" id="cta_text" name="theme_configuration[cta_text]" maxlength="80" value="{{ old('theme_configuration.cta_text', $theme['cta_text'] ?? 'Download resume') }}"></div>
    </div>
    <div class="form-group">
        <span class="d-block font-weight-bold mb-2">Visible profile features</span>
        <div class="form-check form-check-inline"><input class="form-check-input" id="show_photo" type="checkbox" name="theme_configuration[show_photo]" value="1" @checked(old('theme_configuration.show_photo', $theme['show_photo'] ?? true))><label class="form-check-label" for="show_photo">Show profile photo</label></div>
        <div class="form-check form-check-inline"><input class="form-check-input" id="show_social" type="checkbox" name="theme_configuration[show_social]" value="1" @checked(old('theme_configuration.show_social', $theme['show_social'] ?? true))><label class="form-check-label" for="show_social">Show social links</label></div>
    </div>
    <div class="form-group"><span class="d-block font-weight-bold mb-2">Section order (top to bottom)</span>
        @foreach($sectionOrder as $index => $section)
            <select class="form-control mb-2" aria-label="Section order {{ $index + 1 }}" name="theme_configuration[section_order][]">
                @foreach(config('portfolio_templates.sections') as $option)<option value="{{ $option }}" @selected($section === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>@endforeach
            </select>
        @endforeach
    </div>
    <div class="form-group"><span class="d-block font-weight-bold mb-2">Hide sections</span>
        @foreach(config('portfolio_templates.sections') as $section)
            <div class="form-check form-check-inline"><input class="form-check-input" id="hidden_{{ $section }}" type="checkbox" name="theme_configuration[hidden_sections][]" value="{{ $section }}" @checked(in_array($section, old('theme_configuration.hidden_sections', $theme['hidden_sections'] ?? [])))><label class="form-check-label" for="hidden_{{ $section }}">{{ ucfirst(str_replace('_', ' ', $section)) }}</label></div>
        @endforeach
    </div>

    <hr><h2 class="h5">SEO metadata</h2>
    <div class="form-group"><label for="seo_title">Page title</label><input class="form-control" id="seo_title" name="seo_title" maxlength="255" value="{{ old('seo_title', $portfolio->seo_title) }}"></div>
    <div class="form-group"><label for="seo_description">Meta description</label><textarea class="form-control" id="seo_description" name="seo_description" maxlength="320" rows="2">{{ old('seo_description', $portfolio->seo_description) }}</textarea></div>
    <div class="form-group"><label for="og_image_upload">Open Graph image (JPG, PNG, or WebP; up to 5 MB)</label><input class="form-control-file" id="og_image_upload" type="file" name="og_image_upload" accept="image/jpeg,image/png,image/webp">@if($portfolio->og_image)<small class="form-text text-muted">Current image: {{ basename($portfolio->og_image) }}. Leave empty to keep it.</small>@endif</div>

    <hr><h2 class="h5">Resume PDF</h2>
    @if($portfolio->activeDocument)
        <p>Active PDF: <strong>{{ $portfolio->activeDocument->original_filename }}</strong> ({{ ucfirst($portfolio->activeDocument->document_type) }})</p>
        <a class="btn btn-sm btn-outline-secondary mb-3" href="{{ route('admin.portfolios.document.download', [$portfolio, $portfolio->activeDocument]) }}">Download current PDF</a>
        <a class="btn btn-sm btn-outline-secondary mb-3" href="{{ route('admin.portfolios.document.preview', [$portfolio, $portfolio->activeDocument]) }}" target="_blank" rel="noopener">Preview current PDF</a>
    @else
        <p class="text-muted">No PDF is active yet. Generate one from this portfolio's content or upload a PDF.</p>
    @endif
    <div class="form-group"><label for="resume">Upload a PDF resume (up to 10 MB)</label><input class="form-control-file" id="resume" type="file" name="resume" accept="application/pdf"></div>
    <button class="btn btn-primary">{{ $editing ? 'Save portfolio' : 'Create draft' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.portfolios.index') }}">Cancel</a>
</form>
@if($editing)
    <form class="mt-3" method="post" action="{{ route('admin.portfolios.resume.generate', $portfolio) }}">@csrf<button class="btn btn-outline-primary">Generate / regenerate PDF</button></form>
    @if($portfolio->activeDocument)<form class="mt-2" method="post" action="{{ route('admin.portfolios.resume.remove', $portfolio) }}" onsubmit="return confirm('Remove this PDF? A published portfolio will become a private draft.')">@csrf @method('DELETE')<button class="btn btn-outline-danger">Remove active PDF</button></form>@endif
    <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.portfolios.preview', $portfolio) }}" target="_blank" rel="noopener">Preview public design</a>
@endif
</div></div>
@endsection
