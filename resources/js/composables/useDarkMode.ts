import { ref } from 'vue'

const STORAGE_KEY = 'theme'

function systemPrefersDark(): boolean {
  return window.matchMedia('(prefers-color-scheme: dark)').matches
}

function readStoredTheme(): string | null {
  try {
    return localStorage.getItem(STORAGE_KEY)
  } catch {
    return null
  }
}

function storeTheme(theme: 'dark' | 'light') {
  try {
    localStorage.setItem(STORAGE_KEY, theme)
  } catch {}
}

function resolveInitial(): boolean {
  const stored = readStoredTheme()
  if (stored === 'dark') return true
  if (stored === 'light') return false
  return systemPrefersDark()
}

const isDark = ref(false)

function apply() {
  document.documentElement.classList.toggle('dark', isDark.value)
}

export function initDarkMode() {
  isDark.value = resolveInitial()
  apply()
}

export function useDarkMode() {
  function toggle() {
    isDark.value = !isDark.value
    apply()
    storeTheme(isDark.value ? 'dark' : 'light')
  }

  return { isDark, toggle }
}
