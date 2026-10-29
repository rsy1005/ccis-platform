<script setup lang="ts">
import type { FormItemRule, FormRules } from 'element-plus'
import type {
  ChannelOption,
  RegisterChannel,
  RegisterForm,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { Location, Microphone, PhoneFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useFormValidate } from '@/composables/useFormValidate'
import { requiredText } from '@/constants/validation'
import EventCreateDialog from '@/features/emergency-dispatch/event-list/components/EventCreateDialog.vue'
import { mockRegisterPatient, mockVoiceRecognize } from '@/mocks/patient-register-mock'

const CHANNEL_OPTIONS: ChannelOption[] = [
  { value: 'scene', label: '现场登记', icon: Location },
  { value: 'sync', label: '120 同步接入', icon: PhoneFilled },
]

const CHANNEL_HASH: Record<RegisterChannel, string> = {
  scene: '#scene',
  sync: '#sync',
}

const SYMPTOM_OPTIONS = [
  '胸痛',
  '呼吸困难',
  '腹痛',
  '外伤',
  '发热',
  '呕吐',
  '意识障碍',
  '肢体无力',
  '抽搐',
  '无明显不适',
]

const PROCESS_STEPS = [
  '现场 / 120 通话登记',
  '通话结束后同步',
  '短信会诊链接',
  '院前远程会诊',
  '当地处置 / 转诊交接',
]

const optionalMobileRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule, value: string, callback) => {
    if (!value || /^1\d{10}$/.test(value)) {
      callback()
      return
    }
    callback(new Error('手机号码格式不正确'))
  },
}

const rules: FormRules<RegisterForm> = {
  organizationName: [requiredText('请输入登记机构')],
  name: [requiredText('请输入患者姓名或临时标识')],
  phone: [optionalMobileRule],
}

const route = useRoute()
const router = useRouter()
const { formRef, validate } = useFormValidate<RegisterForm>(rules)

const activeChannel = ref<RegisterChannel>(route.hash === CHANNEL_HASH.sync ? 'sync' : 'scene')
const voiceLoading = ref(false)
const submitting = ref(false)
const createVisible = ref(false)
const form = reactive<RegisterForm>({
  organizationName: '威远县人民医院',
  departmentName: '',
  name: '',
  gender: 'male',
  age: undefined,
  phone: '',
  symptoms: [],
  note: '',
})

watch(
  () => route.hash,
  (hash) => {
    activeChannel.value = hash === CHANNEL_HASH.sync ? 'sync' : 'scene'
  },
)

function selectChannel(value: RegisterChannel) {
  activeChannel.value = value
  const hash = CHANNEL_HASH[value]
  if (route.hash !== hash) {
    void router.replace({ hash })
  }
}

function handleVoiceStart() {
  ElMessage.info('语音听写为演示功能，可点击「演示短语」查看识别效果。')
}

async function handleVoiceDemo() {
  if (voiceLoading.value) {
    return
  }
  voiceLoading.value = true
  try {
    Object.assign(form, await mockVoiceRecognize())
    formRef.value?.clearValidate()
  } finally {
    voiceLoading.value = false
  }
}

function handleGenderChange(value: string | number | boolean | undefined) {
  form.gender = value === 'female' ? 'female' : 'male'
}

function handleSymptomsChange(values: (string | number | boolean)[]) {
  form.symptoms = values.map((value) => String(value))
}

function handleIdRecognize() {
  ElMessage.info('证件识别为演示功能。')
}

function handleCreateEvent() {
  createVisible.value = true
}

function handleEventCreated() {
  ElMessage.success('新增急救事件成功（演示）')
}

async function handleSubmit() {
  if (submitting.value) {
    return
  }
  const valid = await validate()
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    const result = await mockRegisterPatient(form)
    ElMessage.success(`患者 ${result.name} 登记成功，编号 ${result.patientNo}`)
    await router.push({ name: 'patients' })
  } finally {
    submitting.value = false
  }
}

function handleCancel() {
  void router.push({ name: 'patients' })
}
</script>

