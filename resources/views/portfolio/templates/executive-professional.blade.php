@extends('portfolio.layout')
@section('templateClass', 'template-executive-professional')
@section('content')
<div id="main-content">
    <header class="portfolio-header header-layout-{{ $theme['header_layout'] }}">
        @include('portfolio.partials.hero')
    </header>
    @include('portfolio.partials.navigation')
    @include('portfolio.partials.sections')
</div>
@endsection
