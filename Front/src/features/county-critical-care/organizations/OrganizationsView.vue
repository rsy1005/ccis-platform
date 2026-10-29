<script setup lang="ts">
import type { OrgCollaborationRecord, OrgDepartment, OrgRow } from '@/shared/api/organizations-api'
import { computed, ref } from 'vue'
import { fetchOrganizations } from '@/shared/api/organizations-api'

type DetailTab = 'departments' | 'doctors' | 'records'

const orgs = ref<OrgRow[]>([])
const loading = ref(false)
const selectedId = ref<string | null>(null)
const detailTab = ref<DetailTab>('departments')

async function load() {
  loading.value = true
  try {
    orgs.value = await fetchOrganizations()
    if (orgs.value.length > 0) {
      selectedId.value = orgs.value[2].id
    }
  } finally {
    loading.value = false
  }
}

// 初始化
void load()

const selected = computed(() => orgs.value.find((o) => o.id === selectedId.value) ?? null)

function selectOrg(id: string) {
  selectedId.value = id
  detailTab.value = 'departments'
}

const recordsByType = computed(() => {
  const list = selected.value?.records ?? []
  const map: Record<string, OrgCollaborationRecord[]> = {}
  for (const r of list) {
    if (!map[r.type]) {
      map[r.type] = []
    }
    map[r.type].push(r)
  }
  return map
})

const deptStats = computed(() => {
  if (!selected.value) {
    return { totalDepts: 0, totalDoctors: 0, chiefs: 0 }
  }
  return {
    totalDepts: selected.value.deptCount,
    totalDoctors: selected.value.departments.reduce((a, d) => a + d.memberCount, 0),
    memberCount: selected.value.memberCount,
  }
})

function hasQualification(d: OrgDepartment) {
  return d.qualification && d.qualification !== '已设科室'
}
</script>

