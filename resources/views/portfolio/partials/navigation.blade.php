@if($visibleSections->isNotEmpty())
<nav class="section-nav" aria-label="Portfolio sections">
    @foreach($visibleSections as $section)
        <a href="#{{ $section }}">{{ ucfirst(str_replace('_', ' ', $section)) }}</a>
    @endforeach
</nav>
@endif
