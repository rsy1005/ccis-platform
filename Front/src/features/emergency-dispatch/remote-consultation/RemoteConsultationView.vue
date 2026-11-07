<!-- 路由 /consultations · 远程会诊列表主页面 · 顶部三 tab（待会诊 / 我的会诊 / 全部）+ 搜索筛选 + 表格操作 -->
<script setup lang="ts">
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationAction,
  ConsultationForm,
  ConsultationListItem,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Plus } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import ConsultationCreateDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationCreateDialog.vue'
import ConsultationDetailDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationDetailDialog.vue'
import ConsultationMaterialDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationMaterialDrawer.vue'
import ConsultationOpinionDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationOpinionDrawer.vue'
import ConsultationParticipantDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationParticipantDialog.vue'
import ConsultationPatientPicker from '@/features/emergency-dispatch/remote-consultation/components/ConsultationPatientPicker.vue'
import {
  consultationStatusTag,
  consultationStatusText,
} from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import { CONSULTATION_WAITING_TIMEOUT_SECONDS } from '@/mocks/duty-data'
import {
  mockAcceptConsultation,
  mockConsultationAction,
  mockCurrentDutyDoctors,
  mockDeclineConsultation,
  mockHandoffConsultation,
  mockUpdateConsultation,
} from '@/mocks/remote-consultation-mock'
import { fetchConsultationList } from '@/shared/api/consultation-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

// —— 顶部三 tab（规格 11 · 步骤 2）——
type QueueTabKey = 'WAITING_ACCEPT' | 'MY_ONGOING' | 'ALL'
const QUEUE_TABS: { key: QueueTabKey; label: string; scope: 'PENDING' | 'MINE' | 'ALL' }[] = [
  { key: 'WAITING_ACCEPT', label: '待会诊', scope: 'PENDING' },
  { key: 'MY_ONGOING', label: '我的会诊', scope: 'MINE' },
  { key: 'ALL', label: '全部会诊', scope: 'ALL' },
]

/** 当前登录值班医生（演示用，与 mock 中 CURRENT_DUTY_DOCTOR 保持一致） */
const CURRENT_DUTY_DOCTOR = '康焰'

interface ActionMeta {
  title: string
  button: string
  confirm: (item: ConsultationListItem) => string
  success: (updated: ConsultationRequest) => string
}

const ACTION_META: Record<ConsultationAction, ActionMeta> = {
  start: {
    title: '开始会诊',
    button: '开始',
    confirm: (item) => `确认开始患者「${item.patientName}」的会诊？`,
    success: (updated) => `会诊 ${updated.consultationNo} 已开始`,
  },
  finish: {
    title: '结束会诊',
    button: '结束',
    confirm: (item) => `确认结束患者「${item.patientName}」的会诊？`,
    success: (updated) => `会诊 ${updated.consultationNo} 已结束`,
  },
  cancel: {
    title: '取消会诊',
    button: '取消会诊',
    confirm: (item) => `确认取消患者「${item.patientName}」的会诊？`,
    success: (updated) => `会诊 ${updated.consultationNo} 已取消`,
  },
  accept: {
    title: '会诊',
    button: '会诊',
    confirm: (item) => `确认接下「${item.patientName}」的会诊申请？`,
    success: (updated) => `已进入会诊 ${updated.consultationNo}`,
  },
  handoff: {
    title: '转交',
    button: '转交',
    confirm: () => `打开转交弹窗`,
    success: (updated) => `已发起转交 ${updated.consultationNo}`,
  },
  decline: {
    title: '无法承接',
    button: '拒绝',
    confirm: (item) => `确认无法承接「${item.patientName}」？`,
    success: (updated) => `已拒绝 ${updated.consultationNo}`,
  },
}

const router = useRouter()

const consultations = ref<ConsultationListItem[]>([])
const loading = ref(false)
const actingId = ref<number | null>(null)

// —— 顶部 tab 切换 ——
const activeTab = ref<QueueTabKey>('WAITING_ACCEPT')

/** 根据当前 tab 提取 scope 参数传给 api 层 */
function tabScope(key: QueueTabKey): 'PENDING' | 'MINE' | 'ALL' {
  return QUEUE_TABS.find((t) => t.key === key)?.scope ?? 'PENDING'
}

