import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import VueDevTools from 'vite-plugin-vue-devtools'
import { defineConfig } from 'vitest/config'

/** 本次构建版本号，用于前端比对部署包是否已更新 */
const BUILD_VERSION = Date.now().toString(36)

export default defineConfig({
  plugins: [
    vue(),
    VueDevTools(),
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
        target: 'https://notevenanything.nat100.top',
        changeOrigin: true,
      },
    },
  },
  test: {
    environment: 'node',
    include: ['tests/**/*.spec.ts'],
  },
})
