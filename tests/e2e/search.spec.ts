import type { Page } from "@playwright/test";
import { expect, test } from "./fixtures";

// Spec 04: busca e filtros da página inicial.
const cards = (page: Page) => page.locator("article.video");
const visibleCards = (page: Page) => page.locator("article.video:not([hidden])");
const searchInput = (page: Page) => page.getByRole("searchbox", { name: "Pesquisar vídeos" });
const status = (page: Page) => page.locator("[data-search-status]");
const chip = (page: Page, name: string) => page.getByRole("group", { name: "Filtrar por categoria" }).getByRole("link", { name, exact: true });

function currentSearch(page: Page) {
    return new URL(page.url()).search;
}

test.describe("com JavaScript (R6–R9)", () => {
    test.beforeEach(async ({ page }) => {
        await page.goto("/");
        await expect(cards(page)).toHaveCount(12);
    });

    test("digitar filtra os cartões sem recarregar e atualiza a URL e o título", async ({ page }) => {
        // Marca a página: se ela recarregar, a marca some.
        await page.evaluate(() => ((window as any).__sameDocument = true));

        await searchInput(page).fill("galego");

        await expect(visibleCards(page)).toHaveCount(3);
        await expect(status(page)).toHaveText("3 vídeos encontrados");
        await expect(status(page)).not.toHaveClass(/sr-only/);
        await expect(page).toHaveURL(/\/\?q=galego$/);
        await expect(page).toHaveTitle("galego – YouTube");
        expect(await page.evaluate(() => (window as any).__sameDocument)).toBe(true);
    });

    test("ignora acentos e maiúsculas e exige todos os termos", async ({ page }) => {
        await searchInput(page).fill("PROGRAMACAO");
        await expect(visibleCards(page)).toHaveCount(2);

        await searchInput(page).fill("demissão");
        await expect(visibleCards(page)).toHaveCount(1);
        await expect(status(page)).toHaveText("1 vídeo encontrado");

        await searchInput(page).fill("galego inexistente");
        await expect(visibleCards(page)).toHaveCount(0);
    });

    test("enviar o formulário não recarrega a página", async ({ page }) => {
        await page.evaluate(() => ((window as any).__sameDocument = true));

        await searchInput(page).fill("dexter");
        await searchInput(page).press("Enter");

        await expect(status(page)).toHaveText(/vídeos? encontrados?/);
        await expect(page).toHaveURL(/\?q=dexter$/);
        expect(await page.evaluate(() => (window as any).__sameDocument)).toBe(true);
    });

    test("a URL é atualizada sem criar entradas no histórico", async ({ page }) => {
        const historyLength = await page.evaluate(() => history.length);

        await searchInput(page).pressSequentially("dexter", { delay: 30 });
        await expect(page).toHaveURL(/\?q=dexter$/);

        expect(await page.evaluate(() => history.length)).toBe(historyLength);
    });

    test("os chips filtram por categoria, com um único chip ativo (R10, R11)", async ({ page }) => {
        await chip(page, "Séries").click();

        await expect(visibleCards(page)).toHaveCount(6);
        await expect(chip(page, "Séries")).toHaveAttribute("aria-current", "true");
        await expect(page.locator('.filter-chips [aria-current="true"]')).toHaveCount(1);
        expect(currentSearch(page)).toBe("?categoria=series");

        await chip(page, "Tudo").click();
        await expect(visibleCards(page)).toHaveCount(12);
        await expect(chip(page, "Tudo")).toHaveAttribute("aria-current", "true");
        await expect(status(page)).toHaveText("");
        expect(currentSearch(page)).toBe("");
    });

    test("busca e categoria se combinam", async ({ page }) => {
        await chip(page, "NBA").click();
        await searchInput(page).fill("top");

        await expect(visibleCards(page)).toHaveCount(2);
        expect(currentSearch(page)).toBe("?q=top&categoria=nba");

        for (const card of await visibleCards(page).all()) {
            await expect(card).toHaveAttribute("data-category", "nba");
        }
    });

    test("sem resultados, mostra a mensagem, o link do YouTube e Limpar filtros (R14)", async ({ page }) => {
        await searchInput(page).fill("xyzxyz");

        const empty = page.locator("[data-search-empty]");
        await expect(empty).toBeVisible();
        await expect(empty).toContainText("Nenhum vídeo encontrado para “xyzxyz”.");
        await expect(status(page)).toHaveText("0 vídeos encontrados");

        const youtube = empty.getByRole("link", { name: /Pesquisar “xyzxyz” no YouTube/ });
        await expect(youtube).toHaveAttribute("href", "https://www.youtube.com/results?search_query=xyzxyz");
        await expect(youtube).toHaveAttribute("target", "_blank");

        await empty.getByRole("link", { name: "Limpar filtros" }).click();

        await expect(empty).toBeHidden();
        await expect(visibleCards(page)).toHaveCount(12);
        await expect(searchInput(page)).toHaveValue("");
        await expect(searchInput(page)).toBeFocused();
        expect(currentSearch(page)).toBe("");
    });

    test("recarregar mantém o resultado", async ({ page }) => {
        await chip(page, "Séries").click();
        await searchInput(page).fill("dexter");
        await expect(page).toHaveURL(/\?q=dexter&categoria=series$/);
        const count = await visibleCards(page).count();

        await page.reload();

        await expect(searchInput(page)).toHaveValue("dexter");
        await expect(chip(page, "Séries")).toHaveAttribute("aria-current", "true");
        await expect(visibleCards(page)).toHaveCount(count);
    });

    test("voltar depois de abrir uma busca pela URL restaura a página anterior", async ({ page }) => {
        await page.goto("/?q=galego");
        await expect(visibleCards(page)).toHaveCount(3);

        await page.goBack();

        await expect(page).toHaveURL("/");
        await expect(visibleCards(page)).toHaveCount(12);
    });

    test("o termo é tratado como texto, nunca como HTML (R15)", async ({ page, consoleErrors }) => {
        const dialogs: string[] = [];
        page.on("dialog", (dialog) => {
            dialogs.push(dialog.message());
            dialog.dismiss();
        });

        const payload = '<img src=x onerror="alert(1)">';
        await searchInput(page).fill(payload);

        await expect(page.locator("[data-search-empty-message]")).toHaveText(`Nenhum vídeo encontrado para “${payload}”.`);
        await expect(page.locator("[data-search-empty] img")).toHaveCount(0);
        expect(dialogs).toEqual([]);
        expect(consoleErrors).toEqual([]);
    });

    test("o contador é anunciado por uma região de status (R13)", async ({ page }) => {
        await expect(status(page)).toHaveAttribute("role", "status");
        await searchInput(page).fill("galego");
        await expect(page.getByRole("status").filter({ hasText: "3 vídeos encontrados" })).toHaveCount(1);
    });
});

