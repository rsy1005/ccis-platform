<!-- 路由 /consultations · 远程会诊列表主页面 · 顶部三 tab（待会诊 / 我的会诊 / 全部）+ 搜索筛选 + 表格操作 -->
<script setup lang="ts">
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationDoctor,
  ConsultationForm,
  ConsultationListItem,
  ConsultationListItemStatus,
  ConsultationListQuery,
  ConsultationRequest,
  ConsultationSource,
  ConsultationStats,
  ConsultationUpdatePayload,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Plus } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConsultationCreateDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationCreateDialog.vue'
import ConsultationDetailDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationDetailDialog.vue'
import ConsultationOpinionDrawer from '@/features/emergency-dispatch/remote-consultation/components/ConsultationOpinionDrawer.vue'
import ConsultationParticipantDialog from '@/features/emergency-dispatch/remote-consultation/components/ConsultationParticipantDialog.vue'
import ConsultationPatientPicker from '@/features/emergency-dispatch/remote-consultation/components/ConsultationPatientPicker.vue'
import {
  CONSULTATION_LIST_STATUS_OPTIONS,
  CONSULTATION_SOURCE_OPTIONS,
  consultationStatusTag,
  consultationStatusText,
} from '@/features/emergency-dispatch/remote-consultation/constants/consultation-options'
import { enterConsultationRoom } from '@/features/emergency-dispatch/remote-consultation/utils/consultation-room-entry'
import {
  acceptConsultation,
  acceptConsultationHandover,
  cancelConsultation,
  createConsultationHandover,
  fetchConsultationDetail,
  fetchConsultationDoctors,
  fetchConsultationList,
  fetchConsultationStats,
  finishConsultation,
  rejectConsultationHandover,
  requestConsultationCoordination,
  startConsultation,
  updateConsultation,
} from '@/shared/api/consultation-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

// —— 顶部三 tab（规格 11 · 步骤 2）——
type QueueTabKey = 'WAITING_ACCEPT' | 'MY_ONGOING' | 'ALL'
const QUEUE_TABS: { key: QueueTabKey; label: string; scope: 'PENDING' | 'MINE' | 'ALL' }[] = [
  { key: 'WAITING_ACCEPT', label: '待会诊', scope: 'PENDING' },
  { key: 'MY_ONGOING', label: '我的会诊', scope: 'MINE' },
  { key: 'ALL', label: '全部会诊', scope: 'ALL' },
]

const route = useRoute()
const router = useRouter()

const consultations = ref<ConsultationListItem[]>([])
const loading = ref(false)
const actingId = ref<string | null>(null)
/** 正在跳转会诊室的会诊 ID（入会链接现签 + 外部跳转） */
const enteringId = ref<string | null>(null)
const stats = ref<ConsultationStats | null>(null)
const mineStats = ref<ConsultationStats | null>(null)

// —— 顶部 tab 切换 ——
const activeTab = ref<QueueTabKey>('WAITING_ACCEPT')

// —— 搜索筛选 + 分页（01B §3.1 列表 query 参数） ——
const keyword = ref('')
const statusFilter = ref('')
const sourceFilter = ref('')
const pageNum = ref(1)
const pageSize = ref(20)
const total = ref(0)

/** 根据当前 tab 提取 scope 参数传给 api 层 */
function tabScope(key: QueueTabKey): 'PENDING' | 'MINE' | 'ALL' {
  return QUEUE_TABS.find((t) => t.key === key)?.scope ?? 'PENDING'
}

/** 三 tab 计数：来自后端统计接口（01B §3.10.1），不再用当前页列表推算 */
const tabCounts = computed(() => ({
  WAITING_ACCEPT: stats.value?.assignment.pendingCount ?? 0,
  MY_ONGOING: mineStats.value?.total ?? 0,
  ALL: stats.value?.total ?? 0,
}))

