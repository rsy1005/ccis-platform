import type { Router } from 'vue-router'

/** 版本巡检的最小间隔 */
const CHECK_INTERVAL = 60_000
/** 自动刷新保护间隔，避免异常情况下循环刷新 */
const RELOAD_GUARD = 60_000
/** 自动刷新时间记录，防止刷新死循环 */
const RELOAD_KEY = 'app:version-reload-at'

let lastCheckedAt = 0
let checking = false

async function fetchRemoteVersion(): Promise<string | null> {
  try {
    const response = await fetch(`/version.json?t=${Date.now()}`, { cache: 'no-store' })
    if (!response.ok) {
      return null
    }
    const data = (await response.json()) as { version?: string }
    return typeof data.version === 'string' && data.version ? data.version : null
  } catch {
    return null
  }
}

function reloadOnce() {
  const lastReloadAt = Number(sessionStorage.getItem(RELOAD_KEY) ?? 0)
  if (Date.now() - lastReloadAt < RELOAD_GUARD) {
    return
  }
  sessionStorage.setItem(RELOAD_KEY, String(Date.now()))
  window.location.reload()
}

async function checkVersion(force = false) {
  if (checking) {
    return
  }
  if (!force && Date.now() - lastCheckedAt < CHECK_INTERVAL) {
    return
  }
  checking = true
  lastCheckedAt = Date.now()
  try {
    const remoteVersion = await fetchRemoteVersion()
    if (remoteVersion && remoteVersion !== __APP_VERSION__) {
      reloadOnce()
    }
  } finally {
    checking = false
  }
}

/**
 * 部署新版本后，已打开的页面仍运行旧代码。
 * 这里在进入路由、窗口重新获得焦点时比对远端版本号，发现更新后自动刷新。
 */
export function setupVersionWatch(router: Router) {
  if (!import.meta.env.PROD) {
    return
  }

  void checkVersion(true)

  router.afterEach(() => {
    void checkVersion()
  })

  window.addEventListener('focus', () => {
    void checkVersion()
  })

  // 浏览器前进/后退恢复页面时不会重新加载，需要单独触发一次
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      void checkVersion(true)
    }
  })

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      void checkVersion()
    }
  })
}
