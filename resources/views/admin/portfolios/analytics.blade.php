@extends('admin.layouts.admin_app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">Portfolio analytics</h1><p class="text-muted mb-0">Privacy-conscious counts; visitor IP addresses are never stored.</p></div>
    <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.portfolios.index') }}">Back to portfolios</a>
</div>
<form class="card card-body mb-4" method="get" action="{{ route('admin.portfolios.analytics') }}">
    <div class="form-row align-items-end">
        <div class="form-group col-md-3"><label for="range">Date range</label><select class="form-control" id="range" name="range"><option value="7" @selected($rangeName === '7')>Last 7 days</option><option value="30" @selected($rangeName === '30')>Last 30 days</option><option value="90" @selected($rangeName === '90')>Last 90 days</option><option value="custom" @selected($rangeName === 'custom')>Custom range</option></select></div>
        <div class="form-group col-md-3"><label for="start">From</label><input class="form-control" id="start" type="date" name="start" value="{{ request('start', $start->toDateString()) }}"></div>
        <div class="form-group col-md-3"><label for="end">To</label><input class="form-control" id="end" type="date" name="end" value="{{ request('end', $end->toDateString()) }}"></div>
        <div class="form-group col-md-3"><label for="portfolio_id">Portfolio</label><select class="form-control" id="portfolio_id" name="portfolio_id"><option value="">All portfolios</option>@foreach($portfolios as $portfolio)<option value="{{ $portfolio->id }}" @selected($selected?->id === $portfolio->id)>{{ $portfolio->name }}</option>@endforeach</select></div>
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div><button class="btn btn-primary">Apply filters</button></div>
</form>
@if($selected && $summary)
    <h2 class="h5">{{ $selected->name }} · {{ $start->format('M j, Y') }} – {{ $end->format('M j, Y') }}</h2>
    <div class="row mb-4">
        <div class="col-md-4 mb-3"><div class="card card-body"><span class="text-muted">Page views</span><strong class="h3 mb-0">{{ number_format($summary['page_views']) }}</strong></div></div>
        <div class="col-md-4 mb-3"><div class="card card-body"><span class="text-muted">Unique daily visitors</span><strong class="h3 mb-0">{{ number_format($summary['unique_visitors']) }}</strong></div></div>
        <div class="col-md-4 mb-3"><div class="card card-body"><span class="text-muted">Resume downloads</span><strong class="h3 mb-0">{{ number_format($summary['pdf_downloads']) }}</strong></div></div>
    </div>
    <div class="row">
        <div class="col-lg-7 mb-3"><div class="card"><div class="card-body"><h3 class="h5">Page views by date</h3><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Page views</th></tr></thead><tbody>@forelse($summary['by_date'] as $day)<tr><td>{{ $day->date }}</td><td>{{ number_format($day->total) }}</td></tr>@empty<tr><td colspan="2" class="text-muted">No visits in this range.</td></tr>@endforelse</tbody></table></div></div></div></div>
        <div class="col-lg-5 mb-3"><div class="card"><div class="card-body"><h3 class="h5">Referral sources</h3><ul class="list-unstyled mb-0">@forelse($summary['referrers'] as $source)<li class="d-flex justify-content-between border-bottom py-2"><span>{{ $source->source }}</span><strong>{{ number_format($source->total) }}</strong></li>@empty<li class="text-muted">No referral data yet.</li>@endforelse</ul></div></div></div>
    </div>
@else
    <div class="alert alert-info">No portfolios are available for analytics yet.</div>
@endif
<div class="card"><div class="card-body"><h2 class="h5">Portfolio comparison</h2><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Portfolio</th><th>Page views</th><th>PDF downloads</th><th>Status</th></tr></thead><tbody>@forelse($portfolios as $portfolio)<tr><td><a href="{{ route('admin.portfolios.analytics', ['portfolio_id' => $portfolio->id, 'range' => $rangeName, 'start' => $start->toDateString(), 'end' => $end->toDateString()]) }}">{{ $portfolio->name }}</a></td><td>{{ number_format($portfolio->visits) }}</td><td>{{ number_format($portfolio->downloads) }}</td><td>{{ ucfirst($portfolio->status) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted">No portfolio analytics available.</td></tr>@endforelse</tbody></table></div></div></div>
@endsection