/** 三 tab 计数（承接视角 + 状态联合判断） */
const tabCounts = computed(() => ({
  WAITING_ACCEPT: consultations.value.filter(
    (r) => r.status === 'WAITING' && r.assignment.status === 'PENDING',
  ).length,
  MY_ONGOING: consultations.value.filter(
    (r) => r.status === 'IN_PROGRESS' && r.assignment.assigneeName === CURRENT_DUTY_DOCTOR,
  ).length,
  ALL: consultations.value.length,
}))

/** 按 tab 过滤列表（tab 切换后 api 层会重新按 scope 过滤，这里做纯状态判断兜底） */
const filteredConsultations = computed(() => {
  if (activeTab.value === 'WAITING_ACCEPT') {
    return consultations.value.filter(
      (r) => r.status === 'WAITING' && r.assignment.status === 'PENDING',
    )
  }
  if (activeTab.value === 'MY_ONGOING') {
    return consultations.value.filter(
      (r) => r.status === 'IN_PROGRESS' && r.assignment.assigneeName === CURRENT_DUTY_DOCTOR,
    )
  }
  return consultations.value
})

/** 超时判断（ConsultationListItem 自带行级冗余 waitingSeconds） */
function isOverdue(item: ConsultationListItem) {
  return item.waitingSeconds > CONSULTATION_WAITING_TIMEOUT_SECONDS
}

/** 格式化等待秒数 → 3分15秒 / 1小时45分 */
function formatWaiting(seconds?: number) {
  const s = seconds ?? 0
  if (s < 60) {
    return `${s}秒`
  }
  if (s < 3600) {
    return `${Math.floor(s / 60)}分${s % 60 ? `${s % 60}秒` : ''}`
  }
  const h = Math.floor(s / 3600)
  const m = Math.floor((s % 3600) / 60)
  return `${h}小时${m}分`
}

/** 紧急度样式 */
function urgencyStyle(level?: string): {
  label: string
  tagType: 'danger' | 'warning' | 'primary'
} {
  if (level === 'critical') {
    return { label: '紧急', tagType: 'danger' }
  }
  if (level === 'high') {
    return { label: '较高', tagType: 'warning' }
  }
  return { label: '一般', tagType: 'primary' }
}

/** 接单弹窗 visible + item */
const acceptVisible = ref(false)
const acceptItem = ref<ConsultationListItem | null>(null)
const acceptingId = ref<number | null>(null)

/** 转交弹窗 visible + item + 表单 */
const handoffVisible = ref(false)
const handoffItem = ref<ConsultationListItem | null>(null)
const handoffTarget = ref('')
const handoffReason = ref('')
const handoffSubmitting = ref(false)

/** 转交时可选的值班医生列表（基于 handoffItem.targetDeptName 查 duty-data） */
const dutyDoctors = computed(() =>
  handoffItem.value ? mockCurrentDutyDoctors(handoffItem.value.targetDeptName) : [],
)

/** 拒绝弹窗 visible */
const declineVisible = ref(false)
const declineItem = ref<ConsultationListItem | null>(null)
const declineReason = ref('')
const declineSubmitting = ref(false)

const pickerVisible = ref(false)

const detailVisible = ref(false)
const detailId = ref<number | null>(null)

const editVisible = ref(false)
const editItem = ref<ConsultationListItem | null>(null)
const savingEdit = ref(false)

const materialVisible = ref(false)
const materialItem = ref<ConsultationListItem | null>(null)

const opinionVisible = ref(false)
const opinionItem = ref<ConsultationListItem | null>(null)

const participantVisible = ref(false)
const participantItem = ref<ConsultationListItem | null>(null)

onMounted(() => {
  void loadConsultations()
})

/** tab 切换后重新按 scope 参数拉列表 */
watch(activeTab, () => {
  void loadConsultations()
})

