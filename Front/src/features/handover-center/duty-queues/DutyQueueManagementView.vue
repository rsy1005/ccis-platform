<!-- 路由 /handover/duty-queues · 值班队列管理：队列查询/新增/编辑/启停，服务于远程会诊值班分派 -->
<script setup lang="ts">
import type {
  ConsultationDoctor,
  ConsultationDutyQueue,
  DutyQueueCreatePayload,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import {
  createDutyQueue,
  fetchConsultationDoctors,
  fetchDutyQueues,
  updateDutyQueue,
  updateDutyQueueStatus,
} from '@/shared/api/consultation-api'

const SOURCE_OPTIONS = [
  { value: 'ALL', label: '全部来源' },
  { value: 'GRASSROOTS', label: '基层' },
  { value: 'HOSPITAL', label: '医院' },
  { value: 'AMBULANCE', label: '救护车' },
  { value: 'EMERGENCY', label: '急救中心' },
]

const queues = ref<ConsultationDutyQueue[]>([])
const loading = ref(false)
const keyword = ref('')
const orgFilter = ref('')
const enabledOnly = ref(false)
const statusLoadingId = ref<string | null>(null)

const doctors = ref<ConsultationDoctor[]>([])

const dialogVisible = ref(false)
const submitting = ref(false)
const editingId = ref<string | null>(null)
const form = reactive({
  name: '',
  orgId: '',
  deptId: '',
  source: 'ALL',
  confirmLimitMinutes: 30,
  fallbackDoctorId: '',
  adminUserIds: '',
})

const orgOptions = computed(() => {
  const map = new Map<string, string>()
  doctors.value.forEach((doc) => {
    if (doc.orgId) {
      map.set(doc.orgId, doc.orgName ?? doc.orgId)
    }
  })
  return Array.from(map, ([orgId, orgName]) => ({ orgId, orgName }))
})

const deptOptions = computed(() => {
  const map = new Map<string, string>()
  doctors.value
    .filter((doc) => !form.orgId || doc.orgId === form.orgId)
    .forEach((doc) => {
      if (doc.deptId) {
        map.set(doc.deptId, doc.deptName ?? doc.deptId)
      }
    })
  return Array.from(map, ([deptId, deptName]) => ({ deptId, deptName }))
})

const fallbackOptions = computed(() =>
  doctors.value.filter(
    (doc) =>
      (!form.orgId || doc.orgId === form.orgId) && (!form.deptId || doc.deptId === form.deptId),
  ),
)

const visibleQueues = computed(() => {
  const name = keyword.value.trim()
  return queues.value.filter((queue) => {
    if (orgFilter.value && queue.orgId !== orgFilter.value) {
      return false
    }
    if (enabledOnly.value && !queue.enabled) {
      return false
    }
    if (name && !queue.name.includes(name)) {
      return false
    }
    return true
  })
})

function sourceLabel(value: string): string {
  return SOURCE_OPTIONS.find((item) => item.value === value)?.label ?? value
}

/** 队列列表 · GET /duty-queues（01B §3.15） */
async function loadQueues() {
  loading.value = true
  try {
    const result = await fetchDutyQueues({
      orgId: orgFilter.value || undefined,
      enabledOnly: enabledOnly.value,
    })
    queues.value = result.list
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '值班队列加载失败')
  } finally {
    loading.value = false
  }
}

/** 机构/科室/医生下拉数据来自可呼医生名录 */
async function loadDoctors() {
  try {
    const page = await fetchConsultationDoctors({ pageNum: 1, pageSize: 100 })
    doctors.value = page.list
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '医生名录加载失败')
  }
}

function openCreate() {
  editingId.value = null
  form.name = ''
  form.orgId = ''
  form.deptId = ''
  form.source = 'ALL'
  form.confirmLimitMinutes = 30
  form.fallbackDoctorId = ''
  form.adminUserIds = ''
  dialogVisible.value = true
}

function openEdit(queue: ConsultationDutyQueue) {
  editingId.value = queue.id
  form.name = queue.name
  form.orgId = queue.orgId
  form.deptId = queue.deptId
  form.source = queue.source
  form.confirmLimitMinutes = queue.confirmLimitMinutes
  form.fallbackDoctorId = queue.fallbackDoctor?.doctorId ?? ''
  form.adminUserIds = queue.adminUserIds.join(',')
  dialogVisible.value = true
}

function buildPayload(): DutyQueueCreatePayload {
  return {
    name: form.name.trim(),
    orgId: form.orgId,
    deptId: form.deptId || undefined,
    source: form.source,
    confirmLimitMinutes: Number(form.confirmLimitMinutes) || 30,
    fallbackDoctorId: form.fallbackDoctorId || undefined,
    adminUserIds: form.adminUserIds
      .split(',')
      .map((id) => id.trim())
      .filter(Boolean),
  }
}

/** 新增 / 修改 · POST /duty-queues、PUT /duty-queues/{id}（01B §3.15） */
async function handleSubmit() {
  if (!form.name.trim()) {
    ElMessage.warning('请填写队列名称')
    return
  }
  if (!form.orgId) {
    ElMessage.warning('请选择所属机构')
    return
  }
  submitting.value = true
  try {
    const payload = buildPayload()
    if (editingId.value) {
      await updateDutyQueue(editingId.value, payload)
      ElMessage.success('值班队列已更新')
    } else {
      await createDutyQueue(payload)
      ElMessage.success('值班队列已创建')
    }
    dialogVisible.value = false
    await loadQueues()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '保存失败')
  } finally {
    submitting.value = false
  }
}