/** 超时判断：直接用后端实时计算的 slaStatus（01B §3.10） */
function isOverdue(item: ConsultationListItem) {
  return item.slaStatus === 'OVERDUE'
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

/** 接单弹窗 visible + item */
const acceptVisible = ref(false)
const acceptItem = ref<ConsultationListItem | null>(null)
const acceptingId = ref<string | null>(null)

/** 转交弹窗 visible + item + 表单 */
const handoffVisible = ref(false)
const handoffItem = ref<ConsultationListItem | null>(null)
const handoffDoctors = ref<ConsultationDoctor[]>([])
const handoffTargetId = ref('')
const handoffReason = ref('')
const handoffSubmitting = ref(false)

/** 拒绝转交弹窗（01B §3.14） */
const rejectVisible = ref(false)
const rejectItem = ref<ConsultationListItem | null>(null)
const rejectReason = ref('')
const rejectSubmitting = ref(false)
const handoverAcceptingId = ref<string | null>(null)

const pickerVisible = ref(false)

const detailVisible = ref(false)
const detailId = ref<string | null>(null)

const editVisible = ref(false)
const editItem = ref<ConsultationRequest | ConsultationListItem | null>(null)
const savingEdit = ref(false)

const opinionVisible = ref(false)
const opinionItem = ref<ConsultationListItem | null>(null)

const participantVisible = ref(false)
const participantItem = ref<ConsultationListItem | null>(null)

onMounted(() => {
  void loadConsultations()
  void loadStats()
  void openFromQuery()
})

/**
 * 从消息中心「会诊邀请 / 已接单」跳转过来时自动打开该会诊详情。
 *
 * 两种参数都要认：
 *   - `?id=6306`    主系统自己投递的消息（会诊主键）
 *   - `?consultNo=` 会诊室侧投递的消息（CST_CONSULTATION），只有会诊编号
 *
 * 打开后切到「全部会诊」并清掉 query：会诊可能已经过了待接单阶段，
 * 停在「待会诊」标签下用户会看不到这条，误以为消息失效。
 */
async function openFromQuery() {
  const idParam = pickQuery('id')
  const noParam = pickQuery('consultNo')

  if (!idParam && !noParam) {
    return
  }

  const id = idParam || (noParam ? await findIdByConsultNo(noParam) : '')

  if (!id) {
    return
  }

  // 先切标签：列表刷新走 watch(activeTab)，详情弹窗自己按 id 拉数据，互不依赖
  if (activeTab.value !== 'ALL') {
    activeTab.value = 'ALL'
  }

  detailId.value = id
  detailVisible.value = true

  const rest = { ...route.query }
  delete rest.id
  delete rest.consultNo
  await router.replace({ query: rest })
}

/** 取单一 query 值，数组取第一个 */
function pickQuery(key: string): string {
  const raw = route.query[key]
  const value = Array.isArray(raw) ? raw[0] : raw
  return typeof value === 'string' ? value.trim() : ''
}

/** 按会诊编号反查主键：列表接口的 keyword 支持会诊编号模糊匹配 */
async function findIdByConsultNo(consultNo: string): Promise<string> {
  try {
    const page = await fetchConsultationList({
      pageNum: 1,
      pageSize: 1,
      keyword: consultNo,
      scope: 'ALL',
    })
    const row = page.list?.[0]
    return row ? String(row.id) : ''
  } catch {
    return ''
  }
}

/** tab 切换后重置到第一页，再按 scope 参数拉列表 */
watch(activeTab, () => {
  pageNum.value = 1
  void loadConsultations()
})

/** 列表请求序号：筛选/翻页快速切换时丢弃过期响应，避免旧结果覆盖新结果 */
let listRequestId = 0

async function loadConsultations() {
  const requestId = ++listRequestId
  loading.value = true
  try {
    const query: ConsultationListQuery = {
      pageNum: pageNum.value,
      pageSize: pageSize.value,
      scope: tabScope(activeTab.value),
    }
    const kw = keyword.value.trim()
    if (kw) {
      query.keyword = kw
    }
    if (statusFilter.value) {
      query.status = statusFilter.value as ConsultationListItemStatus
    }
    if (sourceFilter.value) {
      query.source = sourceFilter.value as ConsultationSource
    }
    const page = await fetchConsultationList(query)
    if (requestId !== listRequestId) {
      return
    }
    consultations.value = page.list
    total.value = page.total
  } catch (error) {
    if (requestId === listRequestId) {
      showActionError(error)
    }
  } finally {
    if (requestId === listRequestId) {
      loading.value = false
    }
  }
}

/** 查询：筛选条件变化后回到第一页 */
function handleSearch() {
  pageNum.value = 1
  void loadConsultations()
}

function handleResetFilter() {
  keyword.value = ''
  statusFilter.value = ''
  sourceFilter.value = ''
  pageNum.value = 1
  void loadConsultations()
}

function handlePageChange(page: number) {
  pageNum.value = page
  void loadConsultations()
}

function handleSizeChange(size: number) {
  pageSize.value = size
  pageNum.value = 1
  void loadConsultations()
}

/** 刷新三 tab 计数（01B §3.10.1 统计接口） */
async function loadStats() {
  try {
    const [all, mine] = await Promise.all([
      fetchConsultationStats('ALL'),
      fetchConsultationStats('MINE'),
    ])
    stats.value = all
    mineStats.value = mine
  } catch (error) {
    showActionError(error)
  }
}

/** 动作成功后统一刷新列表与计数 */
async function refreshAll() {
  await Promise.all([loadConsultations(), loadStats()])
}

function assignedAtText(item: ConsultationListItem) {
  return item.assignment.assignedAt
    ? formatDate(item.assignment.assignedAt, 'MM-DD HH:mm')
    : ''
}

function createdAtText(item: ConsultationListItem) {
  return formatDate(item.createdAt, 'MM-DD HH:mm')
}

/** 列表患者性别可为空（救护车未建档），空值统一展示「—」 */
function genderText(item: ConsultationListItem) {
  if (item.gender === 'FEMALE') {
    return '女'
  }
  if (item.gender === 'MALE') {
    return '男'
  }
  return '—'
}

/** 列表患者年龄可为空，空值统一展示「—」 */
function ageText(item: ConsultationListItem) {
  return item.age === null ? '—' : `${item.age} 岁`
}

/** 已结束 / 已取消的会诊室已关闭，入口文案改为只读查看 */
function enterRoomLabel(item: ConsultationListItem) {
  return item.status === 'FINISHED' || item.status === 'CANCELLED' ? '查看会诊' : '进入会诊室'
}

/** 状态语义（新旧枚举对照）：
 *  旧 PENDING（已指定医生，待开始）    → 新 ACCEPTED
 *  旧 WAITING_ACCEPT（未接单）        → 新 WAITING
 *  旧 ONGOING（进行中）               → 新 IN_PROGRESS
 */
function canEdit(item: ConsultationListItem) {
  return item.status === 'WAITING' && item.assignment.status !== 'TRANSFERRING'
}

/** 01B §3.5：已接单待开始（ACCEPTED）才能开始 */
function canStart(item: ConsultationListItem) {
  return item.status === 'ACCEPTED'
}

function canFinish(item: ConsultationListItem) {
  return item.status === 'IN_PROGRESS'
}

/** 01B §3.16：WAITING 不可进（未接单）；其余状态均可进入（已结束/已取消仅可查看） */
function canEnterRoom(item: ConsultationListItem) {
  return item.status !== 'WAITING'
}

/** 01B §3.7：取消允许 WAITING / ACCEPTED */
function canCancel(item: ConsultationListItem) {
  return item.status === 'WAITING' || item.status === 'ACCEPTED'
}

/** 未结束的会诊都可追加参与人 */
function canAddParticipants(item: ConsultationListItem) {
  return item.status !== 'FINISHED' && item.status !== 'CANCELLED'
}

// —— 值班承接队列动作（规格 11）——

/** 待会诊（WAITING + assignment PENDING）才显示「会诊」按钮 */
function canAccept(item: ConsultationListItem) {
  return item.status === 'WAITING' && item.assignment.status === 'PENDING'
}

/** 01B §3.12：转交只能由当前负责人发起（承接状态 ACCEPTED 且会诊未结束） */
function canHandoff(item: ConsultationListItem) {
  return (
    item.assignment.status === 'ACCEPTED' &&
    (item.status === 'ACCEPTED' || item.status === 'IN_PROGRESS')
  )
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
  acceptingId.value = String(item.id)
  try {
    const result = await acceptConsultation(String(item.id), { version: item.version })
    acceptVisible.value = false
    ElMessage.success(`已接下会诊 ${item.consultNo}，正在进入会诊室`)
    await refreshAll()
    // 接单成功后进入会诊室（workspace.joinUrl → join-link 补签后跳转）
    await gotoRoom(result.id)
  } catch (error) {
    showActionError(error)
  } finally {
    acceptingId.value = null
  }
}

async function openHandoff(item: ConsultationListItem) {
  handoffItem.value = item
  handoffTargetId.value = ''
  handoffReason.value = ''
  handoffVisible.value = true
  try {
    const page = await fetchConsultationDoctors({ pageNum: 1, pageSize: 100 })
    const matched = page.list.filter((d) => d.deptName?.includes(item.targetDeptName))
    handoffDoctors.value = matched.length > 0 ? matched : page.list
  } catch (error) {
    showActionError(error)
  }
}
async function handleHandoffConfirm() {
  const item = handoffItem.value
  if (!item) {
    return
  }
  if (!handoffTargetId.value) {
    ElMessage.warning('请选择接收医生')
    return
  }
  if (!handoffReason.value.trim()) {
    ElMessage.warning('请填写转交原因')
    return
  }
  handoffSubmitting.value = true
  try {
    await createConsultationHandover(String(item.id), {
      targetDoctorId: handoffTargetId.value,
      reason: handoffReason.value.trim(),
      version: item.version,
    })
    handoffVisible.value = false
    ElMessage.success(`已发起转交 ${item.consultNo}，接收方确认后生效`)
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    handoffSubmitting.value = false
  }
}

/** 请求协调 —— 超时后通知兜底值班人（01B §3.15），联系人信息不得伪造 */
async function requestCoordination(item: ConsultationListItem) {
  try {
    const result = await requestConsultationCoordination(String(item.id), {})
    if (result.notifiedCount > 0) {
      ElMessage.success(`已通知 ${result.notifiedCount} 位兜底值班人，请留意接听`)
    } else {
      ElMessage.warning('当前会诊未配置兜底值班人，协调请求未送达')
    }
  } catch (error) {
    showActionError(error)
  }
}

/** 01B §3.13/3.14：转交中（TRANSFERRING）由接收方接受或拒绝 */
function canAcceptHandover(item: ConsultationListItem) {
  return item.assignment.status === 'TRANSFERRING'
}

async function handleAcceptHandover(item: ConsultationListItem) {
  if (handoverAcceptingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认接受「${item.patientName}」的会诊转交？接受后由您负责该会诊。`,
      '接受转交',
      { confirmButtonText: '接受', cancelButtonText: '取消', type: 'warning' },
    )
  } catch {
    return
  }
  handoverAcceptingId.value = String(item.id)
  try {
    await acceptConsultationHandover(String(item.id), { version: item.version })
    ElMessage.success(`已接受转交 ${item.consultNo}`)
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    handoverAcceptingId.value = null
  }
}

function openRejectHandover(item: ConsultationListItem) {
  rejectItem.value = item
  rejectReason.value = ''
  rejectVisible.value = true
}

async function handleRejectHandoverConfirm() {
  const item = rejectItem.value
  if (!item) {
    return
  }
  const reason = rejectReason.value.trim()
  if (!reason) {
    ElMessage.warning('请填写拒绝原因')
    return
  }
  rejectSubmitting.value = true
  try {
    await rejectConsultationHandover(String(item.id), { version: item.version, reason })
    rejectVisible.value = false
    ElMessage.success(`已拒绝转交 ${item.consultNo}`)
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    rejectSubmitting.value = false
  }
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
  detailId.value = String(item.id)
  detailVisible.value = true
}

/** 编辑前先拉详情：列表项不返回完整可编辑字段（01B §3.10） */
async function openEdit(item: ConsultationListItem) {
  try {
    editItem.value = await fetchConsultationDetail(Number(item.id))
    editVisible.value = true
  } catch (error) {
    showActionError(error)
  }
}

function openOpinion(item: ConsultationListItem) {
  opinionItem.value = item
  opinionVisible.value = true
}

function openParticipants(item: ConsultationListItem) {
  participantItem.value = item
  participantVisible.value = true
}

/** 修改会诊单：01B §3.4 只接受 ID 与 version，医生按姓名反查 ID 后再提交 */
async function handleUpdateConsultation(form: ConsultationForm) {
  const item = editItem.value
  if (!item || savingEdit.value) {
    return
  }
  savingEdit.value = true
  try {
    const payload: ConsultationUpdatePayload = { version: item.version }
    const title = form.chiefComplaint.trim()
    if (title) {
      payload.title = title
    }
    if (form.note.trim()) {
      payload.remark = form.note.trim()
    }
    const doctorName = form.doctorName.trim()
    if (doctorName) {
      const page = await fetchConsultationDoctors({
        keyword: doctorName,
        pageNum: 1,
        pageSize: 20,
      })
      const hit = page.list.find((doctor) => doctor.name === doctorName)
      if (hit) {
        payload.targetDoctorId = hit.userId
        payload.targetOrgId = hit.orgId
        payload.targetDeptId = hit.deptId
      }
    }
    await updateConsultation(String(item.id), payload)
    editVisible.value = false
    ElMessage.success('会诊信息已更新')
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    savingEdit.value = false
  }
}

/** 开始会诊：先调 01B /start，再进入会诊室 */
async function handleStart(item: ConsultationListItem) {
  if (actingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(`确认开始患者「${item.patientName}」的会诊？`, '开始会诊', {
      confirmButtonText: '开始',
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  actingId.value = String(item.id)
  try {
    await startConsultation(String(item.id))
    ElMessage.success(`会诊 ${item.consultNo} 已开始`)
    await refreshAll()
    enterRoom(item)
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

/** 结束会诊 · POST /consultations/{id}/finish（01B §3.6） */
async function handleFinish(item: ConsultationListItem) {
  if (actingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(`确认结束患者「${item.patientName}」的会诊？`, '结束会诊', {
      confirmButtonText: '结束',
      cancelButtonText: '取消',
      type: 'warning',
    })
  } catch {
    return
  }
  actingId.value = String(item.id)
  try {
    await finishConsultation(String(item.id))
    ElMessage.success(`会诊 ${item.consultNo} 已结束`)
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

/** 取消会诊 · POST /consultations/{id}/cancel（01B §3.7） */
async function handleCancel(item: ConsultationListItem) {
  if (actingId.value !== null) {
    return
  }
  try {
    await ElMessageBox.confirm(`确认取消患者「${item.patientName}」的会诊？`, '取消会诊', {
      confirmButtonText: '取消会诊',
      cancelButtonText: '返回',
      type: 'warning',
    })
  } catch {
    return
  }
  actingId.value = String(item.id)
  try {
    await cancelConsultation(String(item.id))
    ElMessage.success(`会诊 ${item.consultNo} 已取消`)
    await refreshAll()
  } catch (error) {
    showActionError(error)
  } finally {
    actingId.value = null
  }
}

function enterRoom(item: ConsultationListItem) {
  if (item.status === 'FINISHED' || item.status === 'CANCELLED') {
    // 已结束 / 已取消：会诊室已关闭，进入主系统只读工作区
    void router.push({ name: 'consultation-room', params: { id: String(item.id) } })
    return
  }
  void gotoRoom(String(item.id))
}

/** 统一入会：解析 workspace.joinUrl，为 null 时 join-link 补签，再跳会诊室前端。 */
async function gotoRoom(id: string) {
  if (enteringId.value !== null) {
    return
  }
  enteringId.value = id
  try {
    await enterConsultationRoom(id)
  } catch (error) {
    showActionError(error)
    // 入会链接暂不可用时退回只读工作区，用户可在其中重试入会
    await router.push({ name: 'consultation-room', params: { id } })
  } finally {
    enteringId.value = null
  }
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

      <!-- 搜索筛选（01B §3.1：keyword / status / source） -->
      <div class="cq-filters">
        <el-input
          v-model="keyword"
          class="cq-filters__keyword"
          placeholder="搜索会诊编号 / 患者姓名 / 主诉"
          clearable
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        />
        <el-select
          v-model="statusFilter"
          class="cq-filters__select"
          placeholder="会诊状态"
          clearable
          @change="handleSearch"
        >
          <el-option
            v-for="opt in CONSULTATION_LIST_STATUS_OPTIONS"
            :key="opt.value"
            :label="opt.label"
            :value="opt.value"
          />
        </el-select>
        <el-select
          v-model="sourceFilter"
          class="cq-filters__select"
          placeholder="来源"
          clearable
          @change="handleSearch"
        >
          <el-option
            v-for="opt in CONSULTATION_SOURCE_OPTIONS"
            :key="opt.value"
            :label="opt.label"
            :value="opt.value"
          />
        </el-select>
        <el-button type="primary" @click="handleSearch">查询</el-button>
        <el-button @click="handleResetFilter">重置</el-button>
      </div>

      <!-- 列表 -->
      <div v-loading="loading" class="consultation-list">
        <article
          v-for="item in consultations"
          :key="item.id"
          class="consultation-card"
          :class="{ 'consultation-card--overdue': isOverdue(item) }"
        >
          <header class="consultation-card__head">
            <h3 class="consultation-card__name">
              {{ item.patientName || '未录入' }}
              <span class="consultation-card__gender">
                {{ genderText(item) }} · {{ ageText(item) }}
              </span>
            </h3>
            <div class="consultation-card__tags">
              <!-- 超时红标（01B slaStatus 实时计算） -->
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
            {{ item.consultNo }} · {{ item.applicantOrgName }} / {{ item.targetOrgName }} /
            {{ item.targetDeptName }} · {{ createdAtText(item) }}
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
                <template v-if="assignedAtText(item)"> · {{ assignedAtText(item) }}</template>
              </span>
            </div>
            <!-- 超时兜底联系人（未配置时明确显示，不伪造） -->
            <div v-if="isOverdue(item)" class="cq-duty-info__row cq-duty-info__row--overdue">
              <span class="cq-duty-info__label">兜底联系人</span>
              <span class="cq-duty-info__value">
                <template v-if="item.assignment.fallbackDoctorName">
                  {{ item.assignment.fallbackDoctorName }} ·
                  {{ item.assignment.fallbackDoctorPhone || '未提供电话' }}
                </template>
                <template v-else>未配置</template>
              </span>
            </div>
          </div>

          <div class="consultation-card__meta-row">
            <p class="consultation-card__applicant">
              申请人：{{ item.applicantName || '—' }} · 指定医生：{{
                item.targetDoctorName || '未指定（值班自动分配）'
              }}
            </p>
            <div class="consultation-card__links">
              <el-button link type="primary" @click="openDetail(item)">详情</el-button>
              <el-button link type="primary" @click="openOpinion(item)">过程意见</el-button>
            </div>
          </div>

          <!-- 动作区（步骤 4-6） -->
          <div class="consultation-card__actions">
            <!-- 已接单/进行中/已结束/已取消 → 都能进会诊室（01B §3.16） -->
            <template v-if="canEnterRoom(item)">
              <el-button
                v-if="item.status === 'IN_PROGRESS'"
                type="primary"
                size="small"
                :loading="enteringId === String(item.id)"
                @click="enterRoom(item)"
              >
                进入会诊室
              </el-button>
              <el-button
                v-else
                link
                type="primary"
                :loading="enteringId === String(item.id)"
                @click="enterRoom(item)"
              >
                {{ enterRoomLabel(item) }}
              </el-button>
            </template>

            <!-- 待会诊 tab 的动作 -->
            <template v-if="canAccept(item)">
              <el-button
                type="primary"
                size="small"
                :loading="acceptingId === String(item.id)"
                @click="openAccept(item)"
              >
                会诊
              </el-button>
            </template>
            <!-- 超时请求协调（01B §3.15） -->
            <el-button
              v-if="canAccept(item) && isOverdue(item)"
              type="danger"
              size="small"
              plain
              @click="requestCoordination(item)"
            >
              请求协调
            </el-button>

            <!-- 当前负责人可转交（01B §3.12） -->
            <template v-if="canHandoff(item)">
              <el-button type="warning" size="small" plain @click="openHandoff(item)">
                转交
              </el-button>
            </template>

            <!-- 转交中：接收方接受 / 拒绝（01B §3.13/3.14） -->
            <template v-if="canAcceptHandover(item)">
              <span class="consultation-card__divider" />
              <el-button
                type="primary"
                size="small"
                :loading="handoverAcceptingId === String(item.id)"
                @click="handleAcceptHandover(item)"
              >
                接受转交
              </el-button>
              <el-button type="danger" size="small" plain @click="openRejectHandover(item)">
                拒绝转交
              </el-button>
            </template>

            <!-- 原有动作 -->
            <template v-if="canStart(item) || canFinish(item) || canCancel(item)">
              <span class="consultation-card__divider" />
              <el-button
                v-if="canStart(item)"
                type="primary"
                size="small"
                :loading="actingId === String(item.id)"
                @click="handleStart(item)"
              >
                开始会诊
              </el-button>
              <el-button
                v-if="canFinish(item)"
                type="success"
                size="small"
                :loading="actingId === String(item.id)"
                @click="handleFinish(item)"
              >
                结束会诊
              </el-button>
              <el-button
                v-if="canCancel(item)"
                type="danger"
                size="small"
                plain
                :loading="actingId === String(item.id)"
                @click="handleCancel(item)"
              >
                取消会诊
              </el-button>
            </template>

            <template v-if="canEdit(item)">
              <span class="consultation-card__divider" />
              <el-button link type="primary" @click="openEdit(item)">编辑</el-button>
            </template>
            <template v-if="canAddParticipants(item)">
              <el-button link type="primary" @click="openParticipants(item)">追加参与人</el-button>
            </template>
          </div>
        </article>

        <div v-if="!loading && consultations.length === 0" class="consultation-empty">
          <el-empty description="暂无符合条件的会诊申请" :image-size="72" />
        </div>
      </div>

      <!-- 分页（01B §3.1 pageNum / pageSize，pageSize 上限 100） -->
      <div v-if="total > 0" class="cq-pagination">
        <el-pagination
          :current-page="pageNum"
          :page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @current-change="handlePageChange"
          @size-change="handleSizeChange"
        />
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

    <!-- 转交弹框（01B §3.12：targetDoctorId / targetQueueId 二选一 + reason ≤200） -->
    <el-dialog
      v-model="handoffVisible"
      title="转交会诊"
      width="480px"
      :close-on-click-modal="false"
    >
      <template v-if="handoffItem">
        <p class="cq-dialog__target">
          接收科室：
          <strong>{{ handoffItem.targetDeptName }}</strong>
        </p>
        <el-form label-width="90px" class="cq-dialog__form">
          <el-form-item label="接收医生" required>
            <el-select
              v-model="handoffTargetId"
              placeholder="选择接收医生"
              class="cq-dialog__full"
              filterable
            >
              <el-option
                v-for="doctor in handoffDoctors"
                :key="doctor.userId"
                :label="`${doctor.name}${doctor.jobTitle ? `（${doctor.jobTitle}）` : ''}`"
                :value="doctor.userId"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="转交原因" required>
            <el-input
              v-model="handoffReason"
              type="textarea"
              :rows="3"
              placeholder="简要说明转交原因，如：当前科室人手紧张、该患者需专科医生跟进等"
              maxlength="200"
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

    <!-- 拒绝转交弹框（01B §3.14：reason ≤200） -->
    <el-dialog
      v-model="rejectVisible"
      title="拒绝转交"
      width="440px"
      :close-on-click-modal="false"
    >
      <el-form label-width="90px" class="cq-dialog__form">
        <el-form-item label="拒绝原因" required>
          <el-input
            v-model="rejectReason"
            type="textarea"
            :rows="3"
            placeholder="请说明拒绝接收的原因，如：当前正在手术、专科领域不符等"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="rejectVisible = false">取消</el-button>
        <el-button type="danger" :loading="rejectSubmitting" @click="handleRejectHandoverConfirm">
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
    <ConsultationOpinionDrawer v-model="opinionVisible" :consultation="opinionItem" />
    <ConsultationParticipantDialog
      v-model="participantVisible"
      :consultation="participantItem"
      @saved="refreshAll"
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

/* 搜索筛选栏（01B §3.1） */
.cq-filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);

  &__keyword {
    width: 280px;
  }

  &__select {
    width: 140px;
  }
}

/* 分页（01B §3.1 pageNum / pageSize） */
.cq-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: var(--spacing-md);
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

/* 卡片：超时视觉强化 */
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
