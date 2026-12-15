import type { Page, Route } from "@playwright/test";
import { expect, test } from "./fixtures";

// Spec 05: skeleton enquanto as miniaturas carregam e cadeia de fallback
// hqdefault.jpg → mqdefault.jpg → images/thumbnail-fallback.svg.
//
// O fixture já responde a qualquer imagem externa com um SVG 480×360; as rotas
// registradas aqui têm prioridade sobre ele (o Playwright testa a última primeiro).

const HQ = "https://i.ytimg.com/vi/*/hqdefault.jpg";
const MQ = "https://i.ytimg.com/vi/*/mqdefault.jpg";
const LOCAL_FALLBACK = "**/images/thumbnail-fallback.svg";

/** O placeholder cinza que o YouTube devolve (com 404) para vídeos removidos: 120×90. */
const youtubePlaceholder = (route: Route) =>
    route.fulfill({
        status: 404,
        contentType: "image/svg+xml",
        body: '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="90"><rect width="120" height="90" fill="#ccc"/></svg>',
    });

// As 4 primeiras miniaturas da home carregam já (eager): servem de amostra.
const firstCard = (page: Page) => page.locator("article.video").first();
const firstThumbnail = (page: Page) => firstCard(page).locator("[data-thumbnail]");
const firstImage = (page: Page) => firstThumbnail(page).locator("img");

test.describe("carregamento (R3–R6)", () => {
    test("a miniatura aparece e o skeleton some depois do load", async ({ page }) => {
        await page.goto("/");

        await expect(page.locator("html")).toHaveClass(/\bjs\b/);
        await expect(firstImage(page)).toHaveClass(/is-loaded/);
        await expect(firstThumbnail(page)).toHaveClass(/is-loaded/);
        await expect(firstImage(page)).toHaveCSS("opacity", "1");
        await expect(firstThumbnail(page)).toHaveCSS("animation-name", "none");
        await expect(firstImage(page)).toHaveAttribute("src", /\/hqdefault\.jpg$/);
        await expect(firstThumbnail(page)).not.toHaveAttribute("data-fallback");
    });

    test("enquanto a imagem não chega, mostra o skeleton e a imagem fica invisível", async ({ page }) => {
        let release!: () => void;
        const released = new Promise<void>((resolve) => (release = resolve));

        await page.route(HQ, async (route) => {
            await released;
            await route.fallback();
        });
        await page.goto("/", { waitUntil: "domcontentloaded" });

        await expect(firstThumbnail(page)).not.toHaveClass(/is-loaded/);
        await expect(firstThumbnail(page)).toHaveCSS("animation-name", "media-shimmer");
        await expect(firstImage(page)).toHaveCSS("opacity", "0");

        release();

        await expect(firstThumbnail(page)).toHaveClass(/is-loaded/);
        await expect(firstImage(page)).toHaveCSS("opacity", "1");
    });

    test("com movimento reduzido, não há shimmer nem transição", async ({ page }) => {
        await page.emulateMedia({ reducedMotion: "reduce" });
        await page.route(HQ, () => {
            // Nunca responde: a miniatura fica no estado de carregamento.
        });
        await page.goto("/", { waitUntil: "domcontentloaded" });

        await expect(firstThumbnail(page)).not.toHaveClass(/is-loaded/);
        await expect(firstThumbnail(page)).toHaveCSS("animation-name", "none");
        await expect(firstImage(page)).toHaveCSS("transition-duration", "0s");
    });
});

