import { ElMessage } from 'element-plus'
import { onUnmounted, ref } from 'vue'

function releaseUrl(urls: Set<string>, url: string) {
  if (!urls.has(url)) {
    return
  }
  URL.revokeObjectURL(url)
  urls.delete(url)
}

async function readBlobError(blob: Blob) {
  if (!blob.type.includes('json')) {
    return ''
  }
  const text = await blob.text()
  try {
    const parsed = JSON.parse(text) as { message?: unknown }
    if (
      typeof parsed.message === 'string' &&
      parsed.message.length > 0 &&
      parsed.message.length <= 80
    ) {
      return parsed.message
    }
  } catch {
    return ''
  }
  return ''
}

export function useExport() {
  const loading = ref(false)
  const urls = new Set<string>()

  async function download(fetcher: () => Promise<Blob>, filename: string) {
    loading.value = true
    try {
      const blob = await fetcher()
      const errorMessage = await readBlobError(blob)
      if (errorMessage) {
        ElMessage.error(errorMessage)
        return
      }
      if (blob.type.includes('json')) {
        ElMessage.error('系统异常，请联系管理员。')
        console.error('[export] 导出接口返回了无法展示的错误内容')
        return
      }
      const url = URL.createObjectURL(blob)
      urls.add(url)
      const link = document.createElement('a')
      link.href = url
      link.download = filename
      link.click()
      window.setTimeout(releaseUrl, 1000, urls, url)
    } finally {
      loading.value = false
    }
  }

  onUnmounted(() => {
    urls.forEach((url) => URL.revokeObjectURL(url))
    urls.clear()
  })

  return { loading, download }
}
