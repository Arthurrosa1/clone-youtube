// Busca e filtros da página inicial, sem recarregar a página.
// Sem JS, o formulário e os chips funcionam por navegação normal (o servidor filtra).
(() => {
    const form = document.querySelector("[data-video-search]");
    const grid = document.querySelector(".video-grid");

    if (!form || !grid) {
        return;
    }

    const input = form.querySelector('input[name="q"]');
    const cards = [...grid.querySelectorAll("[data-search]")];
    const chips = [...document.querySelectorAll(".filter-chips .chip")];
    const status = document.querySelector("[data-search-status]");
    const empty = document.querySelector("[data-search-empty]");
    const emptyMessage = document.querySelector("[data-search-empty-message]");
    const youtubeLink = document.querySelector("[data-youtube-search]");
    const clearLink = document.querySelector("[data-search-clear]");
    const maxLength = 100;
    const defaultTitle = "Copia do YouTube";

    let category = new URLSearchParams(location.search).get("categoria") || "";
    let debounce;

    // O servidor já ignora categorias inválidas; aqui só aceitamos as que têm chip.
    if (!chips.some((chip) => chip.dataset.category === category)) {
        category = "";
    }

    // Mesma regra do servidor: sem acentos, minúsculas e espaços compactados.
    const normalize = (text) =>
        text.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLowerCase().replace(/\s+/g, " ").trim();

    function render() {
        const query = input.value.slice(0, maxLength).trim();
        const terms = normalize(query).split(" ").filter(Boolean);
        let count = 0;

        for (const card of cards) {
            const matches =
                (!category || card.dataset.category === category) &&
                terms.every((term) => card.dataset.search.includes(term));

            card.hidden = !matches;
            count += matches ? 1 : 0;
        }

        for (const chip of chips) {
            if (chip.dataset.category === category) {
                chip.setAttribute("aria-current", "true");
            } else {
                chip.removeAttribute("aria-current");
            }
        }

        const filtered = query !== "" || category !== "";
        status.textContent = filtered ? `${count} ${count === 1 ? "vídeo encontrado" : "vídeos encontrados"}` : "";
        status.classList.toggle("visually-hidden", !filtered);

        empty.hidden = count > 0;
        emptyMessage.textContent = query ? `Nenhum vídeo encontrado para “${query}”.` : "Nenhum vídeo encontrado.";
        youtubeLink.hidden = query === "";
        youtubeLink.href = `https://www.youtube.com/results?search_query=${encodeURIComponent(query)}`;
        youtubeLink.querySelector("[data-search-term]").textContent = query;

        document.title = query ? `${query} – YouTube` : defaultTitle;

        const params = new URLSearchParams();
        if (query) params.set("q", query);
        if (category) params.set("categoria", category);
        const search = params.toString();
        history.replaceState(null, "", search ? `?${search}` : location.pathname);
    }

    input.addEventListener("input", () => {
        clearTimeout(debounce);
        debounce = setTimeout(render, 150);
    });

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(debounce);
        render();
    });

    for (const chip of chips) {
        chip.addEventListener("click", (event) => {
            event.preventDefault();
            category = chip.dataset.category;
            render();
        });
    }

    clearLink?.addEventListener("click", (event) => {
        event.preventDefault();
        input.value = "";
        category = "";
        render();
        input.focus();
    });

    // A categoria ativa ia para o formulário num campo oculto (para quem está sem JS);
    // com JS, quem controla a categoria é o estado acima.
    form.querySelector('input[name="categoria"]')?.remove();
})();
