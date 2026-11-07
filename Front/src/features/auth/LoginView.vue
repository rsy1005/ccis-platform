<!-- 路由 /login · 账号登录页 · 账号密码登录 + 记住账号密码自动回填 + 表单校验与错误提示 -->
<script setup lang="ts">
import type { FormRules } from 'element-plus'
import { reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { applySession } from '@/app/session'
import { useFormValidate } from '@/composables/useFormValidate'
import { useRequest } from '@/composables/useRequest'
import { REMEMBERED_ACCOUNT_KEY } from '@/constants/app'
import { requiredText } from '@/constants/validation'
import { loginApi } from '@/shared/api/auth-api'
import { getErrorMessage, getFieldErrors } from '@/utils/request'
import { safeRedirect } from '@/utils/safe-redirect'

interface LoginForm {
  loginName: string
  password: string
}

/** 本地记住的登录凭据 */
interface RememberedCredentials {
  loginName: string
  password: string
}

/** 读取本地记住的账号密码；兼容旧版仅存账号字符串的格式 */
function readRememberedCredentials(): RememberedCredentials {
  const raw = localStorage.getItem(REMEMBERED_ACCOUNT_KEY)
  if (!raw) {
    return { loginName: '', password: '' }
  }
  try {
    const parsed: unknown = JSON.parse(raw)
    if (parsed && typeof parsed === 'object') {
      const record = parsed as Partial<RememberedCredentials>
      return {
        loginName: typeof record.loginName === 'string' ? record.loginName : '',
        password: typeof record.password === 'string' ? record.password : '',
      }
    }
  } catch {
    // 旧版本只存了账号字符串，按账号回填
    return { loginName: raw, password: '' }
  }
  return { loginName: '', password: '' }
}

/** 保存账号密码；密码为本地明文存储，仅用于本机便捷登录 */
function saveRememberedCredentials(credentials: RememberedCredentials) {
  localStorage.setItem(REMEMBERED_ACCOUNT_KEY, JSON.stringify(credentials))
}

function clearRememberedCredentials() {
  localStorage.removeItem(REMEMBERED_ACCOUNT_KEY)
}

const features = ['实时调度与车辆定位', '远程会诊与音视频会诊室', '预警处置与重症监护']

const route = useRoute()
const router = useRouter()
const remembered = readRememberedCredentials()
const remember = ref(remembered.loginName !== '')
const loginError = ref('')

const form = reactive<LoginForm>({
  loginName: remembered.loginName,
  password: remembered.password,
})

const serverErrors = reactive({
  loginName: '',
  password: '',
})

const rules: FormRules<LoginForm> = {
  loginName: [requiredText('请输入账号')],
  password: [requiredText('请输入密码')],
}

const { formRef, validate } = useFormValidate(rules)
const { loading, execute } = useRequest(loginApi)

watch(
  () => form.loginName,
  () => {
    serverErrors.loginName = ''
    loginError.value = ''
  },
)

watch(
  () => form.password,
  () => {
    serverErrors.password = ''
    loginError.value = ''
  },
)

watch(remember, (checked) => {
  if (!checked) {
    clearRememberedCredentials()
  }
})

async function handleSubmit() {
  if (!formRef.value) {
    return
  }
  const valid = await validate()
  if (!valid) {
    return
  }
  try {
    const result = await execute({ ...form })
    if (remember.value) {
      saveRememberedCredentials({ loginName: form.loginName, password: form.password })
    } else {
      clearRememberedCredentials()
    }
    applySession(result)
    await router.push(safeRedirect(route.query.redirect))
  } catch (error) {
    const fields = getFieldErrors(error)
    serverErrors.loginName = fields.loginName ?? ''
    serverErrors.password = fields.password ?? ''
    if (!serverErrors.loginName && !serverErrors.password) {
      loginError.value = getErrorMessage(error, '登录失败，请稍后重试。')
    }
  }
}
</script>

<template>
  <div class="login-page">
    <section class="brand-panel">
      <div class="brand-content">
        <div class="brand-mark" />
        <p class="brand-eyebrow">SICHUAN UNIVERSITY · WEST CHINA HOSPITAL</p>
        <h1 class="brand-title">华西 · 一体化急救指挥中心</h1>
        <p class="brand-subtitle">县域急救 · 远程会诊 · 重症监护 · 医疗质控 一体化协同</p>
        <ul class="brand-features">
          <li v-for="item in features" :key="item">
            {{ item }}
          </li>
        </ul>
      </div>
    </section>
    <section class="form-panel">
      <div class="login-card">
        <header class="card-header">
          <h2 class="card-title">账号登录</h2>
          <p class="card-desc">请使用医护账号登录指挥中心</p>
        </header>
        <el-form
          ref="formRef"
          class="login-form"
          :model="form"
          :rules="rules"
          label-position="top"
          @submit.prevent="handleSubmit"
        >
          <el-form-item label="账号" prop="loginName" :error="serverErrors.loginName">
            <el-input v-model="form.loginName" placeholder="请输入账号" />
          </el-form-item>
          <el-form-item label="密码" prop="password" :error="serverErrors.password">
            <el-input
              v-model="form.password"
              type="password"
              show-password
              placeholder="请输入密码"
            />
          </el-form-item>
          <div class="form-options">
            <el-checkbox v-model="remember"> 记住我 </el-checkbox>
          </div>
          <p v-if="loginError" class="login-error">
            {{ loginError }}
          </p>
          <el-button
            class="login-submit"
            type="primary"
            native-type="submit"
            :loading="loading"
            :disabled="loading"
          >
            登录
          </el-button>
        </el-form>
      </div>
      <p class="copyright">© 华西 · 一体化急救指挥中心</p>
    </section>
  </div>
</template>

<style scoped lang="scss">
.login-page {
  display: flex;
  height: 100%;
  min-height: 100%;
  background: var(--color-bg-page);
}

.brand-panel {
  position: relative;
  display: flex;
  flex: 58%;
  align-items: center;
  padding: 64px clamp(40px, 7vw, 120px);
  overflow: hidden;
  color: var(--color-text-inverse);
  background: var(--gradient-brand);
}

.brand-panel::after {
  position: absolute;
  right: -180px;
  bottom: -220px;
  width: 640px;
  height: 640px;
  border: 1px solid var(--color-on-brand-tint);
  border-radius: 50%;
  content: '';
}

.brand-content {
  position: relative;
  z-index: 1;
  max-width: 640px;
}

.brand-mark {
  position: relative;
  width: 64px;
  height: 64px;
  margin-bottom: 36px;
  background: var(--color-on-brand-tint);
  border: 1px solid var(--color-on-brand-border);
  border-radius: 16px;
  backdrop-filter: blur(6px);
}

.brand-mark::before,
.brand-mark::after {
  position: absolute;
  top: 50%;
  left: 50%;
  background: var(--color-on-brand);
  border-radius: 2px;
  transform: translate(-50%, -50%);
  content: '';
}

.brand-mark::before {
  width: 28px;
  height: 6px;
}

.brand-mark::after {
  width: 6px;
  height: 28px;
}

.brand-eyebrow {
  margin: 0 0 20px;
  color: var(--color-on-brand-muted);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.2em;
}

.brand-title {
  margin: 0;
  font-size: clamp(32px, 3.6vw, 48px);
  font-weight: 700;
  line-height: 1.28;
}

.brand-subtitle {
  max-width: 34em;
  margin: 24px 0 0;
  color: var(--color-on-brand-soft);
  font-size: 15px;
  line-height: 1.8;
}

.brand-features {
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin: 40px 0 0;
  padding: 0;
  list-style: none;
}

.brand-features li {
  display: flex;
  gap: 12px;
  align-items: center;
  color: var(--color-on-brand-strong);
  font-size: 14px;
}

.brand-features li::before {
  flex: none;
  width: 7px;
  height: 7px;
  background: var(--color-chrome-highlight);
  border-radius: 50%;
  box-shadow: 0 0 0 4px var(--color-chrome-tint-active);
  content: '';
}

.form-panel {
  display: flex;
  flex: 42%;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px clamp(24px, 4vw, 64px);
  background: var(--color-bg-page);
}

.login-card {
  width: 100%;
  max-width: 420px;
  padding: 40px 36px 36px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 20px;
  box-shadow:
    0 24px 64px var(--color-shadow),
    0 2px 8px var(--color-shadow-soft);
}

.card-title {
  margin: 0;
  color: var(--color-text);
  font-size: 26px;
  font-weight: 600;
  line-height: 1.3;
}

.card-desc {
  margin: 10px 0 28px;
  color: var(--color-text-secondary);
  font-size: 14px;
}

.form-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: -4px 0 20px;
}

