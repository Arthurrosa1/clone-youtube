// Botões interativos: avaliação, inscrição, compartilhar, download e menu.
// O estado fica só no navegador (localStorage); sem JS a página continua estática.

const stateStorageKey = "clone-youtube-state";
const toastDurationMs = 3000;

// ---------- Estado ----------

function emptyState() {
    return { videos: {}, subscriptions: [], menuCollapsed: false };
}

function loadState() {
    try {
        const parsed = JSON.parse(localStorage.getItem(stateStorageKey));

        if (!parsed || typeof parsed !== "object") {
            return emptyState();
        }

        return {
            videos: parsed.videos && typeof parsed.videos === "object" ? parsed.videos : {},
            subscriptions: Array.isArray(parsed.subscriptions) ? parsed.subscriptions : [],
            menuCollapsed: parsed.menuCollapsed === true,
        };
    } catch {
        // JSON corrompido ou localStorage bloqueado (ex.: Safari em modo privado).
        return emptyState();
    }
}

function saveState(update) {
    const state = loadState();
    update(state);

    try {
        localStorage.setItem(stateStorageKey, JSON.stringify(state));
    } catch {
        // Sem armazenamento: a interação funciona, só não persiste.
    }

    return state;
}

function updateVideoState(videoId, patch) {
    return saveState((state) => {
        const current = { ...state.videos[videoId], ...patch };

        Object.keys(current).forEach((key) => {
            if (current[key] === null || current[key] === false) {
                delete current[key];
            }
        });

        if (Object.keys(current).length) {
            state.videos[videoId] = current;
        } else {
            delete state.videos[videoId];
        }
    }).videos[videoId] || {};
}

// ---------- Aviso (toast) ----------

let toastTimeout;

function showToast(message) {
    const toast = document.querySelector("[data-toast]");

    if (!toast) {
        return;
    }

    clearTimeout(toastTimeout);
    toast.textContent = message;
    toast.classList.add("is-visible");

    toastTimeout = setTimeout(() => {
        toast.classList.remove("is-visible");
        toast.textContent = "";
    }, toastDurationMs);
}

// ---------- Gostei / não gostei ----------

const exactNumber = new Intl.NumberFormat("pt-BR");
const compactNumber = new Intl.NumberFormat("pt-BR", { notation: "compact" });

function renderRating(group, rating) {
    const like = group.querySelector('[data-rating="like"]');
    const dislike = group.querySelector('[data-rating="dislike"]');
    const baseLikes = Number(like.dataset.likes) || 0;
    const likes = baseLikes + (rating === "like" ? 1 : 0);
    const compact = compactNumber.format(likes);

    like.setAttribute("aria-pressed", String(rating === "like"));
    dislike.setAttribute("aria-pressed", String(rating === "dislike"));
    // O nome contém o texto visível (WCAG 2.5.3); o número exato fica na descrição (title).
    like.setAttribute("aria-label", `Gostei, ${compact} curtidas`);
    like.setAttribute("title", `Gostei, ${exactNumber.format(likes)} curtidas`);
    like.querySelector("[data-like-count]").textContent = compact;
}

function setupRating(actions, videoId) {
    const group = actions.querySelector(".rating-group");

    if (!group) {
        return;
    }

    let rating = loadState().videos[videoId]?.rating || null;
    renderRating(group, rating);

    group.addEventListener("click", (event) => {
        const button = event.target.closest("[data-rating]");

        if (!button) {
            return;
        }

        const choice = button.dataset.rating;
        rating = rating === choice ? null : choice;
        updateVideoState(videoId, { rating });
        renderRating(group, rating);
    });
}

// ---------- Download (simulado) ----------

function renderDownload(button, downloaded) {
    button.setAttribute("aria-pressed", String(downloaded));
    button.querySelector("[data-download-label]").textContent = downloaded ? "Baixado" : "Download";
}

function setupDownload(actions, videoId) {
    const button = actions.querySelector("[data-download]");

    if (!button) {
        return;
    }

    let downloaded = loadState().videos[videoId]?.downloaded === true;
    renderDownload(button, downloaded);

    button.addEventListener("click", () => {
        downloaded = !downloaded;
        updateVideoState(videoId, { downloaded });
        renderDownload(button, downloaded);
        showToast(
            downloaded
                ? "Download simulado — vídeo salvo na sua biblioteca desta demonstração"
                : "Vídeo removido da biblioteca desta demonstração",
        );
    });
}

// ---------- Compartilhar ----------

function openShareDialog() {
    const dialog = document.querySelector("[data-share-dialog]");

    if (!dialog) {
        return;
    }

    dialog.showModal();
    const input = dialog.querySelector("[data-share-input]");
    input.focus();
    input.select();
}

