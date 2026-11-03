import { ref } from 'vue'

export function useRequest<T, A extends unknown[]>(asyncFn: (...args: A) => Promise<T>) {
  const loading = ref(false)
  const data = ref<T | null>(null)
  const error = ref<unknown>(null)
  let seq = 0

  async function execute(...args: A) {
    const current = ++seq
    loading.value = true
    error.value = null
    try {
      const result = await asyncFn(...args)
      if (current === seq) {
        data.value = result
      }
      return result
    } catch (caught) {
      if (current === seq) {
        error.value = caught
      }
      throw caught
    } finally {
      if (current === seq) {
        loading.value = false
      }
    }
  }

  function reset() {
    seq += 1
    loading.value = false
    data.value = null
    error.value = null
  }

  return { loading, data, error, execute, reset }
}