async function loadConsultations() {
  if (loading.value) {
    return
  }
  loading.value = true
  try {
    const page = await fetchConsultationList({
      pageNum: 1,
      pageSize: 100,
      scope: tabScope(activeTab.value),
    })
    consultations.value = page.list
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

function createdAtText(item: ConsultationListItem) {
  return formatDate(item.createdAt, 'MM-DD HH:mm')
}

/** 状态语义（新旧枚举对照）：
 *  旧 PENDING（已指定医生，待开始）    → 新 ACCEPTED
 *  旧 WAITING_ACCEPT（未接单）        → 新 WAITING
 *  旧 ONGOING（进行中）               → 新 IN_PROGRESS
 *  assignment.status 额外区分承接状态（PENDING / ACCEPTED / TRANSFERRING）
 */
function canEdit(item: ConsultationListItem) {
  return item.status === 'ACCEPTED' || item.status === 'IN_PROGRESS'
}

function canStart(item: ConsultationListItem) {
  return item.status === 'ACCEPTED' || item.status === 'IN_PROGRESS'
}

function canFinish(item: ConsultationListItem) {
  return item.status === 'IN_PROGRESS'
}

function canCancel(item: ConsultationListItem) {
  return item.status === 'ACCEPTED'
}

function canAddParticipants(item: ConsultationListItem) {
  return canEdit(item)
}

// —— 值班承接队列动作（规格 11）——

/** 待会诊（WAITING + assignment PENDING）才显示「会诊」按钮 */
function canAccept(item: ConsultationListItem) {
  return item.status === 'WAITING' && item.assignment.status === 'PENDING'
}

/** 已接单人 = 当前值班医生 + 状态 IN_PROGRESS → 可转交 */
function canHandoff(item: ConsultationListItem) {
  return item.status === 'IN_PROGRESS' && item.assignment.assigneeName === CURRENT_DUTY_DOCTOR
}

// —— 动作 handler ——

function openAccept(item: ConsultationListItem) {
  acceptItem.value = item
  acceptVisible.value = true
}
async function handleAcceptConfirm() {
  const item = acceptItem.value
  if (!item) {
    return
  }
  acceptingId.value = Number(item.id)
  try {
    const updated = await mockAcceptConsultation(Number(item.id))
    acceptVisible.value = false
    ElMessage.success(`已进入会诊 ${updated.consultationNo}`)
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    acceptingId.value = null
  }
}

function openHandoff(item: ConsultationListItem) {
  handoffItem.value = item
  handoffTarget.value = ''
  handoffReason.value = ''
  handoffVisible.value = true
}
async function handleHandoffConfirm() {
  const item = handoffItem.value
  if (!item) {
    return
  }
  if (!handoffTarget.value.trim() || !handoffReason.value.trim()) {
    ElMessage.warning('请选择接收方并填写转交原因')
    return
  }
  handoffSubmitting.value = true
  try {
    const updated = await mockHandoffConsultation(Number(item.id), {
      targetName: handoffTarget.value.trim(),
      reason: handoffReason.value.trim(),
    })
    handoffVisible.value = false
    ElMessage.success(`已发起转交 ${updated.consultationNo}，接收方确认后生效`)
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    handoffSubmitting.value = false
  }
}

function openDecline(item: ConsultationListItem) {
  declineItem.value = item
  declineReason.value = ''
  declineVisible.value = true
}
async function handleDeclineConfirm() {
  const item = declineItem.value
  if (!item) {
    return
  }
  if (!declineReason.value.trim()) {
    ElMessage.warning('请填写无法承接的原因')
    return
  }
  declineSubmitting.value = true
  try {
    await mockDeclineConsultation(Number(item.id), { reason: declineReason.value.trim() })
    declineVisible.value = false
    ElMessage.info(`已拒绝，申请重新进入值班队列`)
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    declineSubmitting.value = false
  }
}

/** 请求协调 —— 超时后触发，弹 MessageBox 展示兜底联系方式（来自 assignment.fallbackDoctor*） */
function requestCoordination(item: ConsultationListItem) {
  const contact = item.assignment.fallbackDoctorName ?? '请联系值班护士长'
  const phone = item.assignment.fallbackDoctorPhone ?? '请查医院值班表'
  ElMessageBox.alert(
    `<div style="line-height:1.8"><strong>兜底联系人</strong>：${contact}<br/><strong>联系电话</strong>：${phone}</div>`,
    '超时处理 · 请求协调',
    {
      dangerouslyUseHTMLString: true,
      confirmButtonText: '我已联系',
      type: 'warning',
    },
  )
}

function openPatientPicker() {
  pickerVisible.value = true
}

function handlePatientSelected(patient: PatientRow) {
  pickerVisible.value = false
  void router.push({
    name: 'consultations-create',
    query: {
      patientId: String(patient.id),
      name: patient.name,
      patientNo: patient.patientNo,
      gender: patient.gender,
      age: String(patient.age),
      chiefComplaint: patient.chiefComplaint,
    },
  })
}

function openDetail(item: ConsultationListItem) {
  detailId.value = Number(item.id)
  detailVisible.value = true
}

function openEdit(item: ConsultationListItem) {
  editItem.value = item
  editVisible.value = true
}

function openMaterial(item: ConsultationListItem) {
  materialItem.value = item
  materialVisible.value = true
}

function openOpinion(item: ConsultationListItem) {
  opinionItem.value = item
  opinionVisible.value = true
}

function openParticipants(item: ConsultationListItem) {
  participantItem.value = item
  participantVisible.value = true
}

async function handleUpdateConsultation(form: ConsultationForm) {
  const item = editItem.value
  if (!item || savingEdit.value) {
    return
  }
  savingEdit.value = true
  try {
    await mockUpdateConsultation(Number(item.id), form)
    editVisible.value = false
    ElMessage.success('会诊信息已更新')
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    savingEdit.value = false
  }
}

async function handleAction(item: ConsultationListItem, action: ConsultationAction) {
  if (actingId.value !== null) {
    return
  }
  const meta = ACTION_META[action]
  try {
    await ElMessageBox.confirm(meta.confirm(item), meta.title, {
      confirmButtonText: meta.button,
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  actingId.value = Number(item.id)
  try {
    const updated = await mockConsultationAction(Number(item.id), action)
    ElMessage.success(meta.success(updated))
    await loadConsultations()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

function enterRoom(item: ConsultationListItem) {
  void router.push({ name: 'consultation-room', params: { id: Number(item.id) } })
}
</script>

<template>
  <section class="feature-page consultation-page">
    <header class="consultation-page__head">
      <h1 class="consultation-page__title">远程会诊</h1>
      <el-button type="primary" @click="openPatientPicker">
        <el-icon><Plus /></el-icon>
        <span>选择患者发起会诊</span>
      </el-button>
    </header>

    <!-- 顶部三 tab（规格 11 · 步骤 2） -->
    <section class="consultation-queue-section">
      <div class="cq-tabs">
        <button
          v-for="tab in QUEUE_TABS"
          :key="tab.key"
          type="button"
          class="cq-tab"
          :class="{ 'is-active': activeTab === tab.key }"
          @click="activeTab = tab.key"
        >
          <span class="cq-tab__label">{{ tab.label }}</span>
          <span class="cq-tab__count">{{ tabCounts[tab.key] }}</span>
        </button>
      </div>

      <!-- 列表 -->
      <div v-loading="loading" class="consultation-list">
        <article
          v-for="item in filteredConsultations"
          :key="item.id"
          class="consultation-card"
          :class="{
            'consultation-card--overdue': isOverdue(item),
            'consultation-card--critical': item.urgencyLevel === 'critical',
          }"
        >
          <header class="consultation-card__head">
            <h3 class="consultation-card__name">
              {{ item.patientName }}
              <span class="consultation-card__gender">
                {{ item.gender === 'female' ? '女' : '男' }} · {{ item.age }} 岁
              </span>
            </h3>
            <div class="consultation-card__tags">
              <!-- 紧急度标签 -->
              <el-tag :type="urgencyStyle(item.urgencyLevel).tagType" size="small" effect="light">
                {{ urgencyStyle(item.urgencyLevel).label }}
              </el-tag>
              <!-- 超时红标（规格 11 · 步骤 6） -->
              <el-tag
                v-if="isOverdue(item)"
                type="danger"
                size="small"
                effect="dark"
                class="cq-overdue-tag"
              >
                超时
              </el-tag>
              <el-tag :type="consultationStatusTag(item.status)" size="small">
                {{ consultationStatusText(item.status) }}
              </el-tag>
            </div>
          </header>

          <p class="consultation-card__meta">
            {{ item.consultNo }} · {{ item.applicantOrgName }} / {{ item.targetDeptName }} ·
            {{ createdAtText(item) }}
          </p>
          <p class="consultation-card__complaint">{{ item.title }}</p>

          <!-- 值班承接信息行（规格 11 · 步骤 3） -->
          <div class="cq-duty-info">
            <div class="cq-duty-info__row">
              <span class="cq-duty-info__label">值班队列</span>
              <span class="cq-duty-info__value">
                {{ item.assignment.queueName || '—' }}
              </span>
              <span
                v-if="item.waitingSeconds != null && item.status === 'WAITING'"
                class="cq-duty-info__wait"
              >
                已等待 {{ formatWaiting(item.waitingSeconds) }}
              </span>
            </div>
            <div v-if="item.assignment.assigneeName" class="cq-duty-info__row">
              <span class="cq-duty-info__label">当前负责人</span>
              <span class="cq-duty-info__value cq-duty-info__value--person">
                {{ item.assignment.assigneeName }}
                <template v-if="item.assignment.assignedAt">
                  ·
                  {{ createdAtText({ createdAt: item.assignment.assignedAt } as ConsultationListItem) }}</template>
              </span>
            </div>
            <!-- 超时兜底联系人（步骤 6） -->
            <div v-if="isOverdue(item)" class="cq-duty-info__row cq-duty-info__row--overdue">
              <span class="cq-duty-info__label">兜底联系人</span>
              <span class="cq-duty-info__value">
                {{ item.assignment.fallbackDoctorName || '—' }} · {{
                  item.assignment.fallbackDoctorPhone || '—'
                }}
              </span>
            </div>
          </div>

          <div class="consultation-card__meta-row">
            <p class="consultation-card__applicant">
              申请人：{{ item.applicantName || '—' }} · 指定医生：{{
                item.doctorName || '未指定（值班自动分配）'
              }}
              · 参与人 {{ item.participantCount ?? 0 }} 人
            </p>
            <div class="consultation-card__links">
              <el-button link type="primary" @click="openDetail(item)">详情</el-button>
              <el-button link type="primary" @click="openMaterial(item)">资料</el-button>
              <el-button link type="primary" @click="openOpinion(item)">过程意见</el-button>
            </div>
          </div>

          <!-- 动作区（步骤 4-6） -->
          <div class="consultation-card__actions">
            <!-- 待会诊 tab 的动作 -->
            <template v-if="canAccept(item)">
              <el-button
                type="primary"
                size="small"
                :loading="acceptingId === item.id"
                @click="openAccept(item)"
              >
                会诊
              </el-button>
              <el-button type="info" size="small" plain @click="openDecline(item)">
                无法承接
              </el-button>
            </template>
            <!-- 超时请求协调（步骤 6） -->
            <el-button
              v-if="canAccept(item) && isOverdue(item)"
              type="danger"
              size="small"
              plain
              @click="requestCoordination(item)"
            >
              请求协调
            </el-button>

            <!-- 已接单人可转交（步骤 5） -->
            <template v-if="canHandoff(item)">
              <el-button type="warning" size="small" plain @click="openHandoff(item)">
                转交
              </el-button>
            </template>

            <!-- 原有动作 -->
            <template v-if="canStart(item) || canFinish(item) || canCancel(item)">
              <span class="consultation-card__divider" />
              <el-button v-if="canStart(item)" type="primary" size="small" @click="enterRoom(item)">
                开始会诊
              </el-button>
              <el-button
                v-if="canFinish(item)"
                type="success"
                size="small"
                :loading="actingId === item.id"
                @click="handleAction(item, 'finish')"
              >
                结束会诊
              </el-button>
              <el-button
                v-if="canCancel(item)"
                type="danger"
                size="small"
                plain
                :loading="actingId === item.id"
                @click="handleAction(item, 'cancel')"
              >
                取消会诊
              </el-button>
            </template>

            <template v-if="canEdit(item) && item.status !== 'WAITING'">
              <span class="consultation-card__divider" />
              <el-button link type="primary" @click="openEdit(item)">编辑</el-button>
              <el-button
                v-if="canAddParticipants(item)"
                link
                type="primary"
                @click="openParticipants(item)"
              >
                追加参与人
              </el-button>
            </template>
          </div>
        </article>

        <div v-if="!loading && filteredConsultations.length === 0" class="consultation-empty">
          <el-empty description="当前 tab 暂无会诊申请" :image-size="72" />
        </div>
      </div>
    </section>

    <!-- ====== 值班承接队列弹框（规格 11） ====== -->

    <!-- 会诊确认弹框 -->
    <el-dialog v-model="acceptVisible" title="确认会诊" width="440px" :close-on-click-modal="false">
      <template v-if="acceptItem">
        <p>
          即将接下
          <strong>{{ acceptItem.patientName }}</strong>
          的会诊申请，编号
          <code>{{ acceptItem.consultNo }}</code>
        </p>
        <p class="cq-dialog__hint">
          会诊后该申请将从「待会诊」移入「我的会诊」，并在值班队列中消除。
        </p>
      </template>
      <template #footer>
        <el-button @click="acceptVisible = false">取消</el-button>
        <el-button type="primary" :loading="acceptingId != null" @click="handleAcceptConfirm">
          确认会诊
        </el-button>
      </template>
    </el-dialog>

    <!-- 转交弹框 -->
    <el-dialog
      v-model="handoffVisible"
      title="转交会诊"
      width="480px"
      :close-on-click-modal="false"
    >
      <template v-if="handoffItem">
        <p class="cq-dialog__target">
          接收值班队列：
          <strong>{{ handoffItem.targetDeptName }}</strong>
        </p>
        <el-form label-width="90px" class="cq-dialog__form">
          <el-form-item label="接收方" required>
            <el-select
              v-model="handoffTarget"
              placeholder="选择接收值班医生"
              class="cq-dialog__full"
              filterable
            >
              <el-option v-for="name in dutyDoctors" :key="name" :label="name" :value="name" />
            </el-select>
          </el-form-item>
          <el-form-item label="转交原因" required>
            <el-input
              v-model="handoffReason"
              type="textarea"
              :rows="3"
              placeholder="简要说明转交原因，如：当前科室人手紧张、该患者需专科医生跟进等"
              maxlength="100"
              show-word-limit
            />
          </el-form-item>
        </el-form>
      </template>
      <template #footer>
        <el-button @click="handoffVisible = false">取消</el-button>
        <el-button type="warning" :loading="handoffSubmitting" @click="handleHandoffConfirm">
          确认转交
        </el-button>
      </template>
    </el-dialog>

    <!-- 拒绝弹框 -->
    <el-dialog
      v-model="declineVisible"
      title="无法承接"
      width="440px"
      :close-on-click-modal="false"
    >
      <el-form label-width="90px" class="cq-dialog__form">
        <el-form-item label="原因" required>
          <el-input
            v-model="declineReason"
            type="textarea"
            :rows="3"
            placeholder="请说明无法承接的原因，如：当前已在手术、专科领域不符等"
            maxlength="100"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="declineVisible = false">取消</el-button>
        <el-button type="danger" :loading="declineSubmitting" @click="handleDeclineConfirm">
          确认拒绝
        </el-button>
      </template>
    </el-dialog>

    <!-- ====== 原页面弹框保持不变 ====== -->
    <ConsultationPatientPicker v-model="pickerVisible" @select="handlePatientSelected" />
    <ConsultationCreateDialog
      v-model="editVisible"
      :patient="null"
      :consultation="editItem"
      :submitting="savingEdit"
      @submit="handleUpdateConsultation"
    />
    <ConsultationDetailDialog v-model="detailVisible" :consultation-id="detailId" />
    <ConsultationMaterialDrawer v-model="materialVisible" :consultation="materialItem" />
    <ConsultationOpinionDrawer v-model="opinionVisible" :consultation="opinionItem" />
    <ConsultationParticipantDialog
      v-model="participantVisible"
      :consultation="participantItem"
      @saved="loadConsultations"
    />
  </section>
</template>

<style scoped lang="scss">
.consultation-page__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-xl);
}

.consultation-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-block__head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}

.consultation-block__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-block__count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  line-height: 1;
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-radius: 10px;
}

.consultation-list {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--spacing-lg);
  min-height: 160px;
}

@media (width <= 1100px) {
  .consultation-list {
    grid-template-columns: 1fr;
  }
}

.consultation-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    box-shadow 0.2s,
    border-color 0.2s;

  &:hover {
    border-color: var(--el-color-primary-light-5);
    box-shadow: 0 2px 12px 0 rgb(0 0 0 / 4%);
  }
}

