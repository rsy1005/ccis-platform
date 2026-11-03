<script setup lang="ts">
import type {
  ArchiveTabKey,
  GrassrootsArchive,
  GrassrootsRecordItem,
  Severity,
} from '@/shared/api/grassroots-monitor-api'
import { ArrowLeft } from '@element-plus/icons-vue'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import GrassrootsRecordList from '@/features/county-critical-care/grassroots-monitor/components/GrassrootsRecordList.vue'
import { fetchGrassrootsArchive } from '@/shared/api/grassroots-monitor-api'
import { formatDate } from '@/utils/format-date'

const route = useRoute()
const router = useRouter()

const detail = ref<GrassrootsArchive | null>(null)
const loading = ref(false)
const activeTab = ref<'home' | ArchiveTabKey>('home')

/** 档案分类记录页签（「首页」为病情概览汇总页）。 */
const RECORD_TABS: Array<{ key: ArchiveTabKey; label: string }> = [
  { key: 'nursing', label: '护理记录' },
  { key: 'medication', label: '用药记录' },
  { key: 'exam', label: '检查检验' },
  { key: 'transfusion', label: '输血记录' },
  { key: 'treatment', label: '治疗记录' },
  { key: 'catheter', label: '管路记录' },
  { key: 'assist', label: '辅助检查' },
]

/** 视频源 ID（路由参数），对应基层远程监护页的卡片。 */
const feedId = computed(() => String(route.params.feedId ?? ''))

/** NEWS 评分变动 → 记录列表条目。 */
const scoreRecords = computed<GrassrootsRecordItem[]>(() =>
  (detail.value?.scoreChanges ?? []).map((item) => ({
    id: item.id,
    time: item.time,
    content: `NEWS ${item.score} 分 · ${item.note}`,
  })),
)

watch(
  feedId,
  (id) => {
    if (id) {
      activeTab.value = 'home'
      void load(id)
    }
  },
  { immediate: true },
)

async function load(id: string) {
  loading.value = true
  try {
    detail.value = await fetchGrassrootsArchive(id)
  } finally {
    loading.value = false
  }
}

function genderText(gender: GrassrootsArchive['gender']) {
  return gender === 'female' ? '女' : '男'
}

function severityLabel(severity: Severity) {
  if (severity === 'CRITICAL') {
    return '危重'
  }
  if (severity === 'ATTENTION') {
    return '关注'
  }
  return '平稳'
}

function severityTagType(severity: Severity): 'danger' | 'warning' | 'success' {
  if (severity === 'CRITICAL') {
    return 'danger'
  }
  if (severity === 'ATTENTION') {
    return 'warning'
  }
  return 'success'
}

function admittedText(detail: GrassrootsArchive) {
  return formatDate(detail.admittedAt, 'YYYY-MM-DD HH:mm')
}

function goBack() {
  void router.push({ name: 'critical-grassroots' })
}
</script>