.login-error {
  margin: 0 0 16px;
  padding: 10px 12px;
  color: var(--color-error);
  font-size: 13px;
  line-height: 1.5;
  background: var(--color-error-bg);
  border-radius: 8px;
}

.login-submit {
  width: 100%;
  height: 46px;
  font-size: 15px;
  font-weight: 500;
  letter-spacing: 0.1em;
  border-radius: 10px;
}

.copyright {
  margin: 32px 0 0;
  color: var(--color-text-placeholder);
  font-size: 12px;
}

.login-form :deep(.el-form-item) {
  margin-bottom: 20px;
}

.login-form :deep(.el-form-item__label) {
  padding-bottom: 8px;
  color: var(--color-text);
  font-size: 14px;
  font-weight: 500;
}

.login-form :deep(.el-input__wrapper) {
  padding: 1px 14px;
  border-radius: 10px;
  box-shadow: 0 0 0 1px var(--color-border-strong) inset;
}

.login-form :deep(.el-input__inner) {
  height: 44px;
  font-size: 14px;
}

.login-form :deep(.el-checkbox__label) {
  color: var(--color-text-secondary);
  font-size: 13px;
}

@media (width <= 900px) {
  .login-page {
    flex-direction: column;
    height: auto;
  }

  .brand-panel {
    flex: none;
    padding: 40px 28px;
  }

  .brand-mark {
    width: 52px;
    height: 52px;
    margin-bottom: 24px;
  }

  .brand-title {
    font-size: 28px;
  }

  .brand-subtitle {
    margin-top: 14px;
    font-size: 14px;
  }

  .brand-features {
    display: none;
  }

  .form-panel {
    flex: auto;
    padding: 36px 20px 48px;
  }

  .login-card {
    padding: 28px 22px 24px;
    border-radius: 16px;
  }

  .card-title {
    font-size: 22px;
  }
}
</style>
