<script setup lang="ts">
import type {
  DepartmentMonitorData,
  DepartmentMonitorTab,
  IcuAlertStatus,
  InterventionRecord,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { mockDepartmentMonitor } from '@/mocks/department-monitor-mock'
import DepartmentAlertCategories from './components/DepartmentAlertCategories.vue'
import DepartmentMonitorFooter from './components/DepartmentMonitorFooter.vue'

const TABS: Array<{ key: DepartmentMonitorTab; label: string }> = [
  { key: 'linkage', label: '重症联动' },
  { key: 'icu', label: 'ICU 重症' },
  { key: 'beds', label: '床位图谱' },
  { key: 'icu-alerts', label: 'ICU 预警筛查' },
]

const ICU_STATUS_TONES: Record<IcuAlertStatus, string> = {
  待复核: 'status--danger',
  处置中: 'status--warning',
  已处置: 'status--success',
}

const router = useRouter()
const data = ref<DepartmentMonitorData | null>(null)
const records = ref<InterventionRecord[]>([])
const activeTab = ref<DepartmentMonitorTab>('linkage')
const loading = ref(false)

const visibleRunRows = computed(() => {
  if (!data.value) {
    return []
  }
  return activeTab.value === 'icu'
    ? data.value.runRows.filter((row) => row.key === 'icu')
    : data.value.runRows
})

const showRunTable = computed(() => activeTab.value === 'linkage' || activeTab.value === 'icu')

/** 前往消息中心查看预警消息 */
function goNotices() {
  void router.push({ path: '/warning/messages', query: { category: '预警' } })
}

/** 打开患者档案详情 */
function goPatientDetail(patientId: number) {
  void router.push(`/patients/${patientId}`)
}

function archive(id: number) {
  records.value = records.value.filter((item) => item.id !== id)
  ElMessage.success('已归档')
}

function review(id: number) {
  const item = records.value.find((record) => record.id === id)
  if (!item || item.status === 'reviewed') {
    return
  }
  item.status = 'reviewed'
  ElMessage.success('已标记复评')
}

async function load() {
  loading.value = true
  try {
    const result = await mockDepartmentMonitor()
    data.value = result
    records.value = result.interventions.map((item) => ({ ...item }))
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="dept-page">
    <header class="page-head">
      <h1 class="page-head__title">科室监控</h1>
      <p class="page-head__desc">科室运行、床位与待干预记录 — 分区展示（演示数据）</p>
    </header>

    <template v-if="data">
      <div class="summary-grid">
        <article class="summary">
          <span class="summary__label">覆盖科室</span>
          <strong class="summary__value">{{ data.summary.coveredDepartments }}</strong>
        </article>
        <article class="summary">
          <span class="summary__label">在床患者</span>
          <strong class="summary__value">{{ data.summary.inpatients }}</strong>
        </article>
        <button type="button" class="summary summary--link" @click="goNotices()">
          <span class="summary__label">未处理预警</span>
          <strong class="summary__value summary__value--danger">
            {{ data.summary.pendingAlerts }}
          </strong>
          <span class="summary__link">查看预警消息 →</span>
        </button>
      </div>

      <DepartmentAlertCategories
        :categories="data.alertCategories"
        @patient-click="goPatientDetail"
      />

      <section class="section">
        <h2 class="section__title">科室运行概况</h2>
        <div class="tabs">
          <button
            v-for="item in TABS"
            :key="item.key"
            type="button"
            class="tab"
            :class="{ 'tab--active': item.key === activeTab }"
            @click="activeTab = item.key"
          >
            {{ item.label }}
          </button>
        </div>

        <div class="panel table-panel">
          <table v-if="showRunTable" class="data-table">
            <thead>
              <tr>
                <th>科室</th>
                <th>院区</th>
                <th>总床</th>
                <th>在床</th>
                <th>预警</th>
                <th>在床率</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in visibleRunRows" :key="row.key">
                <td>
                  <div class="dept-name">{{ row.name }}</div>
                  <div class="dept-code">{{ row.code }}</div>
                </td>
                <td>{{ row.campus }}</td>
                <td>{{ row.totalBeds }}</td>
                <td>{{ row.occupiedBeds }}</td>
                <td>
                  <button
                    v-if="row.alerts > 0"
                    type="button"
                    class="alert-badge"
                    :title="`查看${row.name}预警消息`"
                    @click="goNotices()"
                  >
                    {{ row.alerts }}
                  </button>
                  <span v-else class="alert-badge alert-badge--empty">0</span>
                </td>
                <td class="rate">{{ row.occupancyRate }}%</td>
              </tr>
            </tbody>
          </table>

          <table v-else-if="activeTab === 'beds'" class="data-table">
            <thead>
              <tr>
                <th>科室</th>
                <th>总床</th>
                <th>占用</th>
                <th>预留</th>
                <th>空床</th>
                <th>占用率</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in data.bedRows" :key="row.key">
                <td class="dept-name">{{ row.name }}</td>
                <td>{{ row.totalBeds }}</td>
                <td>{{ row.occupied }}</td>
                <td>{{ row.reserved }}</td>
                <td>{{ row.empty }}</td>
                <td class="rate">{{ row.occupancyRate }}%</td>
              </tr>
            </tbody>
          </table>

          <table v-else class="data-table">
            <thead>
              <tr>
                <th>患者</th>
                <th>预警</th>
                <th>评分</th>
                <th>状态</th>
                <th>时间</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in data.icuAlerts" :key="row.id">
                <td>
                  <button
                    type="button"
                    class="patient-link"
                    @click="goPatientDetail(row.patientId)"
                  >
                    {{ row.patientName }}
                  </button>
                </td>
                <td>{{ row.alert }}</td>
                <td>{{ row.score }}</td>
                <td>
                  <span class="status" :class="ICU_STATUS_TONES[row.status]">
                    {{ row.status }}
                  </span>
                </td>
                <td class="rate">{{ row.occurredAt }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="section">
        <h2 class="section__title">待预测与干预记录</h2>
        <div class="panel intervention-panel">
          <div v-for="item in records" :key="item.id" class="intervention">
            <div class="intervention__main">
              <p class="intervention__head">
                <button
                  type="button"
                  class="patient patient--link"
                  @click="goPatientDetail(item.patientId)"
                >
                  {{ item.patientName }}
                </button>
                <span class="dept">{{ item.department }}</span>
                <span v-if="item.status === 'reviewed'" class="reviewed-tag">已复评</span>
              </p>
              <p class="intervention__note">{{ item.note }}</p>
            </div>
            <div class="intervention__actions">
              <button type="button" class="ghost-btn" @click="archive(item.id)">归档</button>
              <button
                type="button"
                class="ghost-btn"
                :disabled="item.status === 'reviewed'"
                @click="review(item.id)"
              >
                {{ item.status === 'reviewed' ? '已复评' : '复评' }}
              </button>
            </div>
          </div>
          <p v-if="!records.length" class="empty">暂无待干预记录</p>
        </div>
      </section>

      <DepartmentMonitorFooter :tiles="data.monitorTiles" :hygiene="data.hygiene" />
    </template>
  </section>
</template>

<style scoped lang="scss">
.dept-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: #1e293b;
  background: #f5f7fa;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__desc {
  margin: 8px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

.section {
  margin-top: 24px;
}

.section__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
}

.section__title::before {
  width: 3px;
  height: 14px;
  background: #0d9488;
  border-radius: 2px;
  content: '';
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.summary-grid {
  margin-top: 18px;
}

.summary {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 18px;
  font: inherit;
  text-align: left;
  cursor: default;
  background: #f8fafc;
  border: 1px solid #eef1f5;
  border-radius: 6px;
}

.summary--link {
  cursor: pointer;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.summary--link:hover {
  border-color: #99d5cd;
  box-shadow: 0 4px 14px rgb(15 23 42 / 6%);
}

.summary__link {
  color: #0d9488;
  font-size: 11px;
}

.summary__label {
  color: #64748b;
  font-size: 12px;
}

.summary__value {
  color: #0f172a;
  font-size: 24px;
  font-weight: 600;
  line-height: 1.1;
}

.summary__value--danger {
  color: #ef4444;
}

.tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
}

.tab {
  height: 28px;
  padding: 0 16px;
  color: #475569;
  font-size: 12px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  cursor: pointer;
}

.tab--active {
  color: #fff;
  background: #0d9488;
  border-color: #0d9488;
}

.panel {
  background: #fff;
  border: 1px solid #eef1f5;
  border-radius: 6px;
}

.table-panel {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table th {
  height: 38px;
  padding: 0 18px;
  color: #64748b;
  font-size: 12px;
  font-weight: 500;
  text-align: left;
  background: #f8fafc;
  border-bottom: 1px solid #eef1f5;
}

.data-table td {
  height: 46px;
  padding: 0 18px;
  color: #475569;
  font-size: 13px;
  border-bottom: 1px solid #f1f5f9;
}

.data-table tbody tr:last-child td {
  border-bottom: none;
}

.dept-name {
  color: #1e293b;
  font-weight: 600;
}

.dept-code {
  margin-top: 2px;
  color: #94a3b8;
  font-size: 10px;
}

.alert-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 16px;
  height: 16px;
  padding: 0;
  color: #fff;
  font-size: 10px;
  font-weight: 600;
  background: #ef4444;
  border: none;
  border-radius: 50%;
  cursor: pointer;
}

.alert-badge:hover {
  background: #dc2626;
}

.alert-badge--empty {
  color: #64748b;
  cursor: default;
  background: #f1f5f9;
}

.rate {
  color: #64748b;
  font-variant-numeric: tabular-nums;
}

.status {
  display: inline-block;
  padding: 1px 8px;
  font-size: 11px;
  border-radius: 9px;
}

.status--danger {
  color: #dc2626;
  background: #fef2f2;
}

.status--warning {
  color: #ea580c;
  background: #fff7ed;
}

.status--success {
  color: #16a34a;
  background: #f0fdf4;
}

.intervention-panel {
  padding: 0 18px;
}

.intervention {
  display: flex;
  gap: 18px;
  align-items: center;
  justify-content: space-between;
  padding: 14px 0;
  border-bottom: 1px solid #f1f5f9;
}

.intervention:last-child {
  border-bottom: none;
}

.intervention__head {
  display: flex;
  gap: 10px;
  align-items: center;
  margin: 0;
}

.patient {
  color: #0d9488;
  font-size: 13px;
  font-weight: 600;
}

.patient--link {
  padding: 0;
  font: inherit;
  background: transparent;
  border: none;
  cursor: pointer;
}

.patient--link:hover {
  text-decoration: underline;
}

.dept {
  color: #94a3b8;
  font-size: 11px;
}

.reviewed-tag {
  padding: 1px 7px;
  color: #16a34a;
  font-size: 10px;
  background: #f0fdf4;
  border-radius: 8px;
}

.intervention__note {
  margin: 5px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

.intervention__actions {
  display: flex;
  flex: none;
  gap: 8px;
}

.ghost-btn {
  height: 26px;
  padding: 0 14px;
  color: #64748b;
  font-size: 12px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  cursor: pointer;
}

.ghost-btn:hover {
  color: #0d9488;
  border-color: #99d5cd;
}

.ghost-btn:disabled {
  color: #cbd5e1;
  cursor: default;
  border-color: #eef1f5;
}

.empty {
  margin: 0;
  padding: 32px 0;
  color: #94a3b8;
  font-size: 12px;
  text-align: center;
}

@media (width <= 1000px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
