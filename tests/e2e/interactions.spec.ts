import type { Page } from "@playwright/test";
import { expect, test } from "./fixtures";

// Spec 03: botões interativos. O estado fica no localStorage, na chave abaixo.
const STATE_KEY = "clone-youtube-state";

function savedState(page: Page) {
    return page.evaluate((key) => JSON.parse(localStorage.getItem(key) ?? "null"), STATE_KEY);
}

function videoId(page: Page) {
    return page.locator(".video-actions").getAttribute("data-video-id");
}

const toast = (page: Page) => page.locator("[data-toast]");

test.describe("gostei / não gostei (R2, R3)", () => {
    test.beforeEach(async ({ page }) => {
        await page.goto("/video");
    });

    test("gostei soma uma curtida e desfazer volta ao total original", async ({ page }) => {
        const like = page.locator('[data-rating="like"]');

        await expect(like).toHaveAttribute("aria-pressed", "false");
        await expect(like).toHaveAttribute("title", "Gostei, 2.000 curtidas");
        await expect(like).toHaveAccessibleName("Gostei, 2 mil curtidas");

        await like.click();
        await expect(like).toHaveAttribute("aria-pressed", "true");
        await expect(like).toHaveAttribute("title", "Gostei, 2.001 curtidas");
        await expect(like.locator("[data-like-count]")).toHaveText("2 mil");

        await like.click();
        await expect(like).toHaveAttribute("aria-pressed", "false");
        await expect(like).toHaveAttribute("title", "Gostei, 2.000 curtidas");
    });

    test("gostei e não gostei são mutuamente exclusivos", async ({ page }) => {
        const like = page.locator('[data-rating="like"]');
        const dislike = page.getByRole("button", { name: "Não gostei" });

        await like.click();
        await dislike.click();

        await expect(dislike).toHaveAttribute("aria-pressed", "true");
        await expect(like).toHaveAttribute("aria-pressed", "false");
        await expect(like).toHaveAttribute("title", "Gostei, 2.000 curtidas");

        await dislike.click();
        await expect(dislike).toHaveAttribute("aria-pressed", "false");
    });

    test("funciona pelo teclado com Enter e Espaço (R18)", async ({ page }) => {
        const like = page.locator('[data-rating="like"]');

        await like.focus();
        await page.keyboard.press("Enter");
        await expect(like).toHaveAttribute("aria-pressed", "true");

        await page.keyboard.press("Space");
        await expect(like).toHaveAttribute("aria-pressed", "false");
    });
});

test.describe("inscrição (R5, R6)", () => {
    test.beforeEach(async ({ page }) => {
        await page.goto("/video");
    });

    test("inscrever-se alterna o botão e mostra o aviso", async ({ page }) => {
        const subscribe = page.locator("[data-subscribe]");

        await subscribe.click();

        await expect(subscribe).toHaveText("Inscrito");
        await expect(subscribe).toHaveAttribute("aria-pressed", "true");
        await expect(toast(page)).toHaveText("Inscrito em NBA Brasil");
        await expect(toast(page)).toHaveClass(/is-visible/);
    });

    test("cancelar a inscrição pede confirmação; Voltar mantém", async ({ page }) => {
        const subscribe = page.locator("[data-subscribe]");
        const dialog = page.getByRole("dialog", { name: "Cancelar inscrição em NBA Brasil?" });

        await subscribe.click();
        await subscribe.click();

        await expect(dialog).toBeVisible();
        await expect(dialog.getByRole("button", { name: "Voltar" })).toBeFocused();

        await dialog.getByRole("button", { name: "Voltar" }).click();

        await expect(dialog).toBeHidden();
        await expect(subscribe).toHaveText("Inscrito");
        await expect(subscribe).toBeFocused();
    });

    test("Esc fecha a confirmação sem cancelar", async ({ page }) => {
        const subscribe = page.locator("[data-subscribe]");

        await subscribe.click();
        await subscribe.click();
        await page.keyboard.press("Escape");

        await expect(page.locator("[data-unsubscribe-dialog]")).toBeHidden();
        await expect(subscribe).toHaveText("Inscrito");
        await expect(subscribe).toBeFocused();
    });

    test("confirmar cancela a inscrição", async ({ page }) => {
        const subscribe = page.locator("[data-subscribe]");

        await subscribe.click();
        await subscribe.click();
        await page.getByRole("button", { name: "Cancelar inscrição" }).click();

        await expect(subscribe).toHaveText("Inscrever-se");
        await expect(subscribe).toHaveAttribute("aria-pressed", "false");
        await expect(toast(page)).toHaveText("Inscrição em NBA Brasil cancelada");
        expect((await savedState(page)).subscriptions).toEqual([]);
    });
});

