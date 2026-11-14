<!-- 床位管理抽屉：人工执行床位状态变化的统一入口（绑定/换人/转床/解绑/报修/设备管理），并展示操作日志 -->
<script setup lang="ts">
import type {
  BedBoundDevice,
  BedListItem,
  BedOpLog,
  BindBedDevicePayload,
} from '@/shared/api/bed-overview-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import {
  BED_OP_LABELS,
  bindBedDevice,
  fetchBedDevices,
  fetchBedOpLogs,
  fetchBindableDevices,
  unbindBedDevice,
  unbindBedPatient,
} from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'
import BindPatientDialog from './BindPatientDialog.vue'
import MaintenanceDialog from './MaintenanceDialog.vue'
import TransferBedDialog from './TransferBedDialog.vue'

const props = defineProps<{
  modelValue: boolean
  bed: BedListItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  changed: []
}>()

const SEVERITY_META: Record<string, { label: string; type: 'danger' | 'warning' | 'info' }> = {
  CRITICAL: { label: '危重', type: 'danger' },
  URGENT: { label: '紧急', type: 'warning' },
  GENERAL: { label: '一般', type: 'info' },
}

const STATUS_META: Record<string, { label: string; type: 'success' | 'warning' | 'info' }> = {
  AVAILABLE: { label: '空闲', type: 'info' },
  OCCUPIED: { label: '已占用', type: 'success' },
  MAINTENANCE: { label: '维修中', type: 'warning' },
}

const DEVICE_STATUS_LABELS: Record<string, string> = {
  BOUND: '已绑定',
  IN_USE: '使用中',
  MAINTENANCE: '维修中',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const statusMeta = computed(() => (props.bed ? STATUS_META[props.bed.status] : undefined))

const devices = ref<BedBoundDevice[]>([])
const deviceLoading = ref(false)
const opLogs = ref<BedOpLog[]>([])
const logsLoading = ref(false)
const actionSubmitting = ref(false)

/** 患者操作弹窗 */
const bindVisible = ref(false)
const bindMode = ref<'bind' | 'replace'>('bind')
const transferVisible = ref(false)
const maintenanceVisible = ref(false)
const maintenanceMode = ref<'start' | 'finish'>('start')

/** 设备绑定（仅占用床位） */
const bindableDevices = ref<BindBedDevicePayload[]>([])
const bindableLoading = ref(false)
const selectedDeviceCode = ref('')

watch(
  () => props.modelValue,
  (opened) => {
    if (opened) {
      void refreshDevices()
      void refreshLogs()
      void loadBindableDevices()
    }
  },
)

async function refreshDevices() {
  if (!props.bed) {
    return
  }
  deviceLoading.value = true
  try {
    devices.value = await fetchBedDevices(props.bed.id)
  } catch (error) {
    devices.value = []
    showActionError(error)
  } finally {
    deviceLoading.value = false
  }
}

async function refreshLogs() {
  if (!props.bed) {
    return
  }
  logsLoading.value = true
  try {
    opLogs.value = await fetchBedOpLogs(props.bed.id)
  } catch (error) {
    opLogs.value = []
    showActionError(error)
  } finally {
    logsLoading.value = false
  }
}

async function loadBindableDevices() {
  bindableLoading.value = true
  try {
    bindableDevices.value = await fetchBindableDevices()
  } catch (error) {
    bindableDevices.value = []
    showActionError(error)
  } finally {
    bindableLoading.value = false
  }
}

/** 操作完成后的统一收口：刷新列表（父级）、设备与日志 */
function handleOpConfirmed() {
  emit('changed')
  void refreshDevices()
  void refreshLogs()
}

function openBind(mode: 'bind' | 'replace') {
  bindMode.value = mode
  bindVisible.value = true
}

function openMaintenance(mode: 'start' | 'finish') {
  maintenanceMode.value = mode
  maintenanceVisible.value = true
}

/** 解绑出院：占用 → 空闲，需二次确认 */
async function handleUnbind() {
  if (!props.bed) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认患者「${props.bed.patient?.name ?? ''}」办理出院并释放床位 ${props.bed.bedNo}？`,
      '解绑出院',
      { confirmButtonText: '确认出院', cancelButtonText: '返回', type: 'warning' },
    )
  } catch {
    return
  }
  actionSubmitting.value = true
  try {
    await unbindBedPatient(props.bed.id)
    ElMessage.success('床位已释放为空闲')
    handleOpConfirmed()
  } catch (error) {
    showActionError(error)
  } finally {
    actionSubmitting.value = false
  }
}

async function handleBindDevice() {
  if (!props.bed || !selectedDeviceCode.value) {
    ElMessage.warning('请先选择要绑定的设备')
    return
  }
  const device = bindableDevices.value.find((item) => item.code === selectedDeviceCode.value)
  if (!device) {
    return
  }
  actionSubmitting.value = true
  try {
    await bindBedDevice(props.bed.id, device)
    ElMessage.success(`设备 ${device.code} 已绑定`)
    selectedDeviceCode.value = ''
    handleOpConfirmed()
  } catch (error) {
    showActionError(error)
  } finally {
    actionSubmitting.value = false
  }
}

async function handleUnbindDevice(device: BedBoundDevice) {
  if (!props.bed) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认解绑设备「${device.typeLabel} ${device.code}」？`,
      '解绑设备',
      { confirmButtonText: '确认解绑', cancelButtonText: '返回', type: 'warning' },
    )
  } catch {
    return
  }
  actionSubmitting.value = true
  try {
    await unbindBedDevice(props.bed.id, device.id)
    ElMessage.success('设备已解绑')
    handleOpConfirmed()
  } catch (error) {
    showActionError(error)
  } finally {
    actionSubmitting.value = false
  }
}
</script>

