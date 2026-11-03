import type { RegisterDraft } from '@/features/emergency-dispatch/patient-register/types/registration'
import type { IndexedKeyValueStore } from '@/utils/indexed-db'
import { openKeyValueStore } from '@/utils/indexed-db'

const DATABASE_NAME = 'emergency-register'
const STORE_NAME = 'register-drafts'
const ACTIVE_DRAFT_KEY = 'active'
/** IndexedDB 初始化超时；超时后改用页面内数据，避免暂存 / 提交一直等待。 */
const OPEN_TIMEOUT = 1500

/**
 * 页面内本地数据：IndexedDB 不可用（无痕模式、内嵌预览等）时的兜底。
 * 路由切换后仍可恢复，刷新页面后重置。
 */
const memoryDrafts = new Map<string, unknown>()

const memoryStore: IndexedKeyValueStore = {
  read: async <T>(key: string) => memoryDrafts.get(key) as T | undefined,
  write: async <T>(key: string, value: T) => {
    memoryDrafts.set(key, value)
  },
  remove: async (key: string) => {
    memoryDrafts.delete(key)
  },
}

let storePromise: Promise<IndexedKeyValueStore> | undefined
let useMemoryStore = false

function withTimeout<T>(promise: Promise<T>, timeout: number): Promise<T> {
  return new Promise<T>((resolve, reject) => {
    const timer = setTimeout(() => {
      reject(new Error('本地离线存储初始化超时'))
    }, timeout)
    promise.then(
      (value) => {
        clearTimeout(timer)
        resolve(value)
      },
      (error: unknown) => {
        clearTimeout(timer)
        reject(error)
      },
    )
  })
}

function switchToMemoryStore(reason: unknown) {
  useMemoryStore = true
  console.warn('[register-draft] IndexedDB 不可用，改用页面内本地数据', reason)
}

async function resolveStore(): Promise<IndexedKeyValueStore> {
  if (useMemoryStore) {
    return memoryStore
  }
  if (!storePromise) {
    storePromise = withTimeout(openKeyValueStore(DATABASE_NAME, STORE_NAME), OPEN_TIMEOUT).catch(
      (error: unknown) => {
        switchToMemoryStore(error)
        return memoryStore
      },
    )
  }
  return storePromise
}

/** 读写失败时也切换到页面内数据重试，保证演示环境里暂存与提交不中断。 */
async function run<T>(operation: (store: IndexedKeyValueStore) => Promise<T>): Promise<T> {
  const store = await resolveStore()
  try {
    return await operation(store)
  } catch (error) {
    if (store === memoryStore) {
      throw error
    }
    switchToMemoryStore(error)
    return operation(memoryStore)
  }
}

/** 当前草稿是否存放在页面内数据里（IndexedDB 不可用时）。 */
export function isUsingMemoryDraftStore() {
  return useMemoryStore
}

function isRegisterDraft(value: unknown): value is RegisterDraft {
  if (!value || typeof value !== 'object') {
    return false
  }
  const candidate = value as Partial<RegisterDraft>
  return typeof candidate.savedAt === 'string' && typeof candidate.status === 'string'
}

/** 读取最近一份登记草稿；结构不匹配（例如后续版本变更）时按无草稿处理。 */
export async function readRegisterDraft(): Promise<RegisterDraft | undefined> {
  const stored = await run((store) => store.read<unknown>(ACTIVE_DRAFT_KEY))
  return isRegisterDraft(stored) ? stored : undefined
}

export function writeRegisterDraft(draft: RegisterDraft): Promise<void> {
  return run((store) => store.write(ACTIVE_DRAFT_KEY, draft))
}

export function clearRegisterDraft(): Promise<void> {
  return run((store) => store.remove(ACTIVE_DRAFT_KEY))
}