test.describe("download simulado (R11)", () => {
    test("alterna entre Download e Baixado, com aviso", async ({ page }) => {
        await page.goto("/video");

        const download = page.locator("[data-download]");

        await download.click();
        await expect(download).toHaveText("Baixado");
        await expect(download).toHaveAttribute("aria-pressed", "true");
        await expect(toast(page)).toContainText("Download simulado");

        await download.click();
        await expect(download).toHaveText("Download");
        await expect(download).toHaveAttribute("aria-pressed", "false");
        await expect(toast(page)).toHaveText("Vídeo removido da biblioteca desta demonstração");
    });

    test("o aviso some depois de 3 s (R16)", async ({ page }) => {
        await page.clock.install();
        await page.goto("/video");

        await page.locator("[data-download]").click();
        await expect(toast(page)).toHaveClass(/is-visible/);

        await page.clock.runFor(3100);
        await expect(toast(page)).not.toHaveClass(/is-visible/);
        await expect(toast(page)).toHaveText("");
    });
});

test.describe("compartilhar (R7–R10)", () => {
    test("usa navigator.share quando existe", async ({ page }) => {
        await page.addInitScript(() => {
            (window as any).__shared = [];
            navigator.share = async (data) => {
                (window as any).__shared.push(data);
            };
        });
        await page.goto("/video");

        await page.getByRole("button", { name: "Compartilhar" }).click();

        const shared = await page.evaluate(() => (window as any).__shared);
        expect(shared).toHaveLength(1);
        expect(shared[0].url).toMatch(/^https:\/\/www\.youtube\.com\/watch\?v=[\w-]{11}$/);
        expect(shared[0].title).toBe(await page.getByRole("heading", { level: 1 }).textContent());
        await expect(toast(page)).toHaveText("");
    });

    test("cancelar o compartilhamento (AbortError) não mostra nada", async ({ page }) => {
        await page.addInitScript(() => {
            navigator.share = async () => {
                throw new DOMException("cancelado", "AbortError");
            };
        });
        await page.goto("/video");

        await page.getByRole("button", { name: "Compartilhar" }).click();

        await expect(page.locator("[data-share-dialog]")).toBeHidden();
        await expect(toast(page)).toHaveText("");
    });

    test("sem navigator.share, copia o link e avisa", async ({ page, context, browserName }) => {
        test.skip(browserName !== "chromium", "Permissões de área de transferência só no Chromium.");

        await context.grantPermissions(["clipboard-read", "clipboard-write"]);
        await page.addInitScript(() => {
            // @ts-expect-error: simula navegador sem a Web Share API.
            delete Navigator.prototype.share;
        });
        await page.goto("/video");

        await page.getByRole("button", { name: "Compartilhar" }).click();

        await expect(toast(page)).toHaveText("Link copiado");
        const copied = await page.evaluate(() => navigator.clipboard.readText());
        expect(copied).toMatch(/^https:\/\/www\.youtube\.com\/watch\?v=[\w-]{11}$/);
    });

    test("se a cópia falhar, abre o diálogo com o link selecionado", async ({ page }) => {
        await page.addInitScript(() => {
            // @ts-expect-error: simula navegador sem a Web Share API.
            delete Navigator.prototype.share;
            Object.defineProperty(navigator, "clipboard", {
                value: { writeText: () => Promise.reject(new DOMException("negado", "NotAllowedError")) },
            });
        });
        await page.goto("/video");

        await page.getByRole("button", { name: "Compartilhar" }).click();

        const dialog = page.getByRole("dialog", { name: "Copie o link do vídeo" });
        const input = dialog.getByLabel("Link do vídeo");

        await expect(dialog).toBeVisible();
        await expect(input).toBeFocused();
        await expect(input).toHaveValue(/^https:\/\/www\.youtube\.com\/watch\?v=[\w-]{11}$/);
        expect(await input.evaluate((el: HTMLInputElement) => el.selectionEnd! - el.selectionStart!)).toBe(
            (await input.inputValue()).length,
        );

        await page.keyboard.press("Escape");
        await expect(dialog).toBeHidden();
    });
});

