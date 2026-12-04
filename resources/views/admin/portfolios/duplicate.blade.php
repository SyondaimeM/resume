@extends('admin.layouts.admin_app')

@section('content')
<div class="card"><div class="card-body">
    <h1 class="h3">Duplicate portfolio</h1>
    <p>Copy <strong>{{ $portfolio->name }}</strong> and its profile, work history, education, skills, projects, certifications, theme, and SEO settings. Analytics and documents are not reused; an independent PDF is generated for the copy.</p>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="post" action="{{ route('admin.portfolios.duplicate', $portfolio) }}">
        @csrf
        <div class="form-group"><label for="name">New portfolio name</label><input class="form-control" id="name" name="name" required maxlength="120" value="{{ old('name', 'Copy of '.$portfolio->name) }}"></div>
        <div class="form-group"><label for="slug">New URL slug</label><input class="form-control" id="slug" name="slug" required maxlength="60" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $defaultSlug) }}"></div>
        <button class="btn btn-primary">Duplicate</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.portfolios.index') }}">Cancel</a>
    </form>
</div></div>
@endsection
