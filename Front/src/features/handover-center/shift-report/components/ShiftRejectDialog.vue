<script setup lang="ts">
defineProps<{
  loading: boolean
}>()

const emit = defineEmits<{
  confirm: []
}>()
const visible = defineModel<boolean>('visible', { required: true })
const reason = defineModel<string>('reason', { required: true })
</script>

<template>
  <el-dialog v-model="visible" title="退回交班单" width="440px">
    <el-input
      v-model="reason"
      type="textarea"
      :rows="4"
      maxlength="200"
      show-word-limit
      placeholder="请填写退回原因（必填）"
    />
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="danger" :loading="loading" @click="emit('confirm')">确认退回</el-button>
    </template>
  </el-dialog>
</template>