test.describe("menu (R12–R14)", () => {
    test("na home em tela larga, recolhe e expande o menu lateral", async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto("/");

        const toggle = page.locator("[data-menu-toggle]");
        const sideMenu = page.locator("#side-menu");

        await expect(toggle).toHaveAttribute("aria-controls", "side-menu");
        await expect(toggle).toHaveAttribute("aria-expanded", "true");
        const expandedWidth = (await sideMenu.boundingBox())!.width;

        await toggle.click();
        await expect(toggle).toHaveAttribute("aria-expanded", "false");
        await expect(toggle).toHaveAccessibleName("Expandir menu");
        await expect(page.locator("html")).toHaveAttribute("data-menu-collapsed", "");
        expect((await sideMenu.boundingBox())!.width).toBeLessThan(expandedWidth);

        await toggle.click();
        await expect(toggle).toHaveAttribute("aria-expanded", "true");
        await expect(page.locator("html")).not.toHaveAttribute("data-menu-collapsed");
    });

    for (const { url, width } of [
        { url: "/", width: 375 },
        { url: "/video", width: 375 },
        { url: "/video", width: 1440 },
    ]) {
        test(`em ${url} com ${width}px, abre a gaveta; Esc fecha e o foco volta ao botão`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            await page.goto(url);

            const toggle = page.locator("[data-menu-toggle]");
            const drawer = page.locator("[data-menu-drawer]");

            await expect(toggle).toHaveAttribute("aria-controls", "menu-drawer");
            await expect(toggle).toHaveAttribute("aria-expanded", "false");

            await toggle.click();
            await expect(drawer).toBeVisible();
            await expect(toggle).toHaveAttribute("aria-expanded", "true");
            await expect(drawer.getByRole("link", { name: "Início" })).toBeVisible();

            await page.keyboard.press("Escape");
            await expect(drawer).toBeHidden();
            await expect(toggle).toHaveAttribute("aria-expanded", "false");
            await expect(toggle).toBeFocused();
        });
    }

    test("a gaveta fecha pelo botão de fechar e pelo clique no fundo", async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto("/video");

        const toggle = page.locator("[data-menu-toggle]");
        const drawer = page.locator("[data-menu-drawer]");

        await toggle.click();
        await drawer.getByRole("button", { name: "Fechar menu" }).click();
        await expect(drawer).toBeHidden();
        await expect(toggle).toBeFocused();

        await toggle.click();
        await expect(drawer).toBeVisible();
        // Fora do painel de 240 px: o clique cai no ::backdrop, que pertence ao <dialog>.
        await page.mouse.click(1000, 400);
        await expect(drawer).toBeHidden();
    });

    test("o foco fica preso na gaveta aberta", async ({ page }) => {
        await page.goto("/video");
        await page.locator("[data-menu-toggle]").click();

        for (let i = 0; i < 15; i++) {
            await page.keyboard.press("Tab");
            const insideDrawer = await page.evaluate(() => Boolean(document.activeElement?.closest("[data-menu-drawer]")));
            // O Chromium pode passar pela barra de endereço (body) entre uma volta e outra.
            const onBody = await page.evaluate(() => document.activeElement === document.body);
            expect(insideDrawer || onBody).toBe(true);
        }
    });
});

test.describe("estado salvo (R17)", () => {
    test("recarregar mantém avaliação, inscrição, download e menu recolhido", async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto("/video");

        await page.locator('[data-rating="like"]').click();
        await page.locator("[data-subscribe]").click();
        await page.locator("[data-download]").click();

        const id = await videoId(page);
        expect(await savedState(page)).toEqual({
            videos: { [id!]: { rating: "like", downloaded: true } },
            subscriptions: ["nba-brasil"],
            menuCollapsed: false,
        });

        await page.reload();

        await expect(page.locator('[data-rating="like"]')).toHaveAttribute("aria-pressed", "true");
        await expect(page.locator('[data-rating="like"]')).toHaveAttribute("title", "Gostei, 2.001 curtidas");
        await expect(page.locator("[data-subscribe]")).toHaveText("Inscrito");
        await expect(page.locator("[data-download]")).toHaveText("Baixado");

        await page.goto("/");
        await page.locator("[data-menu-toggle]").click();
        await page.reload();
        await expect(page.locator("html")).toHaveAttribute("data-menu-collapsed", "");
        await expect(page.locator("[data-menu-toggle]")).toHaveAttribute("aria-expanded", "false");
    });

    test("desfazer tudo remove o vídeo do estado salvo", async ({ page }) => {
        await page.goto("/video");

        const like = page.locator('[data-rating="like"]');
        await like.click();
        await like.click();

        expect((await savedState(page)).videos).toEqual({});
    });

    test("JSON corrompido é descartado sem erros", async ({ page, consoleErrors }) => {
        await page.addInitScript((key) => localStorage.setItem(key, "{não é json"), STATE_KEY);
        await page.goto("/video");

        await expect(page.locator('[data-rating="like"]')).toHaveAttribute("aria-pressed", "false");
        await page.locator('[data-rating="like"]').click();
        await expect(page.locator('[data-rating="like"]')).toHaveAttribute("aria-pressed", "true");

        expect(consoleErrors).toEqual([]);
    });

    test("com o localStorage bloqueado, os botões funcionam sem erros", async ({ page, consoleErrors }) => {
        await page.addInitScript(() => {
            const blocked = () => {
                throw new DOMException("bloqueado", "SecurityError");
            };
            Storage.prototype.getItem = blocked;
            Storage.prototype.setItem = blocked;
        });
        await page.goto("/video");

        await page.locator('[data-rating="like"]').click();
        await page.locator("[data-subscribe]").click();
        await page.locator("[data-download]").click();

        await expect(page.locator('[data-rating="like"]')).toHaveAttribute("aria-pressed", "true");
        await expect(page.locator("[data-subscribe]")).toHaveText("Inscrito");
        await expect(page.locator("[data-download]")).toHaveText("Baixado");

        // theme.js também lê o localStorage antes do primeiro paint.
        await page.emulateMedia({ reducedMotion: "reduce" });
        const before = await page.locator("html").getAttribute("data-theme");
        await page.locator(".theme-toggle").click();
        await expect(page.locator("html")).not.toHaveAttribute("data-theme", before!);

        expect(consoleErrors).toEqual([]);
    });
});
