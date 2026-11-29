import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import { mkdtempSync, readFileSync, readdirSync, rmSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { test } from 'node:test'

test('frontend builds embed the release tag or development fallback', () => {
  const directory = mkdtempSync(join(tmpdir(), 'seat-reservation-version-'))

  try {
    for (const [input, expected] of [['v9.8.7', 'v9.8.7'], ['', 'development']]) {
      execFileSync(process.execPath, [
        'node_modules/vite/bin/vite.js', 'build', '--outDir', directory, '--emptyOutDir',
      ], { env: { ...process.env, VITE_APP_VERSION: input }, stdio: 'pipe' })

      const assets = join(directory, 'assets')
      const footer = readdirSync(assets)
        .filter((name) => name.endsWith('.js'))
        .map((name) => readFileSync(join(assets, name), 'utf8'))
        .find((content) => content.includes('https://github.com/eurofurence/seat-reservation'))

      assert.ok(footer, 'footer asset was not generated')
      const versionLabel = footer.slice(footer.indexOf('Version '), footer.indexOf('Version ') + 100)
      assert.ok(versionLabel.includes(`\`${expected}\``), `footer must render ${expected}`)
    }
  } finally {
    rmSync(directory, { recursive: true, force: true })
  }
})