async function shareVideo(button) {
    const url = button.dataset.shareUrl;
    const title = button.dataset.shareTitle;

    if (navigator.share) {
        try {
            await navigator.share({ title, url });
            return;
        } catch (error) {
            if (error?.name === "AbortError") {
                return;
            }
            // Outros erros: tenta copiar o link.
        }
    }

    try {
        await navigator.clipboard.writeText(url);
        showToast("Link copiado");
    } catch {
        openShareDialog();
    }
}

function setupShare(actions) {
    actions.querySelector("[data-share]")?.addEventListener("click", (event) => {
        shareVideo(event.currentTarget);
    });
}

// ---------- Inscrição ----------

function renderSubscription(button, subscribed) {
    button.setAttribute("aria-pressed", String(subscribed));
    button.textContent = subscribed ? "Inscrito" : "Inscrever-se";
}

function setSubscription(channelId, subscribed) {
    saveState((state) => {
        const others = state.subscriptions.filter((id) => id !== channelId);
        state.subscriptions = subscribed ? [...others, channelId] : others;
    });
}

function setupSubscribe() {
    const button = document.querySelector("[data-subscribe]");

    if (!button) {
        return;
    }

    const channelId = button.dataset.channelId;
    const channelName = button.dataset.channelName;
    const dialog = document.querySelector("[data-unsubscribe-dialog]");

    renderSubscription(button, loadState().subscriptions.includes(channelId));

    dialog?.addEventListener("close", () => {
        if (dialog.returnValue === "confirm") {
            setSubscription(channelId, false);
            renderSubscription(button, false);
            showToast(`Inscrição em ${channelName} cancelada`);
        }

        button.focus();
    });

    button.addEventListener("click", () => {
        const subscribed = button.getAttribute("aria-pressed") === "true";

        if (!subscribed) {
            setSubscription(channelId, true);
            renderSubscription(button, true);
            showToast(`Inscrito em ${channelName}`);
        } else if (dialog?.showModal) {
            dialog.returnValue = "";
            dialog.showModal();
        } else {
            setSubscription(channelId, false);
            renderSubscription(button, false);
        }
    });
}

// ---------- Menu ----------

// Na home, telas largas recolhem o menu lateral; nas demais situações
// (telas menores e a página de vídeo) o botão abre uma gaveta sobreposta.
const wideScreen = window.matchMedia("(min-width: 1200px)");

function setupMenu() {
    const toggle = document.querySelector("[data-menu-toggle]");
    const drawer = document.querySelector("[data-menu-drawer]");
    const inlineMenu = document.querySelector("[data-menu-inline]");

    if (!toggle) {
        return;
    }

    const usesInlineMenu = () => Boolean(inlineMenu) && wideScreen.matches;

    function applyCollapsed(collapsed) {
        document.documentElement.toggleAttribute("data-menu-collapsed", collapsed);
    }

    function renderToggle() {
        if (usesInlineMenu()) {
            const collapsed = document.documentElement.hasAttribute("data-menu-collapsed");
            toggle.setAttribute("aria-controls", inlineMenu.id);
            toggle.setAttribute("aria-expanded", String(!collapsed));
            toggle.setAttribute("aria-label", collapsed ? "Expandir menu" : "Recolher menu");
        } else {
            const open = Boolean(drawer?.open);
            toggle.setAttribute("aria-controls", drawer?.id || "");
            toggle.setAttribute("aria-expanded", String(open));
            toggle.setAttribute("aria-label", open ? "Fechar menu" : "Abrir menu");
        }
    }

    applyCollapsed(loadState().menuCollapsed);
    renderToggle();

    toggle.addEventListener("click", () => {
        if (usesInlineMenu()) {
            const collapsed = !document.documentElement.hasAttribute("data-menu-collapsed");
            applyCollapsed(collapsed);
            saveState((state) => {
                state.menuCollapsed = collapsed;
            });
        } else if (drawer?.open) {
            drawer.close();
        } else {
            drawer?.showModal();
        }

        renderToggle();
    });

    wideScreen.addEventListener("change", () => {
        if (usesInlineMenu() && drawer?.open) {
            drawer.close();
        }

        renderToggle();
    });

    if (!drawer) {
        return;
    }

    drawer.querySelector("[data-menu-close]")?.addEventListener("click", () => drawer.close());

    // Clique no fundo escurecido (fora do painel) fecha a gaveta.
    drawer.addEventListener("click", (event) => {
        if (event.target === drawer) {
            drawer.close();
        }
    });

    drawer.addEventListener("close", () => {
        renderToggle();
        toggle.focus();
    });
}

// ---------- Inicialização ----------

document.addEventListener("DOMContentLoaded", () => {
    const actions = document.querySelector(".video-actions[data-video-id]");

    if (actions) {
        const videoId = actions.dataset.videoId;
        setupRating(actions, videoId);
        setupDownload(actions, videoId);
        setupShare(actions);
    }

    setupSubscribe();
    setupMenu();
});
