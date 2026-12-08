import { defineConfig, devices } from "@playwright/test";

const port = 8123;
const baseURL = `http://127.0.0.1:${port}`;

// O WebKit exige bibliotecas do sistema (instaladas no CI com --with-deps).
// Localmente ele só roda com E2E_WEBKIT=1, para não falhar em máquinas sem elas.
const runWebkit = Boolean(process.env.CI || process.env.E2E_WEBKIT);

export default defineConfig({
    testDir: "tests/e2e",
    snapshotPathTemplate: "{testDir}/__screenshots__/{testFilePath}/{arg}-{projectName}-{platform}{ext}",
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [["list"], ["html", { open: "never" }]] : "list",
    expect: {
        toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: "disabled" },
    },
    use: {
        baseURL,
        trace: "retain-on-failure",
    },
    projects: [
        { name: "chromium", use: { ...devices["Desktop Chrome"] } },
        ...(runWebkit ? [{ name: "webkit", use: { ...devices["Desktop Safari"] } }] : []),
    ],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port}`,
        url: baseURL,
        reuseExistingServer: !process.env.CI,
        timeout: 60_000,
        // Garante que o Laravel use este diretório mesmo se vendor/ for um link simbólico.
        env: { APP_BASE_PATH: process.cwd() },
    },
});
