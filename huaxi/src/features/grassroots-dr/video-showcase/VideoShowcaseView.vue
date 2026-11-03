<script setup lang="ts">
import type {
  VideoDetail,
  VideoItem,
  VideoTranscript,
} from '@/features/grassroots-dr/video-showcase/types/video'
import { onMounted, ref, watch } from 'vue'
import { mockVideoDetail, mockVideoList, mockVideoTranscript } from '@/mocks/video-mock'

const videos = ref<VideoItem[]>([])
const loading = ref(false)
const selectedId = ref('')
const detail = ref<VideoDetail | null>(null)
const detailLoading = ref(false)
const continuousPlay = ref(true)
const transcriptVisible = ref(false)
const transcript = ref<VideoTranscript | null>(null)
const transcriptLoading = ref(false)

function itemNo(index: number) {
  return String(index + 1).padStart(2, '0')
}

function selectVideo(id: string) {
  selectedId.value = id
}

function durationText(seconds: number) {
  const total = Math.round(seconds)
  const minutes = Math.floor(total / 60)
  const rest = total % 60
  return rest === 0 ? `${minutes} 分钟` : `${minutes} 分 ${rest} 秒`
}

async function loadList() {
  loading.value = true
  try {
    const result = await mockVideoList({ pageNum: 1, pageSize: 100 })
    videos.value = result.list
    if (!selectedId.value && result.list.length > 0) {
      selectedId.value = result.list[0].id
    }
  } finally {
    loading.value = false
  }
}

async function loadDetail() {
  if (!selectedId.value) {
    detail.value = null
    return
  }
  detailLoading.value = true
  try {
    detail.value = await mockVideoDetail(selectedId.value)
  } finally {
    detailLoading.value = false
  }
}

async function handleTranscript() {
  if (!selectedId.value) {
    return
  }
  transcriptVisible.value = true
  transcriptLoading.value = true
  try {
    transcript.value = await mockVideoTranscript(selectedId.value)
  } finally {
    transcriptLoading.value = false
  }
}

watch(selectedId, () => {
  void loadDetail()
})

onMounted(() => {
  void loadList()
})
</script>

<template>
  <section class="feature-page video-page">
    <header class="video-page__head">
      <div class="video-page__heading">
        <h1 class="video-page__title">操作技能视频</h1>
        <p class="video-page__subtitle">规范操作示范，边看边练（演示数据）</p>
      </div>
    </header>

    <div class="video-page__body">
      <div class="video-page__main">
        <div v-loading="detailLoading" class="video-player">
          <button type="button" class="video-player__play" aria-label="播放视频">
            <span class="video-player__triangle" aria-hidden="true" />
          </button>
          <p class="video-player__hint">当前条目未配置真实播放地址，接入院内资源后可直接播放。</p>
        </div>

        <article v-if="detail" class="video-detail">
          <p class="video-detail__source">
            {{ detail.categoryName }} · {{ detail.source }} · 发布于 {{ detail.publishedAt }} ·
            {{ durationText(detail.durationSeconds) }}
          </p>
          <h2 class="video-detail__title">{{ detail.title }}</h2>
          <p class="video-detail__desc">{{ detail.description }}</p>
          <p class="video-detail__statement">{{ detail.sourceStatement }}</p>
          <div class="video-detail__actions">
            <el-button :loading="transcriptLoading" @click="handleTranscript">语音转文字</el-button>
          </div>
        </article>
      </div>

      <aside class="video-side">
        <div class="video-side__switch">
          <span>连续播放</span>
          <el-switch v-model="continuousPlay" aria-label="连续播放" />
        </div>

        <ul v-loading="loading" class="video-list">
          <li v-for="(item, index) in videos" :key="item.id">
            <button
              type="button"
              class="video-item"
              :class="{ 'is-active': item.id === selectedId }"
              :aria-pressed="item.id === selectedId"
              @click="selectVideo(item.id)"
            >
              <span class="video-item__index">{{ itemNo(index) }}</span>
              <span class="video-item__body">
                <span class="video-item__category">{{ item.categoryName }}</span>
                <span class="video-item__title">{{ item.title }}</span>
                <span class="video-item__source">{{ item.source }}</span>
              </span>
              <span v-if="item.id === selectedId" class="video-item__badge">已选中</span>
            </button>
          </li>
        </ul>

        <p class="video-side__note">内容仅供临床医生培训与参考，不替代专业判断与诊疗规范。</p>
      </aside>
    </div>

    <el-dialog v-model="transcriptVisible" title="语音转文字" width="560px">
      <div v-loading="transcriptLoading" class="transcript">
        <p v-if="transcript" class="transcript__text">{{ transcript.text }}</p>
        <p v-if="transcript" class="transcript__meta">
          音频时长 {{ durationText(transcript.durationSeconds) }}
        </p>
      </div>
      <template #footer>
        <el-button @click="transcriptVisible = false">关闭</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.video-page__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-lg);
}

