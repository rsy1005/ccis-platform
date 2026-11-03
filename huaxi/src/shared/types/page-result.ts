export interface PageQuery {
  pageNum: number
  pageSize: number
}

export interface PageData<T> {
  list: T[]
  total: number
}
