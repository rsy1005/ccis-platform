<script setup lang="ts">
import type {
  RegisterChannel,
  RegisterResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { Microphone } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import EventCreateDialog from '@/features/emergency-dispatch/event-list/components/EventCreateDialog.vue'
import ConsultationInviteDialog from '@/features/emergency-dispatch/patient-register/components/ConsultationInviteDialog.vue'
import IdScanDialog from '@/features/emergency-dispatch/patient-register/components/IdScanDialog.vue'
import MockOfflineSwitch from '@/features/emergency-dispatch/patient-register/components/MockOfflineSwitch.vue'
import PatientVitalSignsForm from '@/features/emergency-dispatch/patient-register/components/PatientVitalSignsForm.vue'
import RegisterDraftBanner from '@/features/emergency-dispatch/patient-register/components/RegisterDraftBanner.vue'
import RegisterProcessAside from '@/features/emergency-dispatch/patient-register/components/RegisterProcessAside.vue'
import RegisterSuccessDialog from '@/features/emergency-dispatch/patient-register/components/RegisterSuccessDialog.vue'
import { useRegisterDraft } from '@/features/emergency-dispatch/patient-register/composables/useRegisterDraft'
import { useRegisterForm } from '@/features/emergency-dispatch/patient-register/composables/useRegisterForm'
import {
  CHANNEL_HASH,
  CHANNEL_OPTIONS,
  REGISTER_RULES,
  SYMPTOM_OPTIONS,
} from '@/features/emergency-dispatch/patient-register/constants/register-options'
import { getErrorMessage } from '@/utils/request'

const route = useRoute()
const router = useRouter()

// ---- 视图状态：登记渠道与弹窗 ----
const activeChannel = ref<RegisterChannel>(route.hash === CHANNEL_HASH.sync ? 'sync' : 'scene')
const createVisible = ref(false)
const successVisible = ref(false)
const inviteVisible = ref(false)
const idScanVisible = ref(false)
const registerResult = ref<RegisterResult | null>(null)

// ---- 函数层：表单状态与字段处理（useRegisterForm）----
const registerForm = useRegisterForm()
const {
  form,
  voiceLoading,
  handlePatientTypeChange,
  handleGenderChange,
  handleSymptomsChange,
  handleVoiceStart,
  handleVoiceDemo,
} = registerForm

// ---- 数据层：草稿暂存与提交（useRegisterDraft）----
const draft = useRegisterDraft(form, {
  onRestored: () => registerForm.clearValidate(),
  onSubmitted: (result) => {
    registerResult.value = result
    successVisible.value = true
  },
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

function handleIdRecognize() {
  idScanVisible.value = true
}

async function handleIdScanned() {
  idScanVisible.value = false
  try {
    await registerForm.applyIdScan()
    ElMessage.success('证件识别成功')
  } catch (error) {
    ElMessage.error(getErrorMessage(error, '证件识别失败，请重试。'))
  }
}

function handleCreateEvent() {
  createVisible.value = true
}

function handleEventCreated() {
  ElMessage.success('新增急救事件成功（演示）')
}

function handleInvite() {
  successVisible.value = false
  inviteVisible.value = true
}

function handleFinish() {
  void router.push({ name: 'patients' })
}

function handleInviteClosed() {
  void router.push({ name: 'patients' })
}

async function handleSubmit() {
  if (draft.syncing) {
    return
  }
  if (await registerForm.validate()) {
    await draft.submit()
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
            <MockOfflineSwitch />
            <el-button @click="handleVoiceStart">开始听写</el-button>
            <el-button :loading="voiceLoading" @click="handleVoiceDemo">演示短语</el-button>
          </div>
        </div>

        <RegisterDraftBanner
          v-if="draft.status"
          :status="draft.status"
          :saved-at="draft.savedAt"
          :error-message="draft.errorMessage"
          :restorable="draft.restorable"
          :syncing="draft.syncing"
          @restore="draft.restore"
          @discard="draft.discard"
          @retry="handleSubmit"
        />

        <el-form
          :ref="registerForm.formRef"
          class="register-form"
          :model="form"
          :rules="REGISTER_RULES"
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
            <el-form-item label="患者类型" prop="patientType">
              <el-radio-group
                :model-value="form.patientType"
                @update:model-value="handlePatientTypeChange"
              >
                <el-radio value="named">普通患者</el-radio>
                <el-radio value="temporary">临时患者</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-form-item v-if="form.patientType === 'named'" label="患者姓名" prop="name">
              <el-input v-model="form.name" placeholder="请输入患者姓名" clearable>
                <template #suffix>
                  <el-icon class="field-mic"><Microphone /></el-icon>
                </template>
              </el-input>
            </el-form-item>
            <el-form-item v-else label="临时编号">
              <el-input :model-value="form.temporaryNo" readonly>
                <template #suffix>
                  <span class="field-hint">系统生成</span>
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

          <PatientVitalSignsForm v-model="form.vitalSigns" />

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
          <el-button size="large" :loading="draft.saving" @click="draft.save">暂存</el-button>
          <el-button type="primary" size="large" :loading="draft.syncing" @click="handleSubmit">
            保存患者信息
          </el-button>
        </footer>
      </div>

      <RegisterProcessAside @id-recognize="handleIdRecognize" @create-event="handleCreateEvent" />
    </div>

    <EventCreateDialog v-model="createVisible" @created="handleEventCreated" />
    <IdScanDialog v-model="idScanVisible" @finished="handleIdScanned" />
    <RegisterSuccessDialog
      v-model="successVisible"
      :patient-name="registerResult?.name ?? ''"
      :patient-no="registerResult?.patientNo ?? ''"
      @invite="handleInvite"
      @finish="handleFinish"
    />
    <ConsultationInviteDialog
      v-model="inviteVisible"
      :patient-name="registerResult?.name ?? ''"
      :patient-no="registerResult?.patientNo ?? ''"
      :default-phone="form.phone"
      @closed="handleInviteClosed"
    />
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

.field-hint {
  font-size: var(--font-size-sm);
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