<template>
  <section v-loading="loading" class="feature-page org-view">
    <!-- 顶部标题 -->
    <header class="org-header">
      <div class="org-header__title">
        <h1 class="page-title">协作机构</h1>
        <p class="org-header__subtitle">
          共 {{ orgs.length }} 家 · 层级 <strong>华西医院 → 市县两级 → 乡镇 → 村</strong> · 全周期协作网络视图
        </p>
      </div>
    </header>

    <!-- 机构筛选卡片区（横向排列） -->
    <div class="org-cards">
      <button
        v-for="org in orgs"
        :key="org.id"
        type="button"
        class="org-card"
        :class="{ 'is-active': selectedId === org.id }"
        @click="selectOrg(org.id)"
      >
        <div class="org-card__inner">
          <div class="org-card__icon">
            <!-- 机构 SVG 图标 -->
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path
                d="M3 21h18M5 21V9l7-6 7 6v12M9 21v-6h6v6"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
          <div class="org-card__info">
            <strong class="org-card__name">{{ org.shortName }}</strong>
            <span class="org-card__level">{{ org.level }}</span>
          </div>
        </div>
        <span v-if="org.online" class="org-card__dot">●</span>
        <span v-else class="org-card__dot org-card__dot--off">○</span>
      </button>
    </div>

    <!-- 详情面板 -->
    <section v-if="selected" class="org-detail">
      <header class="org-detail__head">
        <div class="org-detail__title">
          <h2>{{ selected.name }}</h2>
          <span class="org-detail__level-tag">{{ selected.level }}</span>
          <span class="org-detail__loc">📍 {{ selected.location }}</span>
        </div>
        <div class="org-detail__actions">
          <el-button type="primary">查看详情</el-button>
        </div>
      </header>

      <!-- 统计摘要 -->
      <div class="org-stats">
        <div class="org-stat">
          <span class="org-stat__num">{{ deptStats.totalDepts }}</span>
          <span class="org-stat__label">科室总数</span>
        </div>
        <div class="org-stat">
          <span class="org-stat__num">{{ selected.memberCount }}</span>
          <span class="org-stat__label">在编人员</span>
        </div>
        <div class="org-stat">
          <span class="org-stat__num">{{ (selected.records?.length ?? 0) }}</span>
          <span class="org-stat__label">协作记录</span>
        </div>
      </div>

      <!-- Tab 切换 -->
      <div class="org-detail__tabs">
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'departments' }"
          @click="detailTab = 'departments'"
        >
          科室设置
        </button>
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'doctors' }"
          @click="detailTab = 'doctors'"
        >
          本科室人员
        </button>
        <button
          type="button"
          class="org-tab"
          :class="{ 'is-active': detailTab === 'records' }"
          @click="detailTab = 'records'"
        >
          协作记录
        </button>
      </div>

      <!-- 科室列表 -->
      <div v-if="detailTab === 'departments'" class="org-dept-grid">
        <div
          v-for="dept in selected.departments"
          :key="dept.id"
          class="org-dept"
        >
          <div class="org-dept__head">
            <strong class="org-dept__name">{{ dept.name }}</strong>
            <el-tag
              v-if="hasQualification(dept)"
              size="small"
              effect="plain"
              type="warning"
            >
              {{ dept.qualification }}
            </el-tag>
            <span v-else class="org-dept__qual">{{ dept.qualification }}</span>
          </div>
          <div class="org-dept__meta">
            科主任：{{ dept.chief }} · 医护 {{ dept.memberCount }} 人
          </div>
          <div class="org-dept__doctors">
            <el-tag
              v-for="doc in dept.doctors"
              :key="doc"
              size="small"
              effect="light"
            >
              {{ doc }}
            </el-tag>
          </div>
        </div>
      </div>

      <!-- 人员 Tab -->
      <div v-else-if="detailTab === 'doctors'" class="org-dept-grid">
        <div
          v-for="dept in selected.departments"
          :key="dept.id"
          class="org-dept"
        >
          <div class="org-dept__head">
            <strong class="org-dept__name">{{ dept.name }}</strong>
            <span class="org-dept__count">{{ dept.memberCount }} 人</span>
          </div>
          <div class="org-dept__doctors">
            <el-tag
              v-for="doc in dept.doctors"
              :key="doc"
              size="small"
              effect="light"
            >
              {{ doc }}
            </el-tag>
            <span v-if="dept.memberCount > dept.doctors.length" class="org-dept__more">
              +{{ dept.memberCount - dept.doctors.length }} 人
            </span>
          </div>
        </div>
      </div>

      <!-- 协作记录 -->
      <div v-else class="org-records">
        <template v-if="selected.records.length > 0">
          <div
            v-for="(items, type) in recordsByType"
            :key="type"
            class="org-record-group"
          >
            <div class="org-record-group__title">
              <span class="org-record-group__icon">
                <svg viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                  <path
                    d="M10 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 4a1 1 0 1 0-2 0v5a1 1 0 0 0 .3.7l3 3a1 1 0 0 0 1.4-1.4L11 10.586V6z"
                  />
                </svg>
              </span>
              {{ type }}（{{ items.length }}）
            </div>
            <ul class="org-record-list">
              <li v-for="rec in items" :key="rec.id" class="org-record-item">
                <span class="org-record-item__time">{{ rec.time }}</span>
                <span class="org-record-item__summary">{{ rec.summary }}</span>
                <span class="org-record-item__partner">
                  · 合作：{{ rec.partnerOrg }}
                  <template v-if="rec.cases"> · {{ rec.cases }} 例</template>
                </span>
              </li>
            </ul>
          </div>
        </template>
        <el-empty v-else description="该机构暂无协作记录" />
      </div>
    </section>

    <el-empty v-else description="请从上方选择一家机构查看详情" />
  </section>
</template>

<style scoped lang="scss">
/* —— 全部样式均为 scoped，不影响其他页面 —— */

.org-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-xl);
}

/* --- 顶部 --- */
.org-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;

  &__title {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  &__subtitle {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);

    strong {
      color: var(--el-color-primary);
      font-weight: 500;
    }
  }
}

/* --- 机构卡片区 --- */
.org-cards {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  padding: var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
}

