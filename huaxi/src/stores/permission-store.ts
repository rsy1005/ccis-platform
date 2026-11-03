import { defineStore } from 'pinia'
import { ref } from 'vue'

export const usePermissionStore = defineStore('permission', () => {
  const codes = ref<string[]>([])
  const loaded = ref(false)

  function setCodes(next: string[]) {
    codes.value = [...next]
    loaded.value = true
  }

  function has(code: string) {
    return codes.value.includes(code)
  }

  function hasEvery(list: string[]) {
    return list.every((code) => codes.value.includes(code))
  }

  function reset() {
    codes.value = []
    loaded.value = false
  }

  return { codes, loaded, setCodes, has, hasEvery, reset }
})