.consultation-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
}

.consultation-card__name {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consultation-card__gender {
  margin-left: 6px;
  font-size: var(--font-size-base);
  font-weight: 500;
  color: var(--color-text-secondary);
}

.consultation-card__meta {
  margin: 10px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.consultation-card__complaint {
  margin: 10px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text);
}

.consultation-card__meta-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: var(--spacing-md);
  margin-top: 10px;
}

.consultation-card__applicant {
  margin: 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.consultation-card__links {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
}

.consultation-card__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-lg);
  padding-top: var(--spacing-md);
  border-top: 1px dashed var(--color-border);
}

.consultation-card__divider {
  width: 1px;
  height: 20px;
  background: var(--color-border);
}

.consultation-empty {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

@media (width <= 900px) {
  .consultation-page__head {
    flex-wrap: wrap;
  }
}

/* —— 值班承接队列新增样式（规格 11）—— */

.consultation-queue-section {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

/* tab 栏 */
.cq-tabs {
  display: inline-flex;
  gap: 6px;
  padding: 4px;
  background: var(--color-bg-container);
  border-radius: 20px;
  border: 1px solid var(--color-border);
  align-self: flex-start;
}

.cq-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 18px;
  border: none;
  border-radius: 16px;
  background: transparent;
  cursor: pointer;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  transition: all 0.18s ease;

  &:hover {
    background: var(--el-fill-color);
    color: var(--color-text);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;
  }

  &__label {
    font-weight: 500;
  }

  &__count {
    min-width: 22px;
    height: 18px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--color-text-inverse);
    color: var(--el-color-primary);
    font-size: 11px;
    line-height: 18px;
    text-align: center;
    font-weight: 600;
  }

  &.is-active &__count {
    background: rgb(255 255 255 / 25%);
    color: #fff;
  }
}