test.describe("a partir da página de vídeo (R5)", () => {
    test("buscar leva à home já filtrada", async ({ page }) => {
        await page.goto("/video");

        await searchInput(page).fill("galego");
        await searchInput(page).press("Enter");

        await expect(page).toHaveURL("/?q=galego");
        await expect(visibleCards(page)).toHaveCount(3);
        await expect(searchInput(page)).toHaveValue("galego");
    });
});

test.describe("sem JavaScript", () => {
    test.use({ javaScriptEnabled: false });

    test("o formulário e os chips funcionam por navegação normal", async ({ page }) => {
        await page.goto("/");

        await searchInput(page).fill("galego");
        await searchInput(page).press("Enter");

        await expect(page).toHaveURL("/?q=galego");
        await expect(visibleCards(page)).toHaveCount(3);
        await expect(page.locator("[data-search-status]")).toHaveText("3 vídeos encontrados");

        // O chip mantém a busca atual.
        await chip(page, "Programação").click();
        await expect(page).toHaveURL("/?q=galego&categoria=programacao");
        await expect(chip(page, "Programação")).toHaveAttribute("aria-current", "true");

        // A busca mantém a categoria (campo oculto).
        await searchInput(page).fill("");
        await searchInput(page).press("Enter");
        await expect(page).toHaveURL("/?q=&categoria=programacao");
        await expect(chip(page, "Programação")).toHaveAttribute("aria-current", "true");
    });
});
