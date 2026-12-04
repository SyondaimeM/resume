@extends('admin.layouts.admin_app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">Templates</h1><p class="text-muted mb-0">Reusable layouts with per-portfolio color, type, and section controls.</p></div>
    <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.portfolios.index') }}">Back to portfolios</a>
</div>
<div class="row">
@foreach($templates as $template)
    <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body">
        <h2 class="h5">{{ $template->name }}</h2>
        <p>{{ $template->description }}</p>
        @if($template->preview_image)<img class="img-fluid mb-3" src="{{ Storage::disk('public')->url($template->preview_image) }}" alt="Preview of {{ $template->name }}">@endif
        <p class="small text-muted mb-0">Theme preset: {{ ucfirst($template->configuration['mode'] ?? 'light') }} · {{ ucfirst($template->configuration['font'] ?? 'sans') }} · {{ ucfirst($template->configuration['header_layout'] ?? 'left') }} header</p>
    </div></div></div>
@endforeach
</div>
<p class="text-muted">To add a template, register its slug and configuration in <code>config/portfolio_templates.php</code>, add its Blade layout under <code>resources/views/portfolio/templates/</code>, then sync templates with <code>php artisan portfolio:sync-templates</code>.</p>
@endsection
