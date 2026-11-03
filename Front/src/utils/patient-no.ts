/** 临时患者编号前缀；正式患者编号以 PAT- 开头。 */
export const TEMPORARY_PATIENT_NO_PREFIX = 'TMP-'

/** 临时患者（身份待确认）编号判断。 */
export function isTemporaryPatientNo(patientNo: string) {
  return patientNo.startsWith(TEMPORARY_PATIENT_NO_PREFIX)
}
