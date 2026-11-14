import type { UserProfile } from '@/shared/types/user-profile'
import { defineStore } from 'pinia'
import { ref } from 'vue'
import { TOKEN_STORAGE_KEY } from '@/constants/app'

/** 登录摘要本地副本：刷新页面后没有 /auth/me 可调，靠它保持当前身份 */
const PROFILE_STORAGE_KEY = 'user-profile'

function readStoredProfile(): UserProfile | null {
  const raw = localStorage.getItem(PROFILE_STORAGE_KEY)
  if (!raw) {
    return null
  }
  try {
    return JSON.parse(raw) as UserProfile
  } catch {
    localStorage.removeItem(PROFILE_STORAGE_KEY)
    return null
  }
}

export const useUserStore = defineStore('user', () => {
  const token = ref(localStorage.getItem(TOKEN_STORAGE_KEY) ?? '')
  const profile = ref<UserProfile | null>(readStoredProfile())

  function setToken(value: string) {
    token.value = value
    if (value) {
      localStorage.setItem(TOKEN_STORAGE_KEY, value)
    } else {
      localStorage.removeItem(TOKEN_STORAGE_KEY)
      // 令牌没了，身份摘要必须一起清，否则会拿旧名字渲染已登出的页面
      localStorage.removeItem(PROFILE_STORAGE_KEY)
    }
  }

  function setProfile(value: UserProfile | null) {
    profile.value = value
    if (value) {
      localStorage.setItem(PROFILE_STORAGE_KEY, JSON.stringify(value))
    } else {
      localStorage.removeItem(PROFILE_STORAGE_KEY)
    }
  }

  function logout() {
    setToken('')
    profile.value = null
  }

  return { token, profile, setToken, setProfile, logout }
})