<template>
  <section class="feature-page register-page">
    <header class="register-page__head">
      <h1 class="register-page__title">患者登记</h1>
      <p class="register-page__subtitle">现场 / 120 同步接入 · 快速建档</p>
    </header>

    <div class="register-page__body">
      <div class="register-main">
        <div class="channel-switch" role="group" aria-label="选择登记方式">
          <button
            v-for="item in CHANNEL_OPTIONS"
            :key="item.value"
            type="button"
            class="channel-card"
            :class="{ 'is-active': activeChannel === item.value }"
            :aria-pressed="activeChannel === item.value"
            @click="selectChannel(item.value)"
          >
            <el-icon class="channel-card__icon"><component :is="item.icon" /></el-icon>
            <span>{{ item.label }}</span>
          </button>
        </div>

        <div class="voice-banner">
          <span class="voice-banner__icon">
            <el-icon><Microphone /></el-icon>
          </span>
          <div class="voice-banner__text">
            <p class="voice-banner__title">智能语音登记</p>
            <p class="voice-banner__desc">
              支持现场口述，自动识别姓名、性别、年龄、电话与症状关键词。
            </p>
          </div>
          <div class="voice-banner__actions">
            <el-button @click="handleVoiceStart">开始听写</el-button>
            <el-button :loading="voiceLoading" @click="handleVoiceDemo">演示短语</el-button>
          </div>
        </div>

        <el-form
          ref="formRef"
          class="register-form"
          :model="form"
          :rules="rules"
          label-position="top"
          size="large"
        >
          <div class="form-grid">
            <el-form-item label="登记机构" prop="organizationName">
              <el-input v-model="form.organizationName" placeholder="请输入登记机构" clearable>
                <template #suffix>
                  <el-icon class="field-mic"><Microphone /></el-icon>
                </template>
              </el-input>
            </el-form-item>
            <el-form-item label="所属科室 / 工作单元" prop="departmentName">
              <el-input v-model="form.departmentName" placeholder="如 急诊科" clearable>
                <template #suffix>
                  <el-icon class="field-mic"><Microphone /></el-icon>
                </template>
              </el-input>
            </el-form-item>
            <el-form-item label="患者姓名 / 临时标识" prop="name">
              <el-input v-model="form.name" placeholder="姓名或临时编号" clearable>
                <template #suffix>
                  <el-icon class="field-mic"><Microphone /></el-icon>
                </template>
              </el-input>
            </el-form-item>
            <el-form-item label="性别" prop="gender">
              <el-radio-group :model-value="form.gender" @update:model-value="handleGenderChange">
                <el-radio value="male">男</el-radio>
                <el-radio value="female">女</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-form-item label="年龄" prop="age">
              <el-input-number
                v-model="form.age"
                class="form-field"
                :min="0"
                :max="150"
                controls-position="right"
                placeholder="请输入年龄"
              />
            </el-form-item>
            <el-form-item label="联系手机" prop="phone">
              <el-input v-model="form.phone" maxlength="11" placeholder="11 位手机号" clearable>
                <template #suffix>
                  <el-icon class="field-mic"><Microphone /></el-icon>
                </template>
              </el-input>
            </el-form-item>
          </div>

          <section class="field-section">
            <h2 class="field-section__title">现场情况</h2>
            <el-checkbox-group
              :model-value="form.symptoms"
              class="symptom-list"
              @update:model-value="handleSymptomsChange"
            >
              <el-checkbox v-for="item in SYMPTOM_OPTIONS" :key="item" :value="item">
                {{ item }}
              </el-checkbox>
            </el-checkbox-group>
          </section>

          <section class="field-section">
            <h2 class="field-section__title">情况补充</h2>
            <el-input
              v-model="form.note"
              type="textarea"
              :rows="5"
              resize="none"
              placeholder="病史、发病时间、已采取措施等"
            />
          </section>
        </el-form>

        <footer class="register-footer">
          <el-button size="large" @click="handleCancel">取消</el-button>
          <el-button type="primary" size="large" :loading="submitting" @click="handleSubmit">
            保存患者信息
          </el-button>
        </footer>
      </div>

      <aside class="register-aside">
        <div class="aside-actions">
          <el-button size="large" @click="handleIdRecognize">证件识别</el-button>
          <el-button type="primary" plain size="large" @click="handleCreateEvent">
            创建事件
          </el-button>
        </div>

        <section class="process-card">
          <h2 class="process-card__title">院前接入流程</h2>
          <ol class="process-list">
            <li v-for="(step, index) in PROCESS_STEPS" :key="step" class="process-list__item">
              <span class="process-list__index">{{ index + 1 }}</span>
              <span>{{ step }}</span>
            </li>
          </ol>
          <p class="process-card__note">
            院外服务定位：登记后可在会诊队列中关联患者；现场工作台可继续补录体征与附件。
          </p>
        </section>
      </aside>
    </div>

    <EventCreateDialog v-model="createVisible" @created="handleEventCreated" />
  </section>
