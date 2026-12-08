@props(['categories', 'active' => null, 'query' => ''])

@php
    $link = fn ($category) => route('home', array_filter([
        'q' => $query !== '' ? $query : null,
        'categoria' => $category?->value,
    ]));
@endphp

<div class="filter-chips" role="group" aria-label="Filtrar por categoria">
    <a href="{{ $link(null) }}" class="chip" data-category=""
        @if ($active === null) aria-current="true" @endif>Tudo</a>
    @foreach ($categories as $category)
        <a href="{{ $link($category) }}" class="chip" data-category="{{ $category->value }}"
            @if ($active === $category) aria-current="true" @endif>{{ $category->label() }}</a>
    @endforeach
</div>
