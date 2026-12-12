@props(['icon' => true])

{{-- Avisa que o link abre em nova aba: texto para leitores de tela e, se icon, ícone discreto para quem enxerga. --}}
<span class="sr-only">(abre em nova aba)</span>@if ($icon)<svg class="new-tab-icon" viewBox="0 0 16 16" aria-hidden="true"
    focusable="false"><path d="M9 3h4v4M13 3 7 9M11 9.5V13H3V5h3.5"></path></svg>@endif
