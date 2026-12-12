/*
 * Estados de carregamento e imagens alternativas das miniaturas e do player,
 * e a fachada do player (o iframe só é inserido no clique).
 *
 * Carregado no <head> sem defer: os listeners usam a fase de captura no
 * document, então pegam os eventos load/error de imagens que terminam
 * antes do DOMContentLoaded.
 */
(() => {
    // Só com JS as imagens começam invisíveis (ver media.css).
    document.documentElement.classList.add("js");

    // Placeholder cinza que o i.ytimg.com devolve (com status 404) para
    // vídeos removidos ou privados. Ele dispara "load", não "error".
    const youtubePlaceholderWidth = 120;
    const playerTimeoutMs = 10000;

    const isThumbnail = (target) => target instanceof HTMLImageElement && target.hasAttribute("data-fallbacks");

    function fallbacksOf(img) {
        try {
            return JSON.parse(img.dataset.fallbacks) || [];
        } catch {
            return [];
        }
    }

    function markLoaded(img) {
        img.classList.add("is-loaded");
        img.closest("[data-thumbnail]")?.classList.add("is-loaded");
    }

    // Troca para a próxima imagem da cadeia; a última é a local.
    function nextFallback(img) {
        const fallbacks = fallbacksOf(img);
        const index = Number(img.dataset.fallbackIndex ?? -1) + 1;

        if (index >= fallbacks.length) {
            // Até a imagem local falhou: mostra o cartão com o título mesmo assim.
            img.closest("[data-thumbnail]")?.setAttribute("data-fallback", "");
            markLoaded(img);
            return;
        }

        img.dataset.fallbackIndex = String(index);

        if (index === fallbacks.length - 1) {
            img.closest("[data-thumbnail]")?.setAttribute("data-fallback", "");
        }

        img.src = fallbacks[index];
    }

    function handleLoad(img) {
        if (img.naturalWidth === youtubePlaceholderWidth) {
            nextFallback(img);
        } else {
            markLoaded(img);
        }
    }

    document.addEventListener(
        "load",
        (event) => {
            const { target } = event;

            if (isThumbnail(target)) {
                handleLoad(target);
            } else if (target instanceof HTMLIFrameElement) {
                target.closest("[data-player]")?.classList.add("is-loaded");
            }
        },
        true,
    );

    document.addEventListener(
        "error",
        (event) => {
            if (isThumbnail(event.target)) {
                nextFallback(event.target);
            }
        },
        true,
    );

    function showPlayerFallback(player) {
        const fallback = player.querySelector(".player-fallback");

        if (!fallback) {
            return;
        }

        player.classList.add("has-fallback");
        player.querySelector("iframe")?.setAttribute("hidden", "");
        fallback.hidden = false;
    }

    function startPlayerTimeout(player) {
        setTimeout(() => {
            if (!player.classList.contains("is-loaded")) {
                showPlayerFallback(player);
            }
        }, playerTimeoutMs);
    }

    // Fachada do player: o iframe do YouTube só é criado no clique.
    function loadPlayer(player) {
        const iframe = document.createElement("iframe");

        iframe.src = player.dataset.embedSrc;
        iframe.title = player.dataset.embedTitle;
        iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
        iframe.referrerPolicy = "strict-origin-when-cross-origin";
        iframe.allowFullscreen = true;

        player.querySelector("[data-player-facade]")?.remove();
        player.prepend(iframe);
        // O botão sumiu: o foco vai para o player, para o teclado continuar ali.
        iframe.focus();
        startPlayerTimeout(player);
    }

    document.addEventListener("click", (event) => {
        const facade = event.target instanceof Element && event.target.closest("[data-player-facade]");
        const player = facade && facade.closest("[data-player]");

        if (player) {
            loadPlayer(player);
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        // Imagens já completas (cache) antes deste ponto.
        document.querySelectorAll("img[data-fallbacks]").forEach((img) => {
            if (!img.complete || img.classList.contains("is-loaded")) {
                return;
            }

            if (img.naturalWidth > 0) {
                handleLoad(img);
            } else if (img.currentSrc || img.src) {
                // complete com largura 0 = imagem quebrada.
                nextFallback(img);
            }
        });
    });
})();
