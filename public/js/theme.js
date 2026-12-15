const themeStorageKey = "clone-youtube-theme";

// O localStorage pode lançar exceção (cookies bloqueados, alguns modos privados):
// nesse caso o tema funciona normalmente, só não fica salvo.
function readSavedTheme() {
    try {
        return localStorage.getItem(themeStorageKey);
    } catch {
        return null;
    }
}

function saveTheme(theme) {
    try {
        localStorage.setItem(themeStorageKey, theme);
    } catch {
        // Sem armazenamento: a troca vale só para esta página.
    }
}

const savedTheme = readSavedTheme();
const prefersDarkTheme = window.matchMedia("(prefers-color-scheme: dark)").matches;

document.documentElement.dataset.theme = savedTheme || (prefersDarkTheme ? "dark" : "light");

function randomizeProfileAvatar() {
    const avatar = document.querySelector("[data-random-avatar]");

    if (!avatar) {
        return;
    }

    const pick = (options) => options[Math.floor(Math.random() * options.length)];
    const skin = pick(["#f2c6a0", "#d99a72", "#ae6c4d", "#f0d0b0"]);
    const hair = pick(["#30251f", "#5b3828", "#171717", "#a65f32", "#694b32"]);
    const shirt = pick(["#4169a1", "#387b68", "#7952a0", "#bb614f", "#34465e"]);
    const background = pick(["#dbeafe", "#fce7d2", "#d9f0e3", "#e8defa", "#f3e5ea"]);
    const hairstyle = pick([
        "M32 49c-2-20 10-34 28-34 19 0 30 13 28 34-8-10-17-15-28-15-10 0-20 5-28 15z",
        "M32 54c-5-19 4-37 18-39 7-11 23-8 28 1 15 3 18 21 10 38-4-13-13-20-27-20-13 0-23 7-29 20z",
        "M33 51c-4-22 7-36 27-36 21 0 31 15 27 37-4-8-7-14-12-18-9 8-23 12-42 17z"
    ]);
    const portrait = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="${background}"/><path d="M15 120c2-24 16-36 36-40l9 9 9-9c20 4 34 16 36 40" fill="${shirt}"/><path d="M50 72h20v19H50z" fill="${skin}"/><ellipse cx="33" cy="55" rx="6" ry="9" fill="${skin}"/><ellipse cx="87" cy="55" rx="6" ry="9" fill="${skin}"/><ellipse cx="60" cy="51" rx="27" ry="34" fill="${skin}"/><path d="${hairstyle}" fill="${hair}"/><path d="M45 48h9m12 0h9" stroke="${hair}" stroke-width="3" stroke-linecap="round"/><circle cx="49" cy="54" r="2.2" fill="#252525"/><circle cx="71" cy="54" r="2.2" fill="#252525"/><path d="M60 55l-3 11 5 1m-10 7c5 4 11 4 16 0" fill="none" stroke="#754b3a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`;

    avatar.src = `data:image/svg+xml,${encodeURIComponent(portrait)}`;
}

const themeColors = { light: "#ffffff", dark: "#0f0f0f" };
const themeTransitionMs = 450;
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");

function updateThemeButton(button, isDark) {
    const nextTheme = isDark ? "claro" : "escuro";
    button.setAttribute("aria-label", `Ativar tema ${nextTheme}`);
    button.setAttribute("title", `Ativar tema ${nextTheme}`);
    button.setAttribute("aria-pressed", String(isDark));
}

function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;

    const themeButton = document.querySelector(".theme-toggle");
    const themeColor = document.querySelector('meta[name="theme-color"]');

    if (themeButton) {
        updateThemeButton(themeButton, theme === "dark");
    }

    if (themeColor) {
        themeColor.setAttribute("content", themeColors[theme]);
    }
}

// Revelação circular partindo do botão (Chrome, Edge, Safari 18+).
function transitionWithReveal(theme, origin) {
    const rect = origin.getBoundingClientRect();
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    const transition = document.startViewTransition(() => applyTheme(theme));

    transition.ready.then(() => {
        document.documentElement.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
            {
                duration: themeTransitionMs + 100,
                easing: "cubic-bezier(0.4, 0, 0.2, 1)",
                pseudoElement: "::view-transition-new(root)",
            },
        );
    });
}

// Fallback: as cores mudam com transition CSS enquanto a classe estiver ativa.
let fadeTimeout;

function transitionWithFade(theme) {
    const root = document.documentElement;

    clearTimeout(fadeTimeout);
    root.classList.add("theme-transition");
    applyTheme(theme);

    fadeTimeout = setTimeout(() => root.classList.remove("theme-transition"), themeTransitionMs);
}

function changeTheme(theme, origin) {
    if (reducedMotion.matches) {
        applyTheme(theme);
    } else if (document.startViewTransition && origin) {
        transitionWithReveal(theme, origin);
    } else {
        transitionWithFade(theme);
    }
}

document.addEventListener("DOMContentLoaded", () => {
    randomizeProfileAvatar();
    applyTheme(document.documentElement.dataset.theme);

    const themeButton = document.querySelector(".theme-toggle");

    themeButton?.addEventListener("click", () => {
        const theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";

        saveTheme(theme);
        changeTheme(theme, themeButton);
    });

    // Sem escolha salva, acompanha o tema do sistema em tempo real.
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", (event) => {
        if (!readSavedTheme()) {
            changeTheme(event.matches ? "dark" : "light");
        }
    });
});
