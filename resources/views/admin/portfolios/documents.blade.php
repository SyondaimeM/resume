@extends('admin.layouts.admin_app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">Resume documents</h1><p class="text-muted mb-0">Each PDF is stored privately and belongs to one portfolio.</p></div>
    <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.portfolios.index') }}">Back to portfolios</a>
</div>
<div class="card"><div class="card-body table-responsive">
    <table class="table table-striped">
        <thead><tr><th>Portfolio</th><th>Status</th><th>Active PDF</th><th>Generated / uploaded</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($portfolios as $portfolio)
            <tr>
                <td>{{ $portfolio->name }}<br><span class="text-muted">{{ $portfolio->profile?->professional_title }}</span></td>
                <td>{{ ucfirst($portfolio->status) }}</td>
                <td>{{ $portfolio->activeDocument?->original_filename ?? 'No PDF' }}</td>
                <td>{{ $portfolio->activeDocument?->updated_at?->format('M j, Y') ?? '—' }}</td>
                <td>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.portfolios.edit', $portfolio) }}">Manage</a>
                    @if($portfolio->activeDocument)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.portfolios.document.download', [$portfolio, $portfolio->activeDocument]) }}">Download</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.portfolios.document.preview', [$portfolio, $portfolio->activeDocument]) }}" target="_blank" rel="noopener">Preview</a>
                    @endif
                    <form class="d-inline" method="post" action="{{ route('admin.portfolios.resume.generate', $portfolio) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Regenerate</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted">Create a portfolio before managing resume documents.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
@endsection