<template>
  <section v-loading="loading" class="feature-page ga-page">
    <header class="ga-page__top">
      <el-button text :icon="ArrowLeft" @click="goBack">返回基层远程监护</el-button>
      <h1 class="page-title ga-page__title">患者档案</h1>
    </header>

    <template v-if="detail">
      <!-- 基本资料 -->
      <header class="ga-page__head">
        <div class="ga-page__id">
          <span class="ga-page__name">{{ detail.patientName }}</span>
          <span class="ga-page__meta">{{ genderText(detail.gender) }} / {{ detail.age }} 岁</span>
          <el-tag :type="severityTagType(detail.severity)" size="small">
            {{ severityLabel(detail.severity) }}
          </el-tag>
        </div>
        <div class="ga-page__fields">
          <div class="ga-page__field">
            <span class="ga-page__field-label">联系电话</span>
            <span>{{ detail.phone }}</span>
          </div>
          <div class="ga-page__field">
            <span class="ga-page__field-label">过敏药物 / 输血反应史</span>
            <span>{{ detail.allergyNote }}</span>
          </div>
          <div class="ga-page__field">
            <span class="ga-page__field-label">医疗机构</span>
            <span>{{ detail.institutionName }}</span>
          </div>
          <div class="ga-page__field">
            <span class="ga-page__field-label">所属科室</span>
            <span>{{ detail.departmentName }}</span>
          </div>
          <div class="ga-page__field">
            <span class="ga-page__field-label">床位号</span>
            <span>{{ detail.bedNo }}</span>
          </div>
          <div class="ga-page__field">
            <span class="ga-page__field-label">入院时间</span>
            <span>{{ admittedText(detail) }}</span>
          </div>
        </div>
      </header>

      <!-- 分类页签 -->
      <el-tabs v-model="activeTab" class="ga-page__tabs">
        <el-tab-pane label="首页" name="home">
          <div class="ga-page__home">
            <section class="ga-page__block">
              <h3 class="ga-page__block-title">病情概览</h3>
              <p class="ga-page__overview">{{ detail.overview }}</p>
            </section>
            <section class="ga-page__block">
              <h3 class="ga-page__block-title">生命体征</h3>
              <div class="ga-page__vitals">
                <div class="ga-page__vital">
                  <span class="ga-page__vital-num">{{ detail.vitals.hr }}</span>
                  <span class="ga-page__vital-label">心率 (次/分)</span>
                </div>
                <div class="ga-page__vital">
                  <span class="ga-page__vital-num">{{ detail.vitals.spo2 }}</span>
                  <span class="ga-page__vital-label">血氧 (%)</span>
                </div>
                <div class="ga-page__vital">
                  <span class="ga-page__vital-num">{{ detail.vitals.rr }}</span>
                  <span class="ga-page__vital-label">呼吸 (次/分)</span>
                </div>
                <div class="ga-page__vital">
                  <span class="ga-page__vital-num">{{ detail.vitals.temp }}</span>
                  <span class="ga-page__vital-label">体温 (℃)</span>
                </div>
                <div class="ga-page__vital">
                  <span class="ga-page__vital-num">{{ detail.vitals.nibp }}</span>
                  <span class="ga-page__vital-label">血压 (mmHg)</span>
                </div>
              </div>
            </section>
            <section class="ga-page__block">
              <h3 class="ga-page__block-title">相关评分变动（NEWS）</h3>
              <GrassrootsRecordList
                :items="scoreRecords"
                empty-text="暂无评分记录"
                class="ga-page__score-list"
              />
            </section>
          </div>
        </el-tab-pane>
        <el-tab-pane v-for="tab in RECORD_TABS" :key="tab.key" :label="tab.label" :name="tab.key">
          <GrassrootsRecordList
            :items="detail.sections[tab.key]"
            :empty-text="`暂无${tab.label}`"
            class="ga-page__records"
          />
        </el-tab-pane>
      </el-tabs>
    </template>
  </section>
</template>

<style scoped lang="scss">
.ga-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.ga-page__top {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-md);
}

.ga-page__title {
  margin: 0;
}

.ga-page__head {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--el-color-primary-light-9);
  border-radius: var(--border-radius-base);
}

.ga-page__id {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
}

.ga-page__name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.ga-page__meta {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}

.ga-page__fields {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--spacing-sm) var(--spacing-lg);
}

.ga-page__field {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-primary);
}

.ga-page__field-label {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.ga-page__tabs {
  :deep(.el-tabs__header) {
    margin-bottom: var(--spacing-md);
  }
}

.ga-page__home {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.ga-page__block {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.ga-page__block-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.ga-page__overview {
  margin: 0;
  padding: var(--spacing-sm) var(--spacing-md);
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--el-text-color-regular);
  background: var(--el-fill-color-lighter);
  border-radius: var(--border-radius-sm);
}

.ga-page__vitals {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: var(--spacing-sm);
}

.ga-page__vital {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--el-fill-color-lighter);
  border-radius: var(--border-radius-sm);
}

.ga-page__vital-num {
  font-size: 22px;
  font-weight: 600;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

.ga-page__vital-label {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.ga-page__score-list,
.ga-page__records {
  max-height: 380px;
}

@media (width <= 900px) {
  .ga-page__fields {
    grid-template-columns: repeat(2, 1fr);
  }

  .ga-page__vitals {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
