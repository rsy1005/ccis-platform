import type { PatientAssociationRecord } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import { reactive } from 'vue'
import { useUserStore } from '@/stores/user-store'
import { formatDate } from '@/utils/format-date'

interface PatientAssociationState {
  /** 当前关联的正式患者 */
  current: PatientRow | null
  /** 关联与更正记录，按操作时间倒序 */
  records: PatientAssociationRecord[]
}

/** 页面会话内保留关联状态与记录，刷新后重置。 */
const states = reactive(new Map<number, PatientAssociationState>())
const EMPTY_RECORDS: PatientAssociationRecord[] = []
let recordSequence = 0

function stateOf(patientId: number) {
  let state = states.get(patientId)
  if (!state) {
    state = { current: null, records: [] }
    states.set(patientId, state)
  }
  return state
}

/**
 * 患者身份关联：首次关联与后续更正共用一条记录链，
 * 每次操作都保留临时身份、关联前后正式身份、操作人与时间。
 */
export function usePatientAssociation() {
  const user = useUserStore()

  function currentOf(patientId: number) {
    return states.get(patientId)?.current ?? null
  }

  function recordsOf(patientId: number) {
    return states.get(patientId)?.records ?? EMPTY_RECORDS
  }

  function link(
    patientId: number,
    temporaryPatient: PatientRow,
    formalPatient: PatientRow,
    reason = '',
  ) {
    const state = stateOf(patientId)
    const before = state.current
    recordSequence += 1
    state.records.unshift({
      id: `association-${patientId}-${recordSequence}`,
      patientId,
      action: before ? 'correct' : 'associate',
      temporaryPatient: { ...temporaryPatient },
      before: before ? { ...before } : null,
      after: { ...formalPatient },
      reason: reason.trim(),
      operatorName: user.profile?.name ?? '未知用户',
      operatedAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
    })
    state.current = { ...formalPatient }
  }

  return { currentOf, recordsOf, link }
}
