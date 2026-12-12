import { expect, test } from "./fixtures";

test.describe("interface (R13)", () => {
    test("a página inicial mostra a grade de vídeos sem erros", async ({ page, consoleErrors }) => {
        await page.goto("/");

        await expect(page).toHaveTitle("Copia do YouTube");
        await expect(page.locator("article.video")).toHaveCount(12);
        await expect(page.getByRole("navigation", { name: "Menu principal" })).toBeVisible();
        await expect(page.getByRole("search")).toBeVisible();

        await page.waitForLoadState("load");
        expect(consoleErrors).toEqual([]);
    });

    test("a página de vídeo mostra o player e as recomendações sem erros", async ({ page, consoleErrors }) => {
        await page.goto("/video");

        // Fachada: nenhum iframe até o clique (spec 06, D3).
        await expect(page.locator(".player iframe")).toHaveCount(0);
        await expect(page.getByRole("button", { name: /^Reproduzir vídeo:/ })).toBeVisible();
        await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
        await expect(page.locator(".video-recomendado")).toHaveCount(11);
        await expect(page.getByRole("heading", { name: "A seguir" })).toBeVisible();

        await page.waitForLoadState("load");
        expect(consoleErrors).toEqual([]);
    });

    test("o player do YouTube só é baixado depois do clique", async ({ page }) => {
        const embedRequests: string[] = [];
        page.on("request", (request) => {
            if (/youtube(-nocookie)?\.com\/embed\//.test(request.url())) {
                embedRequests.push(request.url());
            }
        });

        await page.goto("/video");
        await page.waitForLoadState("load");
        expect(embedRequests).toEqual([]);

        await page.getByRole("button", { name: /^Reproduzir vídeo:/ }).click();

        const iframe = page.locator(".player iframe");
        await expect(iframe).toHaveAttribute("src", /^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]{11}\?autoplay=1$/);
        await expect(iframe).toHaveAttribute("title", /.+/);
        await expect(page.locator(".player")).toHaveClass(/is-loaded/);
        await expect(page.locator("[data-player-facade]")).toHaveCount(0);
        expect(embedRequests).toHaveLength(1);
    });

    test("o player abre pelo teclado e recebe o foco", async ({ page }) => {
        await page.goto("/video");

        const facade = page.getByRole("button", { name: /^Reproduzir vídeo:/ });
        await facade.focus();
        await page.keyboard.press("Enter");

        await expect(page.locator(".player iframe")).toBeFocused();
    });

    test("o avatar recebe um retrato gerado", async ({ page }) => {
        await page.goto("/");

        const src = await page.locator("[data-random-avatar]").getAttribute("src");
        expect(decodeURIComponent(src ?? "")).toContain("<ellipse");
    });
});

test.describe("responsividade (R14)", () => {
    // As referências são geradas só no Chromium; o WebKit roda os testes funcionais.
    test.skip(({ browserName }) => browserName !== "chromium", "Screenshots de referência só no Chromium.");

    const viewports = [
        { name: "375", width: 375, height: 812 },
        { name: "900", width: 900, height: 900 },
        { name: "1440", width: 1440, height: 900 },
    ];

    for (const url of ["/", "/video"]) {
        for (const theme of ["light", "dark"] as const) {
            for (const viewport of viewports) {
                const pageName = url === "/" ? "home" : "video";

                test(`${pageName} ${theme} ${viewport.name}px`, async ({ page }) => {
                    await page.setViewportSize({ width: viewport.width, height: viewport.height });
                    await page.emulateMedia({ colorScheme: theme, reducedMotion: "reduce" });
                    await page.goto(url);
                    await page.waitForLoadState("load");
                    await page.evaluate(() => document.fonts.ready);

                    await expect(page).toHaveScreenshot(`${pageName}-${theme}-${viewport.name}.png`, {
                        fullPage: true,
                        // O avatar é sorteado a cada carregamento.
                        mask: [page.locator("[data-random-avatar]")],
                    });
                });
            }
        }
    }
});
