import { onUnmounted, ref } from 'vue'

export function useUpload() {
  const uploading = ref(false)
  const objectUrls = new Set<string>()

  function createPreview(file: File) {
    const url = URL.createObjectURL(file)
    objectUrls.add(url)
    return url
  }

  function revoke(url: string) {
    if (!objectUrls.has(url)) {
      return
    }
    URL.revokeObjectURL(url)
    objectUrls.delete(url)
  }

  function revokeAll() {
    objectUrls.forEach((url) => URL.revokeObjectURL(url))
    objectUrls.clear()
  }

  onUnmounted(revokeAll)

  return { uploading, createPreview, revoke, revokeAll }
}