/** 启停 · PUT /duty-queues/{id}/status（01B §3.15） */
function onToggle(queue: ConsultationDutyQueue, value: unknown) {
  void handleToggle(queue, Boolean(value))
}

async function handleToggle(queue: ConsultationDutyQueue, enabled: boolean) {
  statusLoadingId.value = queue.id
  try {
    const result = await updateDutyQueueStatus(queue.id, enabled)
    queue.enabled = result.enabled
    ElMessage.success(result.enabled ? '队列已启用' : '队列已停用')
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '操作失败')
  } finally {
    statusLoadingId.value = null
  }
}

onMounted(async () => {
  await Promise.all([loadDoctors(), loadQueues()])
})
</script>

<template>
  <section v-loading="loading" class="feature-page duty-queue-view">
    <header class="page-header">
      <div>
        <h1 class="page-title">值班队列</h1>
        <p class="page-subtitle">配置各机构/科室的当班医生与兜底联系人，发起会诊未指定医生时按队列分派</p>
      </div>
      <el-button type="primary" @click="openCreate">新增队列</el-button>
    </header>

    <div class="filter-bar">
      <el-input
        v-model="keyword"
        class="filter-bar__search"
        clearable
        placeholder="搜索队列名称"
      />
      <el-select v-model="orgFilter" class="filter-bar__select" clearable placeholder="所属机构">
        <el-option
          v-for="org in orgOptions"
          :key="org.orgId"
          :label="org.orgName"
          :value="org.orgId"
        />
      </el-select>
      <el-checkbox v-model="enabledOnly" @change="loadQueues">仅看启用</el-checkbox>
      <el-button @click="loadQueues">查询</el-button>
    </div>

    <el-table :data="visibleQueues" border stripe>
      <el-table-column label="队列名称" prop="name" min-width="190" />
      <el-table-column label="机构 / 科室" min-width="170">
        <template #default="{ row }">
          <div>{{ row.orgName || '未配置' }}</div>
          <div class="cell-sub">{{ row.deptName || '未指定科室' }}</div>
        </template>
      </el-table-column>
      <el-table-column label="来源" width="100">
        <template #default="{ row }">{{ sourceLabel(row.source) }}</template>
      </el-table-column>
      <el-table-column label="待确认时限" width="110">
        <template #default="{ row }">{{ row.confirmLimitMinutes }} 分钟</template>
      </el-table-column>
      <el-table-column label="当班人员" min-width="150">
        <template #default="{ row }">
          {{ row.onDuty.length ? row.onDuty.map((item: { name: string }) => item.name).join('、') : '暂无当班' }}
        </template>
      </el-table-column>
      <el-table-column label="兜底联系人" min-width="140">
        <template #default="{ row }">
          <template v-if="row.fallbackDoctor">
            <div>{{ row.fallbackDoctor.name }}</div>
            <div class="cell-sub">{{ row.fallbackDoctor.phone }}</div>
          </template>
          <span v-else class="cell-empty">未配置</span>
        </template>
      </el-table-column>
      <el-table-column label="启用" width="90">
        <template #default="{ row }">
          <el-switch
            :model-value="row.enabled"
            :loading="statusLoadingId === row.id"
            @change="onToggle(row, $event)"
          />
        </template>
      </el-table-column>
      <el-table-column label="操作" width="90" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
        </template>
      </el-table-column>
      <template #empty>
        <span class="cell-empty">暂无值班队列</span>
      </template>
    </el-table>

    <el-dialog
      v-model="dialogVisible"
      :title="editingId ? '编辑值班队列' : '新增值班队列'"
      width="560px"
    >
      <el-form label-width="96px">
        <el-form-item label="队列名称" required>
          <el-input v-model="form.name" maxlength="40" show-word-limit />
        </el-form-item>
        <el-form-item label="所属机构" required>
          <el-select
            v-model="form.orgId"
            class="form-full"
            placeholder="请选择机构"
            @change="form.deptId = ''"
          >
            <el-option
              v-for="org in orgOptions"
              :key="org.orgId"
              :label="org.orgName"
              :value="org.orgId"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="所属科室">
          <el-select v-model="form.deptId" class="form-full" clearable placeholder="请选择科室">
            <el-option
              v-for="dept in deptOptions"
              :key="dept.deptId"
              :label="dept.deptName"
              :value="dept.deptId"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="适用来源">
          <el-select v-model="form.source" class="form-full">
            <el-option
              v-for="item in SOURCE_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="待确认时限">
          <el-input-number v-model="form.confirmLimitMinutes" :min="5" :max="120" :step="5" />
          <span class="form-unit">分钟</span>
        </el-form-item>
        <el-form-item label="兜底医生">
          <el-select
            v-model="form.fallbackDoctorId"
            class="form-full"
            clearable
            placeholder="不配置则无兜底联系人"
          >
            <el-option
              v-for="doc in fallbackOptions"
              :key="doc.userId"
              :label="`${doc.name}（${doc.deptName}）`"
              :value="doc.userId"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="协调人 ID">
          <el-input v-model="form.adminUserIds" placeholder="多个用户 ID 用英文逗号分隔" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="handleSubmit">保存</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped>
.duty-queue-view {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.page-subtitle {
  margin: 6px 0 0;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.filter-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.filter-bar__search {
  width: 220px;
}

.filter-bar__select {
  width: 180px;
}

.cell-sub {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.cell-empty {
  color: var(--el-text-color-placeholder);
}

.form-full {
  width: 100%;
}

.form-unit {
  margin-left: 8px;
  color: var(--el-text-color-secondary);
}
</style>
