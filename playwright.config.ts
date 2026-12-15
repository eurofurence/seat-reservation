import { defineConfig, devices } from '@playwright/test'
import { defineBddConfig } from 'playwright-bdd'

/**
 * Playwright config for the seat-reservation admin panel + booking flow.
 *
 * The scenarios are Gherkin .feature files (tests/e2e/{guest,user,admin}) with
 * step definitions in tests/e2e/steps.ts. `bddgen` (playwright-bdd) generates
 * Playwright tests from them into .features-gen/, which is what Playwright
 * runs - so always run `bddgen` first (the npm scripts do).
 *
 * Assumes the app is already running (docker compose / Sail) at baseURL —
 * we don't manage the webServer lifecycle here since Sail owns it.
 * Run `php artisan e2e:seed` before the suite to get deterministic fixtures.
 *
 * workers: 1 always, even locally. Every "user" scenario shares ONE e2e-login
 * session/cookie (same for "admin"), and Laravel's session flash data is
 * read-and-cleared per request - concurrent requests under the same session
 * ID race on save and can silently drop each other's flash message. Verified
 * this causes real, reproducible flakiness (redirect-with-error assertions
 * failing intermittently under `workers: undefined`); running serially avoids
 * it entirely. It also keeps the order fixed (guest, user, admin; features
 * alphabetically), which some scenarios rely on - see tests/e2e/README.md.
 */
const testDir = defineBddConfig({
  features: 'tests/e2e/**/*.feature',
  steps: 'tests/e2e/steps.ts',
  featuresRoot: 'tests/e2e',
})

export default defineConfig({
  testDir,
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: 1,
  reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : 'html',
  use: {
    baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'http://localhost',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    { name: 'setup', testDir: './tests/e2e', testMatch: /auth\.setup\.ts/ },
    {
      name: 'guest',
      testMatch: /guest\/.*\.feature\.spec\.js/,
      use: { ...devices['Desktop Chrome'] },
    },
    {
      name: 'user',
      testMatch: /user\/.*\.feature\.spec\.js/,
      dependencies: ['setup'],
      use: { ...devices['Desktop Chrome'], storageState: 'tests/e2e/.auth/user.json' },
    },
    {
      name: 'admin',
      testMatch: /admin\/.*\.feature\.spec\.js/,
      dependencies: ['setup'],
      use: { ...devices['Desktop Chrome'], storageState: 'tests/e2e/.auth/admin.json' },
    },
  ],
})
