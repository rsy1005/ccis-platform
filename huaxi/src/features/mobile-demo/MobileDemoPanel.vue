<script setup lang="ts">
import type { MobileDemoRoleKey } from './types/mobile-demo'
import { Close, Headset, Iphone, Mute, Plus } from '@element-plus/icons-vue'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import PhoneSimulator from './components/PhoneSimulator.vue'
import { MOBILE_DEMO_ROLES } from './constants/mobile-demo-roles'

const visible = defineModel<boolean>({ required: true })

const MAX_PHONES = 3

const activeRoleKey = ref<MobileDemoRoleKey>(MOBILE_DEMO_ROLES[0].key)
const soundOn = ref(true)
const phones = ref<number[]>([1])

let phoneSequence = 1

const activeRole = computed(
  () => MOBILE_DEMO_ROLES.find((item) => item.key === activeRoleKey.value) ?? MOBILE_DEMO_ROLES[0],
)

function addPhone() {
  if (phones.value.length >= MAX_PHONES) {
    return
  }
  phoneSequence += 1
  phones.value.push(phoneSequence)
}

function removePhone(id: number) {
  phones.value = phones.value.filter((item) => item !== id)
}

function handleKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && visible.value) {
    visible.value = false
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <Teleport to="body">
    <section v-if="visible" class="demo-panel" role="dialog" aria-label="手机端演示">
      <header class="demo-panel__head">
        <div class="demo-panel__title">
          <el-icon :size="16"><Iphone /></el-icon>
          <span>手机端演示</span>
        </div>

        <div class="demo-panel__actions">
          <button
            class="demo-panel__action"
            type="button"
            :aria-pressed="soundOn"
            :title="soundOn ? '关闭演示声音' : '开启演示声音'"
            @click="soundOn = !soundOn"
          >
            <el-icon :size="15">
              <component :is="soundOn ? Headset : Mute" />
            </el-icon>
          </button>
          <button
            class="demo-panel__action"
            type="button"
            title="新增一台手机"
            :disabled="phones.length >= MAX_PHONES"
            @click="addPhone"
          >
            <el-icon :size="15"><Plus /></el-icon>
          </button>
          <button
            class="demo-panel__action"
            type="button"
            title="关闭演示"
            @click="visible = false"
          >
            <el-icon :size="15"><Close /></el-icon>
          </button>
        </div>
      </header>

      <nav class="demo-panel__tabs" role="tablist" aria-label="演示角色">
        <button
          v-for="role in MOBILE_DEMO_ROLES"
          :key="role.key"
          class="demo-panel__tab"
          :class="{ 'demo-panel__tab--active': role.key === activeRoleKey }"
          type="button"
          role="tab"
          :aria-selected="role.key === activeRoleKey"
          @click="activeRoleKey = role.key"
        >
          {{ role.label }}
        </button>
      </nav>

      <p class="demo-panel__status">{{ activeRole.status }}</p>

      <div class="demo-panel__phones">
        <PhoneSimulator
          v-for="phone in phones"
          :key="phone"
          :role="activeRole"
          :sound-on="soundOn"
          :removable="phones.length > 1"
          @remove="removePhone(phone)"
        />
      </div>
    </section>
  </Teleport>
</template>

<style scoped lang="scss">
.demo-panel {
  position: fixed;
  top: calc(var(--layout-header-height) + 10px);
  right: 20px;
  z-index: 3000;
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: max-content;
  max-width: calc(100vw - 40px);
  max-height: calc(100vh - 76px);
  padding: 12px 14px 14px;
  overflow: auto;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-lg);
}

.demo-panel__head {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-width: 0;
}

.demo-panel__title {
  display: flex;
  gap: 6px;
  align-items: center;
  color: var(--color-text);
  font-size: var(--font-size-base);
  font-weight: 600;
}

.demo-panel__actions {
  display: flex;
  gap: 4px;
  align-items: center;
}

.demo-panel__action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  padding: 0;
  color: var(--color-text-secondary);
  background: transparent;
  border: 1px solid transparent;
  border-radius: var(--border-radius-sm);
  cursor: pointer;
}

.demo-panel__action:hover:not(:disabled) {
  color: var(--color-primary);
  background: var(--color-bg-muted);
  border-color: var(--color-border);
}

.demo-panel__action:disabled {
  color: var(--color-text-disabled);
  cursor: default;
}

.demo-panel__tabs {
  display: grid;
  flex: none;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 4px;
}

.demo-panel__tab {
  padding: 5px 4px;
  overflow: hidden;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  white-space: nowrap;
  text-overflow: ellipsis;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
  cursor: pointer;
  transition:
    color 0.16s ease,
    border-color 0.16s ease,
    background-color 0.16s ease;
}

.demo-panel__tab:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.demo-panel__tab--active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-primary-soft);
  border-color: var(--color-primary);
}

.demo-panel__status {
  flex: none;
  margin: 0;
  padding: 6px 9px;
  overflow: hidden;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  white-space: nowrap;
  text-overflow: ellipsis;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border-light);
  border-radius: var(--border-radius-sm);
}

.demo-panel__phones {
  display: flex;
  gap: 16px;
  align-items: flex-start;
  max-width: calc(100vw - 70px);
  padding-top: 4px;
  overflow-x: auto;
}

@media (max-width: 640px) {
  .demo-panel {
    right: 8px;
    max-width: calc(100vw - 16px);
    padding: 10px;
  }

  .demo-panel__phones {
    max-width: calc(100vw - 40px);
  }
}
</style>
