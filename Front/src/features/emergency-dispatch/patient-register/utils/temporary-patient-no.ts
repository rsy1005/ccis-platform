import { formatDate } from '@/utils/format-date'
import { TEMPORARY_PATIENT_NO_PREFIX } from '@/utils/patient-no'

let sequence = 0

/**
 * 生成临时患者编号：演示环境用「日期 + 本机自增序号」保证当次会话内不重复。
 * 正式环境应改为调用服务端发号接口，避免多端冲突。
 */
export function createTemporaryPatientNo(): string {
  sequence += 1
  return `${TEMPORARY_PATIENT_NO_PREFIX}${formatDate(new Date(), 'YYYYMMDD')}-${String(sequence).padStart(3, '0')}`
}
