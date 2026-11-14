import process from 'node:process'
import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { loadEnv } from 'vite'
import { defineConfig } from 'vitest/config'

/** 本次构建版本号，用于前端比对部署包是否已更新 */
const BUILD_VERSION = Date.now().toString(36)

export default defineConfig(({ mode }) => {
  // 开发代理目标：默认指向联调服务器；本机联调时在 .env.local 里
  // 配 VITE_API_PROXY_TARGET=http://localhost:8000 即可切到本地后端
  const env = loadEnv(mode, process.cwd(), '')
  const apiProxyTarget = env.VITE_API_PROXY_TARGET || 'http://47.108.175.101:8697'

  return {
    plugins: [
      vue(),
      {
        name: 'app-version-manifest',
        apply: 'build',

        generateBundle() {
          this.emitFile({
            type: 'asset',
            fileName: 'version.json',
            source: JSON.stringify({ version: BUILD_VERSION }),
          })
        },
      },
    ],
    define: {
      __APP_VERSION__: JSON.stringify(BUILD_VERSION),
    },
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      port: 5173,
      proxy: {
        '/api': {
          target: apiProxyTarget,
          changeOrigin: true,
        },
      },
    },
    test: {
      environment: 'node',
      include: ['tests/**/*.spec.ts'],
    },
  }
})