/* 卡片右侧 tags 区域 */
.consultation-card__tags {
  display: flex;
  gap: 4px;
  flex-shrink: 0;
  align-items: center;
}

.cq-overdue-tag {
  animation: cq-blink 1.4s ease-in-out infinite;
}

@keyframes cq-blink {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

/* 卡片：紧急/超时视觉强化 */
.consultation-card--critical {
  border-left: 3px solid var(--el-color-danger);
}

.consultation-card--overdue {
  background: rgb(var(--el-color-danger-rgb) / 4%);
  border-color: rgb(var(--el-color-danger-rgb) / 35%);
}

/* 值班承接信息行 */
.cq-duty-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 8px 12px;
  margin-top: 8px;
  background: var(--color-bg-container);
  border-radius: 6px;
  font-size: 12px;

  &__row {
    display: flex;
    align-items: center;
    gap: 10px;

    &--overdue {
      color: var(--el-color-danger);
      font-weight: 500;
    }
  }

  &__label {
    color: var(--el-text-color-secondary);
    min-width: 64px;
    flex-shrink: 0;
  }

  &__value {
    color: var(--color-text);

    &--person {
      font-weight: 600;
      color: var(--el-color-primary);
    }
  }

  &__wait {
    margin-left: auto;
    color: var(--el-color-warning);
    font-weight: 500;
  }
}

/* 弹框内样式 */
.cq-dialog__hint {
  margin: 12px 0 0;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
  line-height: 1.6;
}

.cq-dialog__target {
  margin: 0 0 12px;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);

  strong {
    color: var(--color-text);
  }
}

.cq-dialog__form {
  margin-top: 8px;
}

.cq-dialog__full {
  width: 100%;
}
</style>
