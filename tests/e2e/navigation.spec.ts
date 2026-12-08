import { expect, test } from "./fixtures";

test.describe("links internos (R12)", () => {
    test("o logo da página de vídeo leva à página inicial", async ({ page }) => {
        await page.goto("/video");
        await page.locator("a.brand").click();

        await expect(page).toHaveURL("/");
        await expect(page.locator("article.video").first()).toBeVisible();
    });

    test("o logo da página inicial aponta para ela mesma", async ({ page }) => {
        await page.goto("/");
        await page.getByRole("link", { name: "Início do YouTube" }).click();

        await expect(page).toHaveURL("/");
    });

    for (const [legacy, target] of [
        ["/pi.html", "/"],
        ["/index.html", "/video"],
    ]) {
        test(`${legacy} redireciona permanentemente para ${target}`, async ({ page, request, baseURL }) => {
            const response = await request.get(legacy, { maxRedirects: 0 });

            expect(response.status()).toBe(301);
            expect(new URL(response.headers().location, baseURL).pathname).toBe(target);

            await page.goto(legacy);
            await expect(page).toHaveURL(target);
        });
    }

    test("os links de vídeo apontam para o YouTube e abrem em nova aba", async ({ page }) => {
        await page.goto("/");

        for (const link of await page.locator("article.video a").all()) {
            await expect(link).toHaveAttribute("href", /^https:\/\/www\.youtube\.com\/watch\?v=[\w-]{11}$/);
            await expect(link).toHaveAttribute("target", "_blank");
        }
    });
});
