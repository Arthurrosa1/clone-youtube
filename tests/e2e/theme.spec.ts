import { currentTheme, expect, saveThemeBeforeLoad, savedTheme, test, THEME_KEY } from "./fixtures";

const pages = ["/", "/video"];
const themeColors = { light: "#ffffff", dark: "#0f0f0f" };

test.describe("tema inicial (R6)", () => {
    for (const colorScheme of ["light", "dark"] as const) {
        test(`sem escolha salva, segue o sistema em ${colorScheme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme });

            for (const url of pages) {
                await page.goto(url);
                expect(await currentTheme(page)).toBe(colorScheme);
                expect(await savedTheme(page)).toBeNull();
            }
        });
    }
});

test.describe("alternância (R7)", () => {
    for (const url of pages) {
        test(`o botão troca e salva o tema em ${url}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme: "light" });
            await page.goto(url);

            const toggle = page.locator(".theme-toggle");
            const themeColor = page.locator('meta[name="theme-color"]');

            await expect(toggle).toHaveAttribute("aria-pressed", "false");
            await expect(toggle).toHaveAttribute("aria-label", "Ativar tema escuro");
            await expect(themeColor).toHaveAttribute("content", themeColors.light);

            await toggle.click();

            await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
            expect(await savedTheme(page)).toBe("dark");
            await expect(toggle).toHaveAttribute("aria-pressed", "true");
            await expect(toggle).toHaveAttribute("aria-label", "Ativar tema claro");
            await expect(toggle).toHaveAttribute("title", "Ativar tema claro");
            await expect(themeColor).toHaveAttribute("content", themeColors.dark);

            await toggle.click();

            await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
            expect(await savedTheme(page)).toBe("light");
            await expect(toggle).toHaveAttribute("aria-pressed", "false");
            await expect(themeColor).toHaveAttribute("content", themeColors.light);
        });
    }
});

test.describe("persistência (R8)", () => {
    test("o tema escolhido sobrevive a recarregar e a navegar entre as páginas", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "light" });
        await page.goto("/");
        await page.locator(".theme-toggle").click();
        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");

        await page.reload();
        expect(await currentTheme(page)).toBe("dark");

        await page.goto("/video");
        expect(await currentTheme(page)).toBe("dark");
        await expect(page.locator(".theme-toggle")).toHaveAttribute("aria-pressed", "true");

        await page.goto("/");
        expect(await currentTheme(page)).toBe("dark");
    });

    test("a escolha clara vence o sistema escuro", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "dark" });
        await page.goto("/video");
        await page.locator(".theme-toggle").click();
        await expect(page.locator("html")).toHaveAttribute("data-theme", "light");

        await page.goto("/");
        expect(await currentTheme(page)).toBe("light");
    });
});

test.describe("sem flash (R9)", () => {
    for (const url of pages) {
        test(`o tema salvo já está aplicado antes do <body> em ${url}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme: "light" });
            await saveThemeBeforeLoad(page, "dark");

            // Registra o tema no instante em que o <body> é criado, antes do primeiro paint.
            await page.addInitScript(() => {
                // O init script roda antes de existir <html>; observa o documento inteiro.
                new MutationObserver((_, observer) => {
                    if (document.body) {
                        (window as any).__themeAtBody = document.documentElement.dataset.theme ?? null;
                        observer.disconnect();
                    }
                }).observe(document, { childList: true, subtree: true });
            });

            await page.goto(url);

            expect(await page.evaluate(() => (window as any).__themeAtBody)).toBe("dark");
        });
    }
});

test.describe("tema do sistema (R10)", () => {
    test("sem escolha salva, acompanha a mudança do sistema em tempo real", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "light" });
        await page.goto("/");

        await page.emulateMedia({ colorScheme: "dark" });
        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
        await expect(page.locator('meta[name="theme-color"]')).toHaveAttribute("content", themeColors.dark);

        await page.emulateMedia({ colorScheme: "light" });
        await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
        expect(await savedTheme(page)).toBeNull();
    });

    test("com escolha salva, ignora a mudança do sistema", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "light" });
        await page.goto("/");
        await page.locator(".theme-toggle").click();
        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");

        await page.emulateMedia({ colorScheme: "light" });
        await page.emulateMedia({ colorScheme: "dark" });
        await page.emulateMedia({ colorScheme: "light" });

        expect(await currentTheme(page)).toBe("dark");
        expect(await savedTheme(page)).toBe("dark");
    });
});

test.describe("movimento reduzido (R11)", () => {
    // Sem View Transitions, theme.js usa a transição de cores (classe theme-transition).
    test.beforeEach(async ({ page }) => {
        await page.addInitScript(() => {
            delete (Document.prototype as any).startViewTransition;
            (window as any).__sawTransitionClass = false;

            new MutationObserver(() => {
                if (document.documentElement?.classList.contains("theme-transition")) {
                    (window as any).__sawTransitionClass = true;
                }
            }).observe(document, { attributes: true, attributeFilter: ["class"], subtree: true });
        });
    });

    test("com movimento reduzido, a troca é imediata", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "light", reducedMotion: "reduce" });
        await page.goto("/");
        await page.locator(".theme-toggle").click();

        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
        expect(await page.evaluate(() => (window as any).__sawTransitionClass)).toBe(false);
    });

    test("sem movimento reduzido, usa a transição de cores como fallback", async ({ page }) => {
        await page.emulateMedia({ colorScheme: "light", reducedMotion: "no-preference" });
        await page.goto("/");
        await page.locator(".theme-toggle").click();

        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
        expect(await page.evaluate(() => (window as any).__sawTransitionClass)).toBe(true);
        await expect(page.locator("html")).not.toHaveClass(/theme-transition/);
    });
});

test("a chave do localStorage é a esperada", async ({ page }) => {
    await page.emulateMedia({ colorScheme: "light" });
    await page.goto("/");
    await page.locator(".theme-toggle").click();

    const keys = await page.evaluate(() => Object.keys(localStorage));
    expect(keys).toContain(THEME_KEY);
});
