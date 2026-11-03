import type {
  RegisterDraft,
  RegisterDraftStatus,
  RegisterForm,
  RegisterResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import {
  clearRegisterDraft,
  isUsingMemoryDraftStore,
  readRegisterDraft,
  writeRegisterDraft,
} from '@/features/emergency-dispatch/patient-register/utils/register-draft-storage'
import { mockRegisterPatient } from '@/mocks/patient-register-mock'
import { formatDate } from '@/utils/format-date'

interface RegisterDraftHooks {
  /** 草稿内容写入表单后触发，视图可在此清理校验提示。 */
  onRestored?: () => void
  /** 提交成功后触发，视图可在此打开成功弹窗。 */
  onSubmitted?: (result: RegisterResult) => void
}

/**
 * 登记草稿的暂存、恢复与提交状态机。
 * 返回响应式对象，便于视图直接使用 draft.status / draft.submit()。
 */
export function useRegisterDraft(form: RegisterForm, hooks: RegisterDraftHooks = {}) {
  const draft = ref<RegisterDraft | null>(null)
  const restored = ref(false)
  const saving = ref(false)
  const syncing = ref(false)

  const status = computed<RegisterDraftStatus | null>(() => {
    if (syncing.value) {
      return 'pending'
    }
    return draft.value?.status ?? null
  })
  const savedAt = computed(() => draft.value?.savedAt ?? '')
  const errorMessage = computed(() => draft.value?.errorMessage ?? '')
  const restorable = computed(() => draft.value !== null && !restored.value)

  function snapshot(): RegisterForm {
    return {
      ...form,
      symptoms: [...form.symptoms],
      vitalSigns: { ...form.vitalSigns },
    }
  }

  /** 先更新内存状态，再尽力写入本机；写失败不阻断提交，失败时表单仍在当前页面。 */
  async function stageDraft(draftStatus: RegisterDraftStatus, message?: string) {
    // IndexedDB 不能克隆 Vue 响应式代理，写入时使用原始普通对象。
    const nextDraft: RegisterDraft = {
      form: snapshot(),
      status: draftStatus,
      savedAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
      errorMessage: message,
    }
    draft.value = nextDraft
    restored.value = true
    try {
      await writeRegisterDraft(nextDraft)
      return true
    } catch {
      return false
    }
  }

  async function loadDraft() {
    try {
      const stored = await readRegisterDraft()
      if (stored && !draft.value) {
        draft.value = stored
        restored.value = false
      }
    } catch {
      // 本机存储不可用时按无草稿处理，不打断录入
    }
  }

  async function save() {
    if (saving.value || syncing.value) {
      return
    }
    saving.value = true
    try {
      const stored = await stageDraft('saved')
      if (stored) {
        ElMessage.success(
          isUsingMemoryDraftStore() ? '资料已暂存，当前页面会话内有效' : '资料已暂存到本机',
        )
      } else {
        draft.value = null
        restored.value = false
        ElMessage.warning('本机存储不可用，资料仅保留在当前页面，请勿关闭页面')
      }
    } finally {
      saving.value = false
    }
  }

  function restore() {
    if (!draft.value) {
      return
    }
    const stored = draft.value.form
    Object.assign(form, {
      ...stored,
      symptoms: [...stored.symptoms],
      vitalSigns: { ...stored.vitalSigns },
    })
    restored.value = true
    hooks.onRestored?.()
  }

  async function discard() {
    draft.value = null
    restored.value = false
    try {
      await clearRegisterDraft()
    } catch {
      // 本机存储不可用时只清理内存状态
    }
  }

  /** 首次提交时补齐生命体征的测量时间与来源；重试不覆盖首次记录。 */
  function stampVitalSigns() {
    const vitalSigns = form.vitalSigns
    const hasVitalSigns = [
      vitalSigns.temperature,
      vitalSigns.heartRate,
      vitalSigns.respiratoryRate,
      vitalSigns.systolicPressure,
      vitalSigns.diastolicPressure,
      vitalSigns.oxygenSaturation,
    ].some((value) => value !== undefined)
    if (!hasVitalSigns) {
      return
    }
    vitalSigns.measuredAt ??= formatDate(new Date(), 'YYYY-MM-DDTHH:mm:ss')
    vitalSigns.source ??= '手工录入'
  }

  /** 提交登记：先落盘为「待同步」，成功清草稿，失败保留输入并置为「失败」。 */
  async function submit(): Promise<RegisterResult | null> {
    if (syncing.value) {
      return null
    }
    syncing.value = true
    stampVitalSigns()
    await stageDraft('pending')
    try {
      const result = await mockRegisterPatient(form)
      draft.value = null
      restored.value = false
      try {
        await clearRegisterDraft()
      } catch {
        // 本机存储不可用时只清理内存状态
      }
      hooks.onSubmitted?.(result)
      return result
    } catch (error) {
      const message =
        error instanceof Error && error.message ? error.message : '同步失败，请稍后重试'
      const stored = await stageDraft('failed', message)
      ElMessage.error(
        stored
          ? `同步失败，${isUsingMemoryDraftStore() ? '资料已保留在当前页面' : '资料已保留在本机'}，可稍后重试`
          : '同步失败，资料仅保留在当前页面，请勿关闭页面',
      )
      return null
    } finally {
      syncing.value = false
    }
  }

  onMounted(() => {
    void loadDraft()
  })

  return reactive({
    status,
    savedAt,
    errorMessage,
    restorable,
    saving,
    syncing,
    save,
    restore,
    discard,
    submit,
  })
}
