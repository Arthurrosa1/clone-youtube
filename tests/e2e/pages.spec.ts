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

        await expect(page.locator(".player iframe")).toHaveAttribute("src", /^https:\/\/www\.youtube\.com\/embed\//);
        await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
        await expect(page.locator(".video-recomendado")).toHaveCount(11);
        await expect(page.getByRole("heading", { name: "A seguir" })).toBeVisible();

        await page.waitForLoadState("load");
        expect(consoleErrors).toEqual([]);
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
                        // O avatar é sorteado a cada carregamento e o iframe é externo.
                        mask: [page.locator("[data-random-avatar]"), page.locator(".player iframe")],
                    });
                });
            }
        }
    }
});
