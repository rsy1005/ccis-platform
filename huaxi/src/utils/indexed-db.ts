/**
 * 浏览器原生 IndexedDB 的最小键值封装。
 * 结构化业务数据（如登记草稿）只能保存在这里，不写入 localStorage / sessionStorage。
 */

export interface IndexedKeyValueStore {
  read: <T>(key: string) => Promise<T | undefined>
  write: <T>(key: string, value: T) => Promise<void>
  remove: (key: string) => Promise<void>
}

const DATABASE_PREFIX = 'huaxi'

export function isIndexedDbSupported() {
  return typeof indexedDB !== 'undefined'
}

export function openKeyValueStore(
  dbName: string,
  storeName: string,
): Promise<IndexedKeyValueStore> {
  if (!isIndexedDbSupported()) {
    return Promise.reject(new Error('当前浏览器不支持本地离线存储'))
  }
  return new Promise((resolve, reject) => {
    const request = indexedDB.open(`${DATABASE_PREFIX}-${dbName}`, 1)
    request.onupgradeneeded = () => {
      const database = request.result
      if (!database.objectStoreNames.contains(storeName)) {
        database.createObjectStore(storeName)
      }
    }
    request.onerror = () => {
      reject(request.error ?? new Error('本地离线存储初始化失败'))
    }
    request.onsuccess = () => {
      const database = request.result
      database.onversionchange = () => database.close()
      resolve(createKeyValueStore(database, storeName))
    }
  })
}

function createKeyValueStore(database: IDBDatabase, storeName: string): IndexedKeyValueStore {
  function read<T>(key: string) {
    return new Promise<T | undefined>((resolve, reject) => {
      const request = database.transaction(storeName, 'readonly').objectStore(storeName).get(key)
      request.onsuccess = () => {
        resolve(request.result as T | undefined)
      }
      request.onerror = () => {
        reject(request.error ?? new Error('读取本地数据失败'))
      }
    })
  }

  function write<T>(key: string, value: T) {
    return new Promise<void>((resolve, reject) => {
      const transaction = database.transaction(storeName, 'readwrite')
      transaction.objectStore(storeName).put(value, key)
      transaction.oncomplete = () => {
        resolve()
      }
      transaction.onerror = () => {
        reject(transaction.error ?? new Error('写入本地数据失败'))
      }
      transaction.onabort = () => {
        reject(transaction.error ?? new Error('写入本地数据被中止'))
      }
    })
  }

  function remove(key: string) {
    return new Promise<void>((resolve, reject) => {
      const transaction = database.transaction(storeName, 'readwrite')
      transaction.objectStore(storeName).delete(key)
      transaction.oncomplete = () => {
        resolve()
      }
      transaction.onerror = () => {
        reject(transaction.error ?? new Error('删除本地数据失败'))
      }
      transaction.onabort = () => {
        reject(transaction.error ?? new Error('删除本地数据被中止'))
      }
    })
  }

  return { read, write, remove }
}
