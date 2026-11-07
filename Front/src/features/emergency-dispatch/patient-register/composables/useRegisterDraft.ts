import type {
  Push120Payload,
  RegisterChannel,
  RegisterDraft,
  RegisterDraftStatus,
  RegisterForm,
  RegisterGender,
  RegisterResult,
  SceneGender,
  SceneRegistrationPayload,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import {
  clearRegisterDraft,
  isUsingMemoryDraftStore,
  readRegisterDraft,
  writeRegisterDraft,
} from '@/features/emergency-dispatch/patient-register/utils/register-draft-storage'
import { push120Registration, registerScenePatient } from '@/shared/api/registration-api'
import { formatDate } from '@/utils/format-date'

const GENDER_BY_FORM: Record<RegisterGender, SceneGender> = {
  male: 'MALE',
  female: 'FEMALE',
}

/** 表单值映射为现场登记建档接口字段；症状、体征等临床信息不在该接口采集。 */
function toScenePayload(source: RegisterForm): SceneRegistrationPayload {
  const isTemporary = source.patientType === 'temporary'
  const name = source.name.trim()
  const phone = source.phone.trim()

  return {
    name: name || undefined,
    tempNo: isTemporary ? source.temporaryNo || undefined : undefined,
    patientType: isTemporary ? 'TEMP' : 'FORMAL',
    gender: GENDER_BY_FORM[source.gender],
    age: source.age,
    ageUnit: 'YEAR',
    phone: phone || undefined,
    source: 'MANUAL',
    eventId: source.eventId.trim() || undefined,
  }
}

/** 表单值映射为 120 推送接口字段；该接口只接收来源号、任务号与患者基本信息。 */
function toPush120Payload(source: RegisterForm): Push120Payload {
  const name = source.name.trim()
  const extTaskNo = source.extTaskNo.trim()

  return {
    sourceId: source.sourceId.trim(),
    extTaskNo: extTaskNo || undefined,
    name: name || undefined,
    gender: GENDER_BY_FORM[source.gender],
    age: source.age,
  }
}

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
  async function submit(channel: RegisterChannel = 'scene'): Promise<RegisterResult | null> {
    if (syncing.value) {
      return null
    }
    syncing.value = true
    if (channel === 'scene') {
      stampVitalSigns()
    }
    await stageDraft('pending')
    try {
      let submitted: RegisterResult
      if (channel === 'sync') {
        const result = await push120Registration(toPush120Payload(form))
        if (!result.created) {
          ElMessage.info('该 120 记录已登记，返回已有患者信息')
        }
        submitted = {
          patientNo: result.patientNo,
          name: form.name.trim() || `120患者${result.sourceId}`,
        }
      } else {
        const result = await registerScenePatient(toScenePayload(form), form)
        // 服务端重新生成临时编号时，提示用户并同步到表单。
        if (result.tempNoReassigned && result.tempNo) {
          form.temporaryNo = result.tempNo
          ElMessage.warning(`临时编号已被占用，已重新生成：${result.tempNo}`)
        }
        submitted = { patientNo: result.patientNo, name: result.name }
      }
      draft.value = null
      restored.value = false
      try {
        await clearRegisterDraft()
      } catch {
        // 本机存储不可用时只清理内存状态
      }
      hooks.onSubmitted?.(submitted)
      return submitted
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