.org-card {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: var(--spacing-sm);
  min-width: 140px;
  padding: 12px 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  cursor: pointer;
  text-align: left;
  transition:
    border-color 0.15s,
    box-shadow 0.15s,
    transform 0.15s;

  &:hover {
    border-color: var(--el-color-primary-light-5);
    box-shadow: 0 2px 8px rgb(0 0 0 / 6%);
    transform: translateY(-1px);
  }

  &.is-active {
    border-color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    box-shadow: 0 0 0 1px var(--el-color-primary-light-7);

    .org-card__icon {
      color: var(--el-color-primary);
    }
  }

  &__inner {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
  }

  &__icon {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);

    svg {
      width: 22px;
      height: 22px;
    }
  }

  &__info {
    display: flex;
    flex-direction: column;
    gap: 1px;
  }

  &__name {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }

  &__level {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  &__dot {
    position: absolute;
    top: 8px;
    right: 10px;
    font-size: 10px;
    color: var(--el-color-success);

    &--off {
      color: var(--el-text-color-placeholder);
    }
  }
}

/* --- 详情面板 --- */
.org-detail {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-md) var(--spacing-lg);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding-bottom: var(--spacing-md);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  &__title {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    flex-wrap: wrap;

    h2 {
      margin: 0;
      font-size: var(--font-size-lg);
      font-weight: 600;
    }
  }

  &__level-tag {
    padding: 2px 10px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }

  &__loc {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__actions {
    flex-shrink: 0;
  }

  &__tabs {
    display: flex;
    gap: var(--spacing-xs);
    padding: var(--spacing-xs);
    border-radius: var(--border-radius-sm);
    background: var(--color-bg-container);
    align-self: flex-start;
  }
}

.org-tab {
  padding: 5px 14px;
  border: none;
  border-radius: 14px;
  background: transparent;
  color: var(--el-text-color-regular);
  font-size: var(--font-size-sm);
  cursor: pointer;
  transition: background 0.15s;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;
  }
}

/* --- 统计 --- */
.org-stats {
  display: flex;
  gap: var(--spacing-lg);
  padding: var(--spacing-md);
  border-radius: var(--border-radius-sm);
  background: var(--el-color-primary-light-9);

  .org-stat {
    display: flex;
    flex-direction: column;
    gap: 2px;

    &__num {
      font-size: 20px;
      font-weight: 700;
      color: var(--el-color-primary);
    }

    &__label {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }
}

/* --- 科室网格 --- */
.org-dept-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: var(--spacing-sm);
}

.org-dept {
  padding: 12px 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  transition: border-color 0.15s;

  &:hover {
    border-color: var(--el-color-primary-light-5);
  }

  &__head {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    margin-bottom: 4px;
  }

  &__name {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }

  &__count {
    font-size: 11px;
    color: var(--el-text-color-secondary);
    margin-left: auto;
  }

  &__qual {
    font-size: 11px;
    color: var(--el-text-color-placeholder);
    margin-left: auto;
  }

  &__meta {
    font-size: 11px;
    color: var(--el-text-color-secondary);
    margin-bottom: 6px;
  }

  &__doctors {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
  }

  &__more {
    font-size: 11px;
    color: var(--el-text-color-placeholder);
    padding: 2px 0;
  }
}

/* --- 协作记录 --- */
.org-records {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.org-record-group {
  &__title {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-primary);
    margin-bottom: var(--spacing-xs);
  }

  &__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);

    svg {
      width: 12px;
      height: 12px;
    }
  }
}

.org-record-list {
  list-style: none;
  margin: 0;
  padding: 0;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
  overflow: hidden;
}

.org-record-item {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 10px 14px;
  border-bottom: 1px solid var(--el-border-color-lighter);
  font-size: var(--font-size-xs);

  &:last-child {
    border-bottom: none;
  }

  &__time {
    flex-shrink: 0;
    color: var(--el-text-color-secondary);
    font-family: ui-monospace, monospace;
    min-width: 160px;
  }

  &__summary {
    flex: 1;
    color: var(--el-text-color-primary);
  }

  &__partner {
    flex-shrink: 0;
    color: var(--el-color-primary);
  }
}
</style>
