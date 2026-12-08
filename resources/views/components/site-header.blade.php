{{-- inlineMenu: a página tem menu lateral fixo (home); senão o botão abre a gaveta. --}}
@props(['searchValue' => '', 'category' => null, 'inlineMenu' => false])

<header class="header">
    <div class="header-left">
        <button class="icon-button menu-button" type="button" aria-label="{{ $inlineMenu ? 'Recolher menu' : 'Abrir menu' }}"
            aria-expanded="{{ $inlineMenu ? 'true' : 'false' }}" aria-controls="{{ $inlineMenu ? 'side-menu' : 'menu-drawer' }}" data-menu-toggle>
            <img src="{{ asset('images/menu.png') }}" alt="">
        </button>
        <a class="brand" href="{{ route('home') }}" aria-label="YouTube – início">
            <img src="{{ asset('images/youtube.png') }}" alt="YouTube" class="logo">
        </a>
    </div>

    <form class="barra-pesquisa" action="{{ route('home') }}" method="get" role="search" data-video-search>
        <input type="search" name="q" value="{{ $searchValue }}" maxlength="100" placeholder="Pesquisar"
            aria-label="Pesquisar vídeos" autocomplete="off">
        @if ($category)
            <input type="hidden" name="categoria" value="{{ $category->value }}">
        @endif
        <button class="search-button" type="submit" aria-label="Pesquisar">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.3"></circle>
                <path d="m15.5 15.5 4.2 4.2"></path>
            </svg>
        </button>
    </form>

    <div class="header-actions">
        <button class="icon-button header-action" type="button" aria-label="Criar">
            <img src="{{ asset('images/video.png') }}" alt="">
        </button>
        <button class="icon-button header-action" type="button" aria-label="Notificações">
            <img src="{{ asset('images/bell.png') }}" alt="">
        </button>
        <x-theme-toggle class="icon-button" />
        <x-profile-avatar />
    </div>
</header>
