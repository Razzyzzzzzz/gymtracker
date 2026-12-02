<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import { AlertTriangle, CheckCircle2 } from 'lucide-vue-next'
const props = defineProps<{ title: string; message: string; confirmText?: string; cancelText?: string; danger?: boolean }>()
const emit = defineEmits<{ (e: 'confirm'): void; (e: 'cancel'): void }>()
const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') emit('cancel') }
onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[100] flex items-center justify-center p-6 bg-black/70 backdrop-blur-sm" @click.self="emit('cancel')">
      <div class="modal-pop w-full max-w-sm rounded-2xl bg-panel border border-line p-6 text-center shadow-2xl">
        <div class="mx-auto mb-4 w-14 h-14 rounded-full flex items-center justify-center" :class="props.danger ? 'bg-red-500/15 text-red-400' : 'bg-brand/15 text-brand'">
          <component :is="props.danger ? AlertTriangle : CheckCircle2" :size="28" />
        </div>
        <h2 class="text-xl font-bold">{{ props.title }}</h2>
        <p class="text-sm text-neutral-400 mt-2 mb-6">{{ props.message }}</p>
        <div class="grid grid-cols-2 gap-3">
          <button class="btn-ghost" @click="emit('cancel')">{{ props.cancelText || 'Cancel' }}</button>
          <button class="btn" :class="props.danger && '!bg-red-600'" @click="emit('confirm')">{{ props.confirmText || 'Confirm' }}</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-pop { animation: pop .18s ease-out }
@keyframes pop { from { opacity: 0; transform: scale(.92) } to { opacity: 1; transform: scale(1) } }
</style>