<template>
  <el-drawer
    v-model="visible"
    :title="bed ? `床位管理 · ${bed.bedNo}` : '床位管理'"
    size="440px"
    :destroy-on-close="false"
  >
    <template v-if="bed">
      <!-- 基本信息 -->
      <el-descriptions :column="2" size="small" border>
        <el-descriptions-item label="所属医院" :span="2">{{ bed.hospital }}</el-descriptions-item>
        <el-descriptions-item label="科室">{{ bed.deptName }}</el-descriptions-item>
        <el-descriptions-item label="状态">
          <el-tag :type="statusMeta?.type ?? 'info'" size="small">
            {{ statusMeta?.label ?? bed.status }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item v-if="bed.status === 'OCCUPIED'" label="当前患者" :span="2">
          <span class="bmd-patient">{{ bed.patient?.name ?? '—' }}</span>
          <el-tag
            v-if="bed.patient"
            :type="SEVERITY_META[bed.patient.severity]?.type ?? 'info'"
            size="small"
            class="bmd-patient__tag"
          >
            {{ SEVERITY_META[bed.patient.severity]?.label ?? bed.patient.severity }}
          </el-tag>
        </el-descriptions-item>
      </el-descriptions>

      <!-- 状态操作区：按当前状态动态展示可执行操作 -->
      <section class="bmd-section">
        <h4 class="bmd-section__title">状态操作</h4>
        <div class="bmd-actions">
          <template v-if="bed.status === 'AVAILABLE'">
            <el-button type="primary" @click="openBind('bind')">绑定患者</el-button>
            <el-button type="warning" plain @click="openMaintenance('start')">报修</el-button>
          </template>
          <template v-else-if="bed.status === 'OCCUPIED'">
            <el-button type="primary" plain @click="openBind('replace')">床位换人</el-button>
            <el-button type="primary" plain @click="transferVisible = true">患者转床</el-button>
            <el-button
              type="danger"
              plain
              :loading="actionSubmitting"
              @click="handleUnbind"
            >
              解绑出院
            </el-button>
          </template>
          <template v-else>
            <el-button type="success" @click="openMaintenance('finish')">维修完成</el-button>
          </template>
        </div>
      </section>

      <!-- 设备区：仅占用床位支持设备绑定/解绑 -->
      <section v-if="bed.status === 'OCCUPIED'" class="bmd-section">
        <h4 class="bmd-section__title">绑定设备</h4>
        <div v-loading="deviceLoading" class="bmd-devices">
          <el-empty v-if="!devices.length && !deviceLoading" description="暂无绑定设备" :image-size="56" />
          <div v-for="device in devices" :key="device.id" class="bmd-device">
            <span class="bmd-device__name">{{ device.typeLabel }} {{ device.code }}</span>
            <el-tag size="small" type="info">{{ DEVICE_STATUS_LABELS[device.status] }}</el-tag>
            <el-button link type="danger" size="small" @click="handleUnbindDevice(device)">
              解绑
            </el-button>
          </div>
        </div>
        <div class="bmd-device-bind">
          <el-select
            v-model="selectedDeviceCode"
            v-loading="bindableLoading"
            class="bmd-device-bind__select"
            filterable
            placeholder="选择空闲设备"
          >
            <el-option
              v-for="item in bindableDevices"
              :key="item.code"
              :label="`${item.typeLabel} ${item.code}`"
              :value="item.code"
            />
          </el-select>
          <el-button type="primary" plain :loading="actionSubmitting" @click="handleBindDevice">
            绑定
          </el-button>
        </div>
      </section>

      <!-- 操作日志 -->
      <section class="bmd-section">
        <h4 class="bmd-section__title">操作记录</h4>
        <div v-loading="logsLoading" class="bmd-logs">
          <el-empty v-if="!opLogs.length && !logsLoading" description="暂无操作记录" :image-size="56" />
          <el-timeline v-else>
            <el-timeline-item
              v-for="log in opLogs"
              :key="log.id"
              :timestamp="`${log.createdAt} · ${log.operator}`"
              placement="top"
            >
              <b class="bmd-log__action">{{ BED_OP_LABELS[log.action] }}</b>
              <p class="bmd-log__detail">{{ log.detail }}</p>
            </el-timeline-item>
          </el-timeline>
        </div>
      </section>

      <!-- 操作弹窗 -->
      <BindPatientDialog v-model="bindVisible" :bed="bed" :mode="bindMode" @confirmed="handleOpConfirmed" />
      <TransferBedDialog v-model="transferVisible" :bed="bed" @confirmed="handleOpConfirmed" />
      <MaintenanceDialog
        v-model="maintenanceVisible"
        :bed="bed"
        :mode="maintenanceMode"
        @confirmed="handleOpConfirmed"
      />
    </template>
  </el-drawer>
</template>

<style scoped lang="scss">
.bmd-patient {
  font-weight: 600;
  color: var(--el-text-color-primary);

  &__tag {
    margin-left: var(--spacing-sm);
  }
}

.bmd-section {
  margin-top: var(--spacing-lg);

  &__title {
    margin: 0 0 var(--spacing-sm);
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }
}

.bmd-actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.bmd-devices {
  min-height: 32px;
}

.bmd-device {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding: var(--spacing-xs) 0;

  &__name {
    flex: 1;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }
}

.bmd-device-bind {
  display: flex;
  gap: var(--spacing-sm);
  margin-top: var(--spacing-sm);

  &__select {
    flex: 1;
  }
}

.bmd-logs {
  max-height: 320px;
  overflow-y: auto;
}

.bmd-log__action {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-primary);
}

.bmd-log__detail {
  margin: 4px 0 0;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}
</style>
