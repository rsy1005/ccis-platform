<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  EventDetail,
  EventDetailStatus,
} from '@/features/emergency-dispatch/event-list/types/event'
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type { ConsultationCreateSource, ConsultationDoctor, ConsultationQuickCreateResult } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type { ConsultationForm } from '@/shared/api/consultation-api'
import { ArrowLeft, Clock } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { requiredSelect, requiredText } from '@/constants/validation'
import { fetchAmbulanceDetail } from '@/shared/api/ambulance-api'
import {
  createConsultation,
  fetchConsultationByVehicle,
  fetchConsultationDoctorsByName,
} from '@/shared/api/consultation-api'
import { fetchEventDetail } from '@/shared/api/event-api'
import { fetchPatientByEventNo, fetchPatientById } from '@/shared/api/patient-api'
import { useUserStore } from '@/stores/user-store'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'
import ConsultationQuickLaunch from './components/ConsultationQuickLaunch.vue'

const router = useRouter()
const route = useRoute()
const userStore = useUserStore()

/** 事件状态 → 中文（车辆发起时的会诊来源展示） */
const EVENT_STATUS_LABELS: Record<EventDetailStatus, string> = {
  ACCEPTED: '接警',
  DISPATCHED: '出车',
  ON_SCENE: '到场',
  TRANSPORTING: '转运',
  ARRIVED: '到院',
  CLOSED: '关闭',
}

const EMPTY_FORM: ConsultationForm = {
  patientName: '',
  patientNo: '',
  gender: 'male',
  age: undefined,
  chiefComplaint: '',
  organizationName: '',
  departmentName: '',
  targetHospitalName: '',
  targetDepartmentName: '',
  doctorName: '',
  note: '',
  appointmentTime: '',
}

const rules: FormRules<ConsultationForm> = {
  patientName: [requiredText('请输入患者姓名')],
  gender: [requiredSelect('请选择性别')],
  age: [requiredSelect('请输入年龄')],
  chiefComplaint: [requiredText('请输入主诉')],
  targetHospitalName: [requiredSelect('请选择目标医院')],
  targetDepartmentName: [requiredSelect('请选择目标科室')],
}

const formRef = ref<FormInstance>()

function queryText(key: string) {
  const value = route.query[key]
  return typeof value === 'string' ? value : ''
}

/** 读取 query 中的正整数 id，缺省或非法时返回 null。 */
function queryNumber(key: string) {
  const value = Number(queryText(key))
  return Number.isInteger(value) && value > 0 ? value : null
}

/** 救护车一键模式：只选专家，患者/事件由后端按车辆补全，页面不再加载核对信息。 */
const quickMode = route.query.quick === '1'

const queryAge = queryText('age')
const form = ref<ConsultationForm>({
  ...EMPTY_FORM,
  organizationName: userStore.profile?.hospitalName ?? '威远县人民医院',
  departmentName: userStore.profile?.departmentName ?? '',
  patientName: queryText('name'),
  patientNo: queryText('patientNo'),
  gender: route.query.gender === 'female' ? 'female' : 'male',
  age: queryAge ? Number(queryAge) : undefined,
  chiefComplaint: queryText('chiefComplaint'),
})
const doctorOptions = ref<ConsultationDoctor[]>([])
/** 医生目录（全量加载一次）：目标医院/科室下拉选项的数据源 */
const doctorDirectory = ref<ConsultationDoctor[]>([])
const submitting = ref(false)

/** 发起会诊时带入的来源：车辆 / 救治事件 / 患者，用于页面内核对与复用会诊。 */
const originVehicleId = queryNumber('vehicleId')
const originEventId = queryNumber('eventId')
const originPatientId = queryNumber('patientId')
const originVehicle = ref<AmbulanceRow | null>(null)
const originEvent = ref<EventDetail | null>(null)
const originPatient = ref<PatientRow | null>(null)
const originLoading = ref(false)
const originError = ref('')

const originHint = computed(() => {
  if (originVehicle.value) {
    return '已带入当前车辆与救治事件，请核对患者后发起'
  }
  if (originPatient.value) {
    return '已带入所选患者信息，请核对后发起'
  }
  return ''
})

