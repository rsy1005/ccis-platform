import type { DictOption } from '@/shared/types/dict-option'
import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useDictStore = defineStore('dict', () => {
  const cache = ref<Record<string, DictOption[]>>({})
  const pending = new Map<string, Promise<DictOption[]>>()

  function getOptions(code: string) {
    return cache.value[code] ?? []
  }

  function findOption(code: string, value: string | number) {
    return getOptions(code).find((item) => item.value === value)
  }

  function getLabel(code: string, value: string | number) {
    return findOption(code, value)?.label ?? ''
  }

  function getColor(code: string, value: string | number) {
    return findOption(code, value)?.color
  }

  function setLocal(code: string, list: DictOption[]) {
    cache.value = { ...cache.value, [code]: list }
  }

  async function ensure(code: string, loader: () => Promise<DictOption[]>) {
    const cached = cache.value[code]
    if (cached) {
      return cached
    }
    const existing = pending.get(code)
    if (existing) {
      return existing
    }
    const task = loader()
      .then((list) => {
        setLocal(code, list)
        pending.delete(code)
        return list
      })
      .catch((error: unknown) => {
        pending.delete(code)
        throw error
      })
    pending.set(code, task)
    return task
  }

  return { cache, getOptions, getLabel, getColor, setLocal, ensure }
})
