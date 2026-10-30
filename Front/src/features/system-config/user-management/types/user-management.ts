export type UserStatus = 0 | 1

export interface UserRow {
  id: number
  username: string
  name: string
  phone: string
  role: string
  dept: string
  status: UserStatus
  createdAt: string
  lastLoginAt: string | null
}

export interface UserQuery {
  keyword: string
  role: string
  status: UserStatus | '' | null
}

export interface UserCreatePayload {
  username: string
  name: string
  phone: string
  role: string
  dept: string
  password: string
}

export interface UserUpdatePayload {
  name: string
  phone: string
  role: string
  dept: string
}
