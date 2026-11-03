import { ref } from 'vue'

export function useImport() {
  const loading = ref(false)

  async function importFile(file: File, uploader: (file: File) => Promise<void>) {
    loading.value = true
    try {
      await uploader(file)
    } finally {
      loading.value = false
    }
  }

  return { loading, importFile }
}