.video-page__heading {
  min-width: 0;
}

.video-page__title {
  margin: 0;
  font-size: var(--font-size-xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.video-page__subtitle {
  margin: 4px 0 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.video-page__body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: var(--spacing-xl);
  align-items: start;
}

.video-page__main {
  min-width: 0;
}

.video-player {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: var(--spacing-lg);
  aspect-ratio: 16 / 9;
  padding: var(--spacing-xl);
  text-align: center;
  background: var(--color-text);
  border-radius: var(--border-radius-lg);
}

.video-player__play {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 96px;
  height: 96px;
  padding: 0;
  color: var(--color-text-placeholder);
  cursor: pointer;
  background: transparent;
  border: 0;
}

.video-player__triangle {
  display: block;
  width: 0;
  height: 0;
  border-top: 34px solid transparent;
  border-bottom: 34px solid transparent;
  border-left: 56px solid currentcolor;
}

.video-player__hint {
  max-width: 520px;
  margin: 0;
  font-size: var(--font-size-lg);
  line-height: 1.7;
  color: var(--color-on-brand-soft);
}

.video-detail {
  padding: var(--spacing-lg) var(--spacing-xl);
  margin-top: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.video-detail__source {
  margin: 0;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.video-detail__title {
  margin: 6px 0 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.5;
  color: var(--color-text);
}

.video-detail__desc {
  padding-top: var(--spacing-lg);
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-base);
  line-height: 1.8;
  color: var(--color-text);
  border-top: 1px solid var(--color-border);
}

.video-detail__statement {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-placeholder);
}

.video-detail__actions {
  margin-top: var(--spacing-lg);
}

.video-side {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.video-side__switch {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding-bottom: var(--spacing-md);
  font-size: var(--font-size-base);
  color: var(--color-text);
  border-bottom: 1px solid var(--color-border);
}

.video-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 0;
  margin: var(--spacing-lg) 0 0;
  list-style: none;
}

.video-item {
  display: grid;
  grid-template-columns: 24px minmax(0, 1fr) auto;
  gap: var(--spacing-sm);
  width: 100%;
  padding: var(--spacing-md);
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.video-item:hover {
  background: var(--color-primary-subtle);
  border-color: var(--color-primary-light);
}

.video-item.is-active {
  background: var(--color-bg-active);
  border-color: var(--color-primary);
}

.video-item__index {
  padding-top: 1px;
  font-size: var(--font-size-sm);
  font-weight: 500;
  line-height: 1.5;
  color: var(--color-text-secondary);
  font-variant-numeric: tabular-nums;
}

.video-item__body {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.video-item__category {
  font-size: var(--font-size-sm);
  font-weight: 600;
  line-height: 1.5;
  color: var(--color-primary);
}

.video-item__title {
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.45;
  color: var(--color-text);
}

.video-item__source {
  font-size: var(--font-size-xs);
  line-height: 1.4;
  color: var(--color-text-secondary);
}

.video-item__badge {
  align-self: flex-start;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  color: var(--color-on-primary);
  white-space: nowrap;
  background: var(--color-primary);
  border-radius: var(--border-radius-sm);
}

.video-side__note {
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

.transcript__text {
  margin: 0;
  font-size: var(--font-size-base);
  line-height: 1.8;
  color: var(--color-text);
}

.transcript__meta {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

@media (width <= 960px) {
  .video-page__body {
    grid-template-columns: 1fr;
  }
}
</style>