</template>

<style scoped lang="scss">
.register-page__head {
  margin-bottom: var(--spacing-lg);
}

.register-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.register-page__subtitle {
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.register-page__body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 360px;
  gap: 18px;
  align-items: start;
}

.register-main {
  min-width: 0;
}

.channel-switch {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-lg);
}

.channel-card {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 58px;
  padding: 0 20px;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text-secondary);
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border-strong);
  border-radius: var(--border-radius-lg);
  transition:
    color 0.18s ease,
    border-color 0.18s ease,
    background-color 0.18s ease;
}

.channel-card:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.channel-card.is-active {
  color: var(--color-primary);
  background: var(--color-primary-subtle);
  border-color: var(--color-primary);
  box-shadow: 0 0 0 1px var(--color-primary) inset;
}

.channel-card__icon {
  font-size: 20px;
}

.voice-banner {
  display: flex;
  align-items: center;
  gap: var(--spacing-lg);
  padding: 18px 20px;
  margin-top: var(--spacing-lg);
  background: var(--color-bg-active);
  border-radius: var(--border-radius-lg);
}

.voice-banner__icon {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  font-size: 24px;
  color: var(--color-primary);
  background: var(--color-bg-container);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-sm);
}

.voice-banner__text {
  min-width: 0;
}

.voice-banner__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.voice-banner__desc {
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.voice-banner__actions {
  display: flex;
  flex: none;
  gap: var(--spacing-md);
  margin-left: auto;
}

.register-form {
  margin-top: var(--spacing-xl);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px var(--spacing-xl);
}

.form-grid :deep(.el-form-item) {
  margin-bottom: 0;
}

.register-form :deep(.el-form-item__label) {
  padding-bottom: var(--spacing-sm);
  font-size: var(--font-size-base);
  font-weight: 500;
  line-height: 1.4;
  color: var(--color-text);
}

.register-form :deep(.el-input__wrapper) {
  min-height: 42px;
  border-radius: var(--border-radius-base);
  box-shadow: 0 0 0 1px var(--color-border-strong) inset;
}

.register-form :deep(.el-input__wrapper.is-focus) {
  box-shadow: 0 0 0 1px var(--color-primary) inset;
}

.register-form :deep(.el-input-number) {
  width: 100%;
}

.register-form :deep(.el-textarea__inner) {
  padding: 12px 14px;
  font-size: var(--font-size-base);
  line-height: 1.7;
  border-radius: var(--border-radius-base);
  box-shadow: 0 0 0 1px var(--color-border-strong) inset;
}

.register-form :deep(.el-radio) {
  height: 42px;
  margin-right: 32px;
}

.register-form :deep(.el-radio__label) {
  font-size: var(--font-size-base);
}

.field-mic {
  font-size: 16px;
  color: var(--color-text-placeholder);
}

.field-section {
  margin-top: var(--spacing-xl);
}

.field-section__title {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.symptom-list {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm) 28px;
}

.symptom-list :deep(.el-checkbox) {
  height: 24px;
  margin-right: 0;
}

.symptom-list :deep(.el-checkbox__label) {
  font-size: var(--font-size-base);
  color: var(--color-text);
}

.register-footer {
  display: flex;
  justify-content: flex-end;
  gap: var(--spacing-md);
  padding-top: var(--spacing-lg);
  margin-top: var(--spacing-xl);
  border-top: 1px solid var(--color-border);
}

.register-footer :deep(.el-button + .el-button) {
  margin-left: 0;
}

.register-aside {
  min-width: 0;
}

.aside-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.aside-actions :deep(.el-button + .el-button) {
  margin-left: 0;
}

.process-card {
  padding: var(--spacing-xl);
  margin-top: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.process-card__title {
  margin: 0 0 var(--spacing-lg);
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.process-list {
  display: flex;
  flex-direction: column;
  gap: 18px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.process-list__item {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text);
}

.process-list__index {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-radius: 50%;
}

.process-card__note {
  padding-top: var(--spacing-lg);
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--color-text-secondary);
  border-top: 1px solid var(--color-border);
}

@media (width <= 1280px) {
  .register-page__body {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (width <= 900px) {
  .form-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .voice-banner {
    flex-wrap: wrap;
  }

  .voice-banner__actions {
    margin-left: 0;
  }
}
</style>