onMounted(() => {
  if (quickMode) {
    return
  }
  void loadDoctors()
  void loadDoctorDirectory()
  void loadOrigin()
})

/** 全量加载医生目录，用于目标医院/科室下拉选项（接口就绪后可改为机构科室树接口）。 */
async function loadDoctorDirectory() {
  const page = await fetchConsultationDoctorsByName()
  doctorDirectory.value = page.list
}

/** 目标医院选项：医生目录内按机构名去重 */
const targetHospitalOptions = computed(() => {
  const names = new Set<string>()
  for (const doctor of doctorDirectory.value) {
    if (doctor.orgName) {
      names.add(doctor.orgName)
    }
  }
  return [...names]
})

/** 目标科室选项：已选医院时仅取该院科室，未选时展示全部 */
const targetDepartmentOptions = computed(() => {
  const names = new Set<string>()
  for (const doctor of doctorDirectory.value) {
    if (!doctor.deptName) {
      continue
    }
    if (form.value.targetHospitalName && doctor.orgName !== form.value.targetHospitalName) {
      continue
    }
    names.add(doctor.deptName)
  }
  return [...names]
})

/** 切换目标医院后，原科室不属于该院时清空，避免出现目录外的孤儿值 */
watch(
  () => form.value.targetHospitalName,
  () => {
    if (
      form.value.targetDepartmentName &&
      !targetDepartmentOptions.value.includes(form.value.targetDepartmentName)
    ) {
      form.value.targetDepartmentName = ''
    }
  },
)

/** 表单目标医院/科室变化后重新拉可呼医生（级联过滤）。 */
watch(
  () => [form.value.targetHospitalName, form.value.targetDepartmentName],
  () => {
    void loadDoctors()
  },
)

async function loadDoctors() {
  const { targetHospitalName, targetDepartmentName } = form.value
  const page = await fetchConsultationDoctorsByName(
    targetHospitalName || undefined,
    targetDepartmentName || undefined,
  )
  doctorOptions.value = page.list
}

/** 按来源带入患者：车辆发起优先，其次是患者选择。 */
async function loadOrigin() {
  if (originVehicleId !== null) {
    await loadVehicleOrigin()
    return
  }
  if (originPatientId !== null) {
    await loadPatientOrigin()
  }
}

/** 带入当前车辆与救治事件；已有进行中的会诊时直接进入同一条。 */
async function loadVehicleOrigin() {
  if (originVehicleId === null) {
    return
  }
  originLoading.value = true
  try {
    const [vehicle, existing] = await Promise.all([
      fetchAmbulanceDetail(originVehicleId),
      fetchConsultationByVehicle(originVehicleId, originEventId),
    ])
    originVehicle.value = vehicle
    if (vehicle.hospitalName) {
      form.value.organizationName = vehicle.hospitalName
    }
    if (existing && (existing.status === 'PENDING' || existing.status === 'ONGOING')) {
      ElMessage.info(`该车辆已有会诊 ${existing.consultationNo}，正在进入`)
      await router.replace({ name: 'consultation-room', params: { id: String(existing.id) } })
      return
    }
    if (originEventId === null) {
      return
    }
    const event = await fetchEventDetail(originEventId)
    const patient = await fetchPatientByEventNo(event.eventNo)
    originEvent.value = event
    originPatient.value = patient
    applyOrigin(event, patient)
  } catch (error) {
    originError.value = error instanceof Error ? error.message : '未能带入车辆信息，请稍后重试'
  } finally {
    originLoading.value = false
  }
}

/** 事件已登记的患者优先，缺失时回落到该事件关联的患者档案。 */
function applyOrigin(event: EventDetail, patient: PatientRow | null) {
  form.value.patientName = event.patient?.name ?? patient?.name ?? ''
  form.value.patientNo = event.patient?.patientNo ?? patient?.patientNo ?? ''
  form.value.chiefComplaint = event.chiefComplaint
  if (patient) {
    form.value.gender = patient.gender
    form.value.age = patient.age
  }
}

