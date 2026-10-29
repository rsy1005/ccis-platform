import type { DictOption } from '@/shared/types/dict-option'
import { computed, onMounted, ref } from 'vue'
import { useDictStore } from '@/stores/dict-store'

export function useDict(code: string, loader?: () => Promise<DictOption[]>) {
  const store = useDictStore()
  const loading = ref(false)
  const options = computed(() => store.getOptions(code))

  async function load() {
    if (!loader) {
      return options.value
    }
    loading.value = true
    try {
      return await store.ensure(code, loader)
    } finally {
      loading.value = false
    }
  }

  function label(value: string | number) {
    return store.getLabel(code, value)
  }

  function color(value: string | number) {
    return store.getColor(code, value)
  }

  onMounted(() => {
    if (loader) {
      void load()
    }
  })

  return { options, loading, label, color, load }
}
