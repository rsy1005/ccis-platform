import type { AxiosRequestConfig, InternalAxiosRequestConfig } from 'axios'
import type { ApiEnvelope } from '@/shared/types/api-envelope'
import axios from 'axios'
import { ElMessage } from 'element-plus'
import { computed, onScopeDispose, ref } from 'vue'
import { TOKEN_STORAGE_KEY } from '@/constants/app'
import { mapFieldErrors } from '@/utils/field-errors'

export class ApiError extends Error {
  code: number

  constructor(code: number, message: string) {
    super(message)
    this.name = 'ApiError'
    this.code = code
  }
}

const request = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  timeout: 15000,
})

let loadingCount = 0
const loadingListeners = new Set<(count: number) => void>()
let unauthorizedHandler: (() => void) | undefined

interface LoadingFlag {
  loadingDone?: boolean
}

export function setUnauthorizedHandler(handler: () => void) {
  unauthorizedHandler = handler
}

export function subscribeRequestLoading(listener: (count: number) => void) {
  loadingListeners.add(listener)
  listener(loadingCount)
  return () => {
    loadingListeners.delete(listener)
  }
}

export function useRequestLoading() {
  const pending = ref(0)
  const stop = subscribeRequestLoading((count) => {
    pending.value = count
  })
  onScopeDispose(stop)
  return {
    pending,
    loading: computed(() => pending.value > 0),
  }
}

function emitLoading() {
  loadingListeners.forEach((listener) => listener(loadingCount))
}

function finishLoading(config?: InternalAxiosRequestConfig) {
  if (!config) {
    return
  }
  const flagged = config as InternalAxiosRequestConfig & LoadingFlag
  if (flagged.loadingDone) {
    return
  }
  flagged.loadingDone = true
  loadingCount = Math.max(0, loadingCount - 1)
  emitLoading()
}

function publicMessage(message: string | undefined, fallback: string) {
  if (!message) {
    return fallback
  }
  if (message.length > 80 || /exception|sql|stack/i.test(message)) {
    return fallback
  }
  return message
}

function isEnvelope(value: unknown): value is ApiEnvelope<unknown> {
  if (!value || typeof value !== 'object') {
    return false
  }
  return typeof (value as { code?: unknown }).code === 'number' && 'data' in value
}

function asData<T>(value: unknown): T {
  return value as T
}

request.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_STORAGE_KEY)
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  loadingCount += 1
  emitLoading()
  return config
})

request.interceptors.response.use(
  (response) => {
    finishLoading(response.config)
    if (response.config.responseType === 'blob' || response.config.responseType === 'arraybuffer') {
      return response.data
    }

    const payload = response.data
    if (!isEnvelope(payload)) {
      return payload
    }

    if (payload.code !== 0) {
      const message = publicMessage(payload.msg, '当前状态下无法执行此操作。')
      if (!response.config.silent) {
        ElMessage.error(message)
      }
      return Promise.reject(new ApiError(payload.code, message))
    }
    return payload.data
  },
  (error: unknown) => {
    if (!axios.isAxiosError(error)) {
      return Promise.reject(error)
    }

    finishLoading(error.config)
    const silent = error.config?.silent
    const status = error.response?.status

    if (!error.response) {
      if (!silent) {
        ElMessage.error('网络异常，请稍后重试。')
      }
      console.error(
        '[request] network',
        error.message,
        error.config?.method?.toUpperCase(),
        error.config?.url,
      )
      return Promise.reject(error)
    }

    if (status === 401) {
      unauthorizedHandler?.()
      if (!silent) {
        ElMessage.error('登录已失效，请重新登录。')
      }
      return Promise.reject(error)
    }

    if (status === 403) {
      if (!silent) {
        ElMessage.warning('您暂无该功能权限。')
      }
      return Promise.reject(error)
    }

    if (status === 404) {
      if (!silent) {
        ElMessage.warning('当前数据已被删除，请刷新后重试。')
      }
      return Promise.reject(error)
    }

    if (status === 422) {
      return Promise.reject(error)
    }

    if (status === 429) {
      if (!silent) {
        ElMessage.warning('请求过于频繁，请稍后重试。')
      }
      return Promise.reject(error)
    }

    if (status !== undefined && status >= 500) {
      if (!silent) {
        ElMessage.error('系统异常，请联系管理员。')
      }
      console.error('[request] server', status, error.response.data)
      return Promise.reject(error)
    }

    const data = error.response.data as { msg?: string } | undefined
    if (!silent) {
      ElMessage.error(publicMessage(data?.msg, '当前状态下无法执行此操作。'))
    }
    return Promise.reject(error)
  },
)

export function getFieldErrors(error: unknown) {
  if (!axios.isAxiosError(error)) {
    return {}
  }
  const data = error.response?.data as { errors?: unknown } | undefined
  return mapFieldErrors(data?.errors)
}

/** 读取接口错误提示：silent 请求由调用方自行决定如何展示。 */
export function getErrorMessage(error: unknown, fallback = '系统异常，请联系管理员。') {
  if (error instanceof ApiError) {
    return error.message
  }
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { msg?: string } | undefined
    return publicMessage(data?.msg, fallback)
  }
  if (error instanceof Error && error.message && error.message.length <= 80) {
    return error.message
  }
  return fallback
}

export function showActionError(error: unknown) {
  if (axios.isAxiosError(error) || error instanceof ApiError) {
    return
  }
  if (
    error instanceof Error &&
    error.message &&
    !error.message.includes('\n') &&
    error.message.length <= 80
  ) {
    ElMessage.error(error.message)
    return
  }
  ElMessage.error('系统异常，请联系管理员。')
  console.error('[request] action', error)
}

export function httpGet<T>(url: string, config?: AxiosRequestConfig) {
  return request.get(url, config).then((response) => asData<T>(response))
}

export function httpPost<T>(url: string, data?: unknown, config?: AxiosRequestConfig) {
  return request.post(url, data, config).then((response) => asData<T>(response))
}

export function httpPut<T>(url: string, data?: unknown, config?: AxiosRequestConfig) {
  return request.put(url, data, config).then((response) => asData<T>(response))
}

export function httpDelete<T>(url: string, config?: AxiosRequestConfig) {
  return request.delete(url, config).then((response) => asData<T>(response))
}

export function httpBlob(url: string, config?: AxiosRequestConfig) {
  return request
    .get(url, { ...config, responseType: 'blob' })
    .then((response) => asData<Blob>(response))
}
