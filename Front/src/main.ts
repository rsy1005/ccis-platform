import ElementPlus from 'element-plus'
import { createPinia } from 'pinia'
import { createApp } from 'vue'
import { restoreSession, setupDictionaries } from '@/app/bootstrap'
import router from '@/app/router'
import { clearSession } from '@/app/session'
import { setupVersionWatch } from '@/app/version-watch'
import { permissionDirective } from '@/directives/permission-directive'
import { setUnauthorizedHandler } from '@/utils/request'
import App from './App.vue'
import 'element-plus/dist/index.css'
import '@/app/styles/design-tokens-blue.scss'
import '@/app/styles/global.scss'

let routerReady = false

async function start() {
  const app = createApp(App)
  app.use(createPinia())
  setupDictionaries()
  setUnauthorizedHandler(() => {
    clearSession()
    if (routerReady && router.currentRoute.value.name !== 'login') {
      void router.replace({ name: 'login' })
    }
  })

  await restoreSession()
  setupVersionWatch(router)
  routerReady = true
  app.use(router)
  app.use(ElementPlus)
  app.directive('permission', permissionDirective)
  app.mount('#app')
}

void start()