test.describe("fallback (R7–R10)", () => {
    test("se o hqdefault falha, usa o mqdefault", async ({ page }) => {
        await page.route(HQ, (route) => route.abort());
        await page.goto("/");

        await expect(firstImage(page)).toHaveAttribute("src", /\/mqdefault\.jpg$/);
        await expect(firstImage(page)).toHaveClass(/is-loaded/);
        await expect(firstThumbnail(page)).not.toHaveAttribute("data-fallback");
    });

    test("com o i.ytimg.com fora do ar, todas usam a imagem local com o título por cima", async ({ page, consoleErrors }) => {
        await page.route("https://i.ytimg.com/**", (route) => route.abort());
        await page.goto("/");

        const images = page.locator("article.video img[data-fallbacks]");

        for (const image of await images.all()) {
            await image.scrollIntoViewIfNeeded();
            await expect(image).toHaveAttribute("src", /\/images\/thumbnail-fallback\.svg$/);
            await expect(image).toHaveClass(/is-loaded/);
        }

        await firstCard(page).scrollIntoViewIfNeeded();
        await expect(firstThumbnail(page)).toHaveAttribute("data-fallback", "");
        await expect(firstThumbnail(page).locator(".thumbnail-fallback-title")).toBeVisible();
        await expect(firstThumbnail(page).locator(".thumbnail-fallback-title")).toHaveText(
            (await firstCard(page).getByRole("heading").textContent())!.replace(/\(abre em nova aba\)/, "").trim(),
        );
        // O alt original é mantido (vazio: o título já nomeia o link do cartão).
        await expect(firstImage(page)).toHaveAttribute("alt", "");

        // Nenhum ícone de imagem quebrada.
        const broken = await images.evaluateAll((list) =>
            (list as HTMLImageElement[]).filter((img) => img.complete && img.naturalWidth === 0).length,
        );
        expect(broken).toBe(0);
        expect(consoleErrors.filter((error) => !/ERR_FAILED|Failed to load resource/.test(error))).toEqual([]);
    });

    test("o placeholder 120×90 do YouTube (404 que dispara load) também cai no fallback", async ({ page }) => {
        await page.route(HQ, youtubePlaceholder);
        await page.route(MQ, youtubePlaceholder);
        await page.goto("/");

        await expect(firstImage(page)).toHaveAttribute("src", /\/images\/thumbnail-fallback\.svg$/);
        await expect(firstThumbnail(page)).toHaveAttribute("data-fallback", "");
        await expect(firstImage(page)).toHaveClass(/is-loaded/);
    });

    test("se só o hqdefault é placeholder, o mqdefault resolve", async ({ page }) => {
        await page.route(HQ, youtubePlaceholder);
        await page.goto("/");

        await expect(firstImage(page)).toHaveAttribute("src", /\/mqdefault\.jpg$/);
        await expect(firstThumbnail(page)).not.toHaveAttribute("data-fallback");
    });

    test("se até a imagem local falha, o cartão mostra o título mesmo assim", async ({ page }) => {
        await page.route("https://i.ytimg.com/**", (route) => route.abort());
        await page.route(LOCAL_FALLBACK, (route) => route.abort());
        await page.goto("/");

        await expect(firstThumbnail(page)).toHaveAttribute("data-fallback", "");
        await expect(firstThumbnail(page)).toHaveClass(/is-loaded/);
        await expect(firstThumbnail(page).locator(".thumbnail-fallback-title")).toBeVisible();
    });

    test("nas recomendações, a duração continua visível sobre o fallback", async ({ page }) => {
        await page.route("https://i.ytimg.com/**", (route) => route.abort());
        await page.goto("/video");

        const first = page.locator(".video-recomendado").first();
        await expect(first.locator("[data-thumbnail]")).toHaveAttribute("data-fallback", "");
        await expect(first.locator(".duration")).toBeVisible();
        await expect(first.locator(".duration")).toHaveCSS("z-index", "1");
    });
});

test.describe("sem JavaScript (R5)", () => {
    test.use({ javaScriptEnabled: false });

    test("as miniaturas aparecem sem skeleton", async ({ page }) => {
        await page.goto("/");

        await expect(page.locator("html")).not.toHaveClass(/\bjs\b/);
        await expect(firstImage(page)).toHaveCSS("opacity", "1");
        await expect(firstThumbnail(page)).toHaveCSS("animation-name", "none");
    });
});

test.describe("player (R13, R14)", () => {
    test("a fachada usa a mesma miniatura com fallback", async ({ page }) => {
        await page.route("https://i.ytimg.com/**", (route) => route.abort());
        await page.goto("/video");

        const thumbnail = page.locator("[data-player-facade] [data-thumbnail]");
        await expect(thumbnail).toHaveAttribute("data-fallback", "");
        await expect(page.getByRole("button", { name: /^Reproduzir vídeo:/ })).toBeVisible();
    });

    test("o iframe aparece depois do load e o link alternativo fica escondido", async ({ page }) => {
        await page.goto("/video");
        await page.getByRole("button", { name: /^Reproduzir vídeo:/ }).click();

        await expect(page.locator(".player")).toHaveClass(/is-loaded/);
        await expect(page.locator(".player iframe")).toHaveCSS("opacity", "1");
        await expect(page.locator(".player-fallback")).toBeHidden();
    });

    test("se o player não carrega em 10 s, mostra o link para o YouTube", async ({ page }) => {
        await page.clock.install();
        await page.route("https://www.youtube-nocookie.com/**", () => {
            // Nunca responde: simula o YouTube pendurado.
        });
        await page.goto("/video");
        await page.getByRole("button", { name: /^Reproduzir vídeo:/ }).click();

        const fallback = page.getByRole("link", { name: /^Assistir no YouTube/ });

        await page.clock.runFor(9_000);
        await expect(fallback).toBeHidden();

        await page.clock.runFor(1_500);
        await expect(fallback).toBeVisible();
        await expect(fallback).toHaveAttribute("href", /^https:\/\/www\.youtube\.com\/watch\?v=[\w-]{11}$/);
        await expect(page.locator(".player")).toHaveClass(/has-fallback/);
        await expect(page.locator(".player iframe")).toBeHidden();
    });
});