/** 带入所选患者档案，与车辆发起共用同一张核对卡片。 */
async function loadPatientOrigin() {
  if (originPatientId === null) {
    return
  }
  originLoading.value = true
  try {
    const patient = await fetchPatientById(originPatientId)
    if (!patient) {
      originError.value = '未找到所选患者，可能已被删除'
      return
    }
    originPatient.value = patient
    form.value.patientName = patient.name
    form.value.patientNo = patient.patientNo
    form.value.gender = patient.gender
    form.value.age = patient.age
    form.value.chiefComplaint = patient.chiefComplaint
  } catch (error) {
    originError.value = error instanceof Error ? error.message : '未能带入患者信息，请稍后重试'
  } finally {
    originLoading.value = false
  }
}

function goBack() {
  router.back()
}

/** 一键发起成功：后端已保证同车复用，直接进入会诊室；音视频未就绪时给出提示。 */
async function handleQuickCreated(result: ConsultationQuickCreateResult) {
  if (result.reused) {
    ElMessage.info(`本车已有进行中会诊 ${result.consultNo}，已为你进入`)
  } else {
    ElMessage.success('会诊已发起')
  }
  if (!result.ownerJoinUrl) {
    ElMessage.warning('音视频未就绪，可稍后在会诊详情重试入会')
  }
  await router.replace({ name: 'consultation-room', params: { id: result.id } })
}

