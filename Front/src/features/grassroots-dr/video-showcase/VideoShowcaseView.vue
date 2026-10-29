<script setup lang="ts">
import type { VideoItem } from '@/features/grassroots-dr/video-showcase/types/video'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { videoShowcaseItems } from '@/mocks/video-mock'

const videos = ref<VideoItem[]>(videoShowcaseItems)
const selectedId = ref(2)
const continuousPlay = ref(true)
const selectedVideo = computed(
  () => videos.value.find((item) => item.id === selectedId.value) ?? videos.value[0],
)

function itemNo(index: number) {
  return String(index + 1).padStart(2, '0')
}

function selectVideo(id: number) {
  selectedId.value = id
}

function handlePlay() {
  ElMessage.info('当前条目未配置视频地址（演示数据）')
}
</script>

<template>
  <section class="feature-page video-page">
    <header class="video-page__head">
      <h1 class="video-page__title">操作技能视频</h1>
      <p class="video-page__subtitle">规范操作示范，边看边练（演示数据）</p>
    </header>

    <div class="video-page__body">
      <div class="video-page__main">
        <div class="video-player">
          <button
            type="button"
            class="video-player__play"
            aria-label="播放视频"
            @click="handlePlay"
          >
            <span class="video-player__triangle" aria-hidden="true" />
          </button>
          <p class="video-player__hint">当前条目未配置视频地址，请从右侧列表切换或接入院内资源。</p>
        </div>

        <article class="video-detail">
          <p class="video-detail__source">来源：{{ selectedVideo.source }}</p>
          <h2 class="video-detail__title">{{ selectedVideo.title }}</h2>
          <p class="video-detail__desc">{{ selectedVideo.description }}</p>
        </article>
      </div>

      <aside class="video-side">
        <div class="video-side__switch">
          <span>连续播放</span>
          <el-switch v-model="continuousPlay" aria-label="连续播放" />
        </div>

        <ul class="video-list">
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
                <span class="video-item__category">{{ item.category }}</span>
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
  </section>
</template>

<style scoped lang="scss">
.video-page__head {
  margin-bottom: var(--spacing-lg);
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
  transition:
    opacity 0.18s ease,
    transform 0.18s ease;
}

.video-player__play:hover .video-player__triangle {
  opacity: 0.85;
  transform: scale(1.06);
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

@media (width <= 960px) {
  .video-page__body {
    grid-template-columns: 1fr;
  }
}
</style>
