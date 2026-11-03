import type { UserProfile } from '@/shared/types/user-profile'
import { defineStore } from 'pinia'
import { ref } from 'vue'
import { TOKEN_STORAGE_KEY } from '@/constants/app'

export const useUserStore = defineStore('user', () => {
  const token = ref(localStorage.getItem(TOKEN_STORAGE_KEY) ?? '')
  const profile = ref<UserProfile | null>(null)

  function setToken(value: string) {
    token.value = value
    if (value) {
      localStorage.setItem(TOKEN_STORAGE_KEY, value)
    } else {
      localStorage.removeItem(TOKEN_STORAGE_KEY)
    }
  }

  function setProfile(value: UserProfile | null) {
    profile.value = value
  }

  function logout() {
    setToken('')
    profile.value = null
  }

  return { token, profile, setToken, setProfile, logout }
})
