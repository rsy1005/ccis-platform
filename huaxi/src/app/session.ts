import type { UserProfile } from '@/shared/types/user-profile'
import { usePermissionStore } from '@/stores/permission-store'
import { useUserStore } from '@/stores/user-store'

export interface SessionPayload {
  token?: string
  profile: UserProfile
  permissions: string[]
}

export function applySession(result: SessionPayload) {
  const userStore = useUserStore()
  if (result.token) {
    userStore.setToken(result.token)
  }
  userStore.setProfile(result.profile)
  usePermissionStore().setCodes(result.permissions)
}

export function clearSession() {
  useUserStore().logout()
  usePermissionStore().reset()
}
