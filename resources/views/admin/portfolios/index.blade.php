@extends('admin.layouts.admin_app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">Portfolios</h1><p class="text-muted mb-0">Manage independent public sites from one private dashboard.</p></div>
    <a class="btn btn-primary mt-2" href="{{ route('admin.portfolios.create') }}">Create portfolio</a>
</div>
@if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card mb-4"><div class="card-body">
    <h2 class="h5">Primary website</h2>
    <p class="mb-2">The existing homepage and resume URL remain unchanged and continue to use the original content editor.</p>
    <a href="{{ url('/') }}" target="_blank" rel="noopener">Open primary website</a>
    <span class="mx-2">·</span><a href="{{ url('/admin/portfolio') }}">Edit primary profile and resume</a>
</div></div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Portfolio</th><th>Public URL</th><th>Template</th><th>Status</th><th>Visits</th><th>PDF downloads</th><th>Updated</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($portfolios as $portfolio)
                <tr>
                    <td><strong>{{ $portfolio->name }}</strong><br><span class="text-muted">{{ $portfolio->profile?->professional_title }}</span></td>
                    <td><a href="{{ $portfolio->url() }}" target="_blank" rel="noopener">{{ $portfolio->url() }}</a></td>
                    <td>{{ $portfolio->template?->name ?? 'Default' }}</td>
                    <td><span class="badge badge-{{ $portfolio->status === 'published' ? 'success' : ($portfolio->status === 'archived' ? 'secondary' : 'warning') }}">{{ ucfirst($portfolio->status) }}</span></td>
                    <td>{{ number_format($portfolio->total_visits) }}</td>
                    <td>{{ number_format($portfolio->pdf_downloads) }}</td>
                    <td>{{ $portfolio->updated_at?->format('M j, Y') }}</td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.portfolios.edit', $portfolio) }}">Edit</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.portfolios.preview', $portfolio) }}" target="_blank" rel="noopener">Preview</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.portfolios.duplicate.form', $portfolio) }}">Duplicate</a>
                        @if($portfolio->status === 'published')
                            <form class="d-inline" method="post" action="{{ route('admin.portfolios.unpublish', $portfolio) }}">@csrf<button class="btn btn-sm btn-outline-warning">Unpublish</button></form>
                        @else
                            <form class="d-inline" method="post" action="{{ route('admin.portfolios.publish', $portfolio) }}">@csrf<button class="btn btn-sm btn-outline-success">Publish</button></form>
                        @endif
                        @if($portfolio->status !== 'archived')
                            <form class="d-inline" method="post" action="{{ route('admin.portfolios.archive', $portfolio) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Archive</button></form>
                        @endif
                        <form class="d-inline" method="post" action="{{ route('admin.portfolios.destroy', $portfolio) }}" onsubmit="return confirm('Delete this portfolio and its private documents?')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No additional portfolios yet. Create one to start a separate professional site.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div></div>
@endsection
