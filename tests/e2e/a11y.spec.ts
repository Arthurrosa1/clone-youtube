import AxeBuilder from "@axe-core/playwright";
import type { Page } from "@playwright/test";
import { expect, test } from "./fixtures";

// Spec 07: zero violações WCAG 2.2 AA nas duas páginas, nos dois temas, em 375 e 1440 px.
const wcagTags = ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"];

const pages = [
    { name: "home", url: "/" },
    { name: "vídeo", url: "/video" },
];

const viewports = [
    { width: 375, height: 812 },
    { width: 1440, height: 900 },
];

async function expectNoViolations(page: Page, options: { include?: string } = {}) {
    let builder = new AxeBuilder({ page }).withTags(wcagTags);

    if (options.include) {
        builder = builder.include(options.include);
    }

    const { violations } = await builder.analyze();

    // Mensagem legível quando falha: regra, impacto e os elementos afetados.
    const summary = violations.map((violation) => ({
        rule: violation.id,
        impact: violation.impact,
        help: violation.help,
        targets: violation.nodes.map((node) => node.target.join(" ")),
    }));

    expect(summary).toEqual([]);
}

/** Espera o load e as fontes, para o axe medir o contraste do estado final. */
async function waitForPage(page: Page) {
    await page.waitForLoadState("load");
    await page.evaluate(() => document.fonts.ready);
}

test.describe("axe: páginas sem violações (spec 07)", () => {
    for (const { name, url } of pages) {
        for (const theme of ["light", "dark"] as const) {
            for (const viewport of viewports) {
                test(`${name}, tema ${theme}, ${viewport.width}px`, async ({ page }) => {
                    await page.setViewportSize(viewport);
                    await page.emulateMedia({ colorScheme: theme, reducedMotion: "reduce" });
                    await page.goto(url);
                    await waitForPage(page);

                    await expectNoViolations(page);
                });
            }
        }
    }
});

test.describe("axe: estados interativos", () => {
    test.beforeEach(async ({ page }) => {
        await page.emulateMedia({ reducedMotion: "reduce" });
    });

    test("busca sem resultados", async ({ page }) => {
        await page.goto("/?q=nada-encontrado");
        await waitForPage(page);

        await expect(page.locator("[data-search-empty]")).toBeVisible();
        await expectNoViolations(page);
    });

    test("filtro por categoria ativo", async ({ page }) => {
        await page.goto("/?categoria=series");
        await waitForPage(page);

        await expectNoViolations(page);
    });

    test("menu lateral recolhido", async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto("/");
        await page.getByRole("button", { name: "Recolher menu" }).click();
        await expect(page.locator("html")).toHaveAttribute("data-menu-collapsed", "");

        await expectNoViolations(page);
    });

    for (const theme of ["light", "dark"] as const) {
        test(`gaveta do menu aberta, tema ${theme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme: theme, reducedMotion: "reduce" });
            await page.goto("/video");
            await page.getByRole("button", { name: "Abrir menu" }).click();
            await expect(page.locator("[data-menu-drawer]")).toBeVisible();

            await expectNoViolations(page, { include: "[data-menu-drawer]" });
        });

        test(`botões marcados e aviso visível, tema ${theme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme: theme, reducedMotion: "reduce" });
            await page.goto("/video");

            await page.getByRole("button", { name: /^Gostei/ }).click();
            await page.getByRole("button", { name: "Inscrever-se" }).click();
            await page.getByRole("button", { name: "Download" }).click();
            await expect(page.locator("[data-toast]")).toHaveClass(/is-visible/);

            await expectNoViolations(page);
        });

        test(`diálogo de cancelar inscrição, tema ${theme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme: theme, reducedMotion: "reduce" });
            await page.goto("/video");

            const subscribe = page.locator("[data-subscribe]");
            await subscribe.click();
            await subscribe.click();
            await expect(page.locator("[data-unsubscribe-dialog]")).toBeVisible();

            await expectNoViolations(page, { include: "[data-unsubscribe-dialog]" });
        });
    }
});

test.describe("teclado e foco (spec 07, R2 e R10)", () => {
    for (const { name, url } of pages) {
        test(`o primeiro Tab mostra o link de pular e Enter leva ao conteúdo em ${name}`, async ({ page }) => {
            await page.goto(url);
            await page.keyboard.press("Tab");

            const skip = page.getByRole("link", { name: "Pular para o conteúdo" });
            await expect(skip).toBeFocused();
            await expect(skip).toBeInViewport();

            await page.keyboard.press("Enter");
            await expect(page.locator("main#conteudo")).toBeFocused();
        });

        test(`todo elemento focado por Tab tem contorno visível em ${name}`, async ({ page }) => {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(url);

            const seen = new Set<string>();

            for (let i = 0; i < 40; i++) {
                await page.keyboard.press("Tab");

                const focused = await page.evaluate(() => {
                    const element = document.activeElement as HTMLElement | null;

                    if (!element || element === document.body) {
                        return null;
                    }

                    // O campo de busca não tem contorno próprio: o formulário mostra o foco.
                    const target = element.matches(".barra-pesquisa input") ? element.closest("form")! : element;
                    let style = getComputedStyle(target);

                    // Padrão "block link" dos cartões: o contorno fica no ::after, que cobre o cartão.
                    if (style.outlineStyle === "none") {
                        style = getComputedStyle(target, "::after");
                    }

                    return {
                        id: `${element.tagName}:${element.getAttribute("aria-label") ?? element.textContent?.trim().slice(0, 40)}`,
                        outlineStyle: style.outlineStyle,
                        outlineWidth: parseFloat(style.outlineWidth),
                    };
                });

                if (!focused || seen.has(focused.id)) {
                    break;
                }

                seen.add(focused.id);
                expect(focused.outlineStyle, `${focused.id} sem contorno de foco`).not.toBe("none");
                expect(focused.outlineWidth, `${focused.id} com contorno fino demais`).toBeGreaterThanOrEqual(2);
            }

            expect(seen.size).toBeGreaterThan(5);
        });
    }

    test("a ordem de Tab na página de vídeo segue a ordem visual (R9)", async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto("/video");

        const names: string[] = [];

        for (let i = 0; i < 14; i++) {
            await page.keyboard.press("Tab");
            names.push(
                await page.evaluate(() => {
                    const element = document.activeElement as HTMLElement;
                    return (element.getAttribute("aria-label") ?? element.textContent ?? "").replace(/\s+/g, " ").trim();
                }),
            );
        }

        expect(names.slice(0, 5)).toEqual([
            "Pular para o conteúdo",
            "Abrir menu",
            "YouTube – início",
            "Pesquisar vídeos",
            "Pesquisar",
        ]);

        // Depois do cabeçalho: player, inscrição e as ações do vídeo, nessa ordem.
        const order = ["Reproduzir vídeo:", "Inscrever-se", "Gostei,", "Não gostei", "Compartilhar", "Download"].map((prefix) =>
            names.findIndex((name) => name.startsWith(prefix)),
        );

        expect(order.every((index) => index >= 0)).toBe(true);
        expect([...order].sort((a, b) => a - b)).toEqual(order);
    });
});
