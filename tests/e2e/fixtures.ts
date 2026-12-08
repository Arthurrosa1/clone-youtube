import { readFileSync } from "node:fs";
import path from "node:path";
import { test as base, expect, type Page } from "@playwright/test";

export const THEME_KEY = "clone-youtube-theme";

const thumbnail = readFileSync(path.join(__dirname, "fixtures", "thumbnail.svg"));

/**
 * Responde localmente a qualquer requisição externa, para os testes não
 * dependerem da internet e os screenshots serem estáveis.
 */
async function stubExternalRequests(page: Page) {
    await page.route(
        (url) => !["127.0.0.1", "localhost"].includes(url.hostname),
        (route) => {
            const url = new URL(route.request().url());
            const type = route.request().resourceType();

            if (type === "image") {
                return route.fulfill({ contentType: "image/svg+xml", body: thumbnail });
            }

            if (type === "stylesheet") {
                return route.fulfill({ contentType: "text/css", body: "" });
            }

            if (type === "document") {
                // iframe do player do YouTube.
                return route.fulfill({
                    contentType: "text/html",
                    body: `<!doctype html><title>${url.hostname}</title><body style="margin:0;background:#000"></body>`,
                });
            }

            if (type === "font") {
                return route.fulfill({ status: 404, body: "" });
            }

            return route.abort();
        },
    );
}

type Fixtures = {
    /** Erros de console e exceções da página, coletados durante o teste. */
    consoleErrors: string[];
};

export const test = base.extend<Fixtures>({
    page: async ({ page }, use) => {
        await stubExternalRequests(page);
        await use(page);
    },

    consoleErrors: async ({ page }, use) => {
        const errors: string[] = [];

        page.on("console", (message) => {
            if (message.type() === "error") {
                errors.push(message.text());
            }
        });
        page.on("pageerror", (error) => errors.push(error.message));

        await use(errors);
    },
});

export { expect };

/** Salva uma escolha de tema antes de qualquer script da página rodar. */
export async function saveThemeBeforeLoad(page: Page, theme: "light" | "dark") {
    await page.addInitScript(
        ([key, value]) => {
            if (!sessionStorage.getItem("__theme-seeded")) {
                localStorage.setItem(key, value);
                sessionStorage.setItem("__theme-seeded", "1");
            }
        },
        [THEME_KEY, theme],
    );
}

export function currentTheme(page: Page) {
    return page.evaluate(() => document.documentElement.dataset.theme);
}

export function savedTheme(page: Page) {
    return page.evaluate((key) => localStorage.getItem(key), THEME_KEY);
}