async function handleSubmit() {
  if (!formRef.value || submitting.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    // 从 form.doctorName 反查 targetDoctorId
    const matchedDoctor = doctorOptions.value.find((d) => d.name === form.value.doctorName)
    const matchedOrg = matchedDoctor?.orgName === form.value.targetHospitalName ? matchedDoctor : undefined
    const targetOrgId = matchedOrg?.orgId
    const targetDeptId = matchedOrg?.deptId

    // 决定 source 枚举：有 vehicleId → AMBULANCE；无 vehicleId 有 eventId → EMERGENCY；否则 HOSPITAL
    const source: ConsultationCreateSource =
      originVehicleId !== null ? 'AMBULANCE' : originEventId !== null ? 'EMERGENCY' : 'HOSPITAL'

    const created = await createConsultation({
      source,
      patientId: originPatientId != null ? String(originPatientId) : undefined,
      eventId: originEventId != null ? String(originEventId) : undefined,
      vehicleId: originVehicleId != null ? String(originVehicleId) : undefined,
      title: form.value.chiefComplaint,
      targetOrgId,
      targetDeptId,
      targetDoctorId: matchedDoctor?.userId,
      remark: form.value.note,
      // 演练环境：带旧 vehicleId/eventId 让 mock 层做幂等复用
      originVehicleId,
      originEventId,
    })

    // 优先跳房主一次性入会链接（60 秒有效），退到常规路由
    const target = created.ownerJoinUrl
      ? { name: 'consultation-room', params: { id: created.id } }
      : { name: 'consultation-room', params: { id: created.id } }
    // 带来源进入时创建页只是过渡页，替换掉，返回时直接回到来源页面。
    if (originVehicleId !== null || originPatientId !== null) {
      await router.replace(target)
    } else {
      await router.push(target)
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="feature-page consult-create">
    <header class="consult-create__head">
      <el-button text :icon="ArrowLeft" @click="goBack">返回</el-button>
      <h1 class="page-title consult-create__title">发起会诊</h1>
      <span v-if="originHint" class="consult-create__origin-hint">{{ originHint }}</span>
    </header>

    <el-alert
      v-if="originError"
      class="consult-create__alert"
      :title="originError"
      type="warning"
      show-icon
      :closable="false"
    />

    <ConsultationQuickLaunch
      v-if="quickMode && originVehicleId !== null"
      :vehicle-id="originVehicleId"
      @created="handleQuickCreated"
    />
    <el-alert
      v-else-if="quickMode"
      class="consult-create__alert"
      title="缺少车辆信息，无法一键发起会诊"
      type="warning"
      show-icon
      :closable="false"
    />

    <template v-if="!quickMode">
      <section
        v-if="originVehicleId !== null && !originError"
        v-loading="originLoading"
        class="consult-origin"
      >
        <template v-if="originVehicle">
          <header class="consult-origin__head">
            <span class="consult-origin__badge">车辆发起</span>
            <strong class="consult-origin__plate">{{ originVehicle.plateNo }}</strong>
            <span class="consult-origin__code">{{ originVehicle.vehicleCode }}</span>
            <span class="consult-origin__org">{{ originVehicle.hospitalName }}</span>
          </header>

          <div class="consult-origin__grid">
            <div class="origin-item">
              <span class="origin-item__label">救治事件</span>
              <span class="origin-item__value">
                {{ originEvent ? originEvent.eventNo : '未关联事件' }}
              </span>
            </div>
            <div class="origin-item">
              <span class="origin-item__label">处置节点</span>
              <span class="origin-item__value">
                {{ originEvent ? EVENT_STATUS_LABELS[originEvent.status] : '—' }}
              </span>
            </div>
            <div class="origin-item">
              <span class="origin-item__label">接警时间</span>
              <span class="origin-item__value">
                {{ originEvent ? formatDate(originEvent.occurredAt, 'MM-DD HH:mm') : '—' }}
              </span>
            </div>
            <div class="origin-item origin-item--wide">
              <span class="origin-item__label">事发地点</span>
              <span class="origin-item__value">{{ originEvent?.address || '—' }}</span>
            </div>
            <div class="origin-item origin-item--wide">
              <span class="origin-item__label">患者核对</span>
              <span class="origin-item__value origin-patient">
                <template v-if="form.patientName">
                  <strong class="origin-patient__name">{{ form.patientName }}</strong>
                  <span v-if="form.patientNo" class="origin-patient__no">{{ form.patientNo }}</span>
                  <span class="origin-patient__meta">
                    {{ formatGender(form.gender) }}
                    <template v-if="form.age"> · {{ form.age }}岁</template>
                  </span>
                  <el-tag v-if="originPatient" size="small" type="success" effect="plain">
                    已匹配档案
                  </el-tag>
                  <el-tag v-else size="small" type="info" effect="plain">事件登记</el-tag>
                </template>
                <el-tag v-else size="small" type="warning" effect="plain">患者待登记</el-tag>
              </span>
            </div>
          </div>
        </template>
      </section>

      <section
        v-else-if="originPatientId !== null && !originError"
        v-loading="originLoading"
        class="consult-origin"
      >
        <template v-if="originPatient">
          <header class="consult-origin__head">
            <span class="consult-origin__badge">患者发起</span>
            <strong class="consult-origin__plate">{{ originPatient.name }}</strong>
            <span class="consult-origin__code">{{ originPatient.patientNo }}</span>
            <span class="consult-origin__org">
              {{ originPatient.organizationName }} / {{ originPatient.departmentName }}
            </span>
          </header>

          <div class="consult-origin__grid">
            <div class="origin-item">
              <span class="origin-item__label">性别 / 年龄</span>
              <span class="origin-item__value">
                {{ formatGender(originPatient.gender) }}
                <template v-if="originPatient.age"> · {{ originPatient.age }}岁</template>
              </span>
            </div>
            <div class="origin-item">
              <span class="origin-item__label">床位</span>
              <span class="origin-item__value">{{ originPatient.bedNo || '—' }}</span>
            </div>
            <div class="origin-item">
              <span class="origin-item__label">关联事件</span>
              <span class="origin-item__value">
                {{ originPatient.relatedEventNo || '未关联事件' }}
              </span>
            </div>
            <div class="origin-item origin-item--wide">
              <span class="origin-item__label">主诉</span>
              <span class="origin-item__value">{{ originPatient.chiefComplaint || '—' }}</span>
            </div>
          </div>
        </template>
      </section>

      <div class="consult-create__card">
        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          label-width="110px"
          class="consult-create__form"
        >
          <div class="consult-create__grid">
            <el-form-item label="患者姓名" prop="patientName">
              <el-input v-model="form.patientName" placeholder="请输入患者姓名" clearable />
            </el-form-item>
            <el-form-item label="性别" prop="gender">
              <el-select v-model="form.gender" class="consult-create__w160">
                <el-option label="男" value="male" />
                <el-option label="女" value="female" />
              </el-select>
            </el-form-item>
            <el-form-item label="年龄" prop="age">
              <el-input-number v-model="form.age" class="consult-create__w160" :min="0" :max="150" />
            </el-form-item>
            <el-form-item label="发起医院" prop="organizationName">
              <el-input v-model="form.organizationName" readonly />
            </el-form-item>
            <el-form-item label="发起科室" prop="departmentName">
              <el-input v-model="form.departmentName" readonly />
            </el-form-item>
            <el-form-item label="目标医院" prop="targetHospitalName">
              <el-select
                v-model="form.targetHospitalName"
                class="consult-create__field"
                placeholder="请选择目标医院"
                clearable
                filterable
              >
                <el-option
                  v-for="item in targetHospitalOptions"
                  :key="item"
                  :label="item"
                  :value="item"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="目标科室" prop="targetDepartmentName">
              <el-select
                v-model="form.targetDepartmentName"
                class="consult-create__field"
                placeholder="请选择目标科室"
                clearable
                filterable
              >
                <el-option
                  v-for="item in targetDepartmentOptions"
                  :key="item"
                  :label="item"
                  :value="item"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="指定医生" prop="doctorName">
              <el-select v-model="form.doctorName" class="consult-create__field" placeholder="选填">
                <el-option
                  v-for="doctor in doctorOptions"
                  :key="doctor.userId"
                  :label="doctor.name"
                  :value="doctor.name"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="预约时间" prop="appointmentTime">
              <el-date-picker
                v-model="form.appointmentTime"
                class="consult-create__field"
                type="datetime"
                placeholder="选填，不填立即会诊"
                value-format="YYYY-MM-DDTHH:mm:ss"
                :prefix-icon="Clock"
              />
            </el-form-item>
          </div>

          <el-form-item label="主诉" prop="chiefComplaint">
            <el-input
              v-model="form.chiefComplaint"
              type="textarea"
              :rows="3"
              placeholder="请输入主诉（必填）"
            />
          </el-form-item>
          <el-form-item label="备注" prop="note">
            <el-input v-model="form.note" type="textarea" :rows="2" placeholder="选填" />
          </el-form-item>
        </el-form>
      </div>

      <footer class="consult-create__footer">
        <el-button @click="goBack">取消</el-button>
        <el-button
          type="primary"
          :loading="submitting"
          :disabled="originLoading"
          @click="handleSubmit"
        >
          发起会诊
        </el-button>
      </footer>
    </template>
  </section>
</template>

<style scoped lang="scss">
.consult-create__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.consult-create__title {
  margin: 0;
}

.consult-create__origin-hint {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.consult-create__alert {
  margin-bottom: var(--spacing-md);
}

.consult-origin {
  min-height: 88px;
  padding: var(--spacing-md) var(--spacing-lg);
  margin-bottom: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-left: 3px solid var(--el-color-primary);
  border-radius: var(--border-radius-lg);
}

.consult-origin__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.consult-origin__badge {
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  line-height: 18px;
  color: #fff;
  background: var(--el-color-primary);
  border-radius: 9px;
}

.consult-origin__plate {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.consult-origin__code,
.consult-origin__org {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.consult-origin__org {
  margin-left: auto;
}

.consult-origin__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-sm) var(--spacing-lg);
}

.origin-item {
  display: flex;
  gap: 8px;
  min-width: 0;
  font-size: var(--font-size-sm);
}

.origin-item--wide {
  grid-column: span 3;
}

.origin-item__label {
  flex: none;
  color: var(--el-text-color-secondary);
}

.origin-item__value {
  min-width: 0;
  overflow: hidden;
  color: var(--color-text);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.origin-patient {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.origin-patient__name {
  font-weight: 600;
}

.origin-patient__no {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.origin-patient__meta {
  color: var(--color-text);
}

.consult-create__card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.consult-create__grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0 var(--spacing-lg);
}

.consult-create__field {
  width: 100%;
}

.consult-create__w160 {
  width: 160px;
}

.consult-create__footer {
  display: flex;
  justify-content: flex-end;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-lg);
}

@media (width <= 900px) {
  .consult-create__grid,
  .consult-origin__grid {
    grid-template-columns: 1fr;
  }

  .origin-item--wide {
    grid-column: auto;
  }
}
</style>
