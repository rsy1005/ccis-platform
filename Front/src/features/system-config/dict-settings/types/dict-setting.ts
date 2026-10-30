export interface DictTypeRow {
  id: string
  code: string
  name: string
  remark: string
  itemCount: number
}

export interface DictItemRow {
  id: number
  label: string
  value: string | number
  color: string
  sort: number
  enabled: boolean
  remark?: string
}

export interface DictItemPayload {
  id?: number
  label: string
  value: string | number
  color: string
  sort: number
  enabled: boolean
  remark?: string
}
