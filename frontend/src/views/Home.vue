<script setup lang="ts">
import { onMounted, onUnmounted, reactive, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { Flame, Trophy, Scale, Play, Clock, Dumbbell, Target, Trash2, Check } from 'lucide-vue-next'
import { api } from '@/services/api'
import { useAuth } from '@/stores/auth'
import { useWorkout } from '@/stores/workout'
import ConfirmModal from '@/components/ConfirmModal.vue'

const auth = useAuth(), w = useWorkout(), router = useRouter()
const d = ref<any>(null), routines = ref<any[]>([]), failed = ref(false), toDelete = ref<any>(null)

// one orchestrated moment: stat numbers count up on first load
const shown = reactive({ total: 0, streak: 0 })
let raf = 0, animated = false
function settle() {
  const to = { total: Number(d.value?.total) || 0, streak: Number(d.value?.streak) || 0 }
  if (animated || matchMedia('(prefers-reduced-motion: reduce)').matches) return void Object.assign(shown, to)
  animated = true
  const t0 = performance.now(), dur = 900
  const tick = (t: number) => {
    const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3)
    shown.total = Math.round(to.total * e); shown.streak = Math.round(to.streak * e)
    if (p < 1) raf = requestAnimationFrame(tick)
  }
  raf = requestAnimationFrame(tick)
}
onUnmounted(() => cancelAnimationFrame(raf))

async function load() {
  try { [d.value, routines.value] = await Promise.all([api('/dashboard'), api('/routines')]); settle() }
  catch { failed.value = true }
}
onMounted(load)

const hour = new Date().getHours()
const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening'
const today = new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' })
const initial = computed(() => (auth.user?.name || '?').trim().charAt(0).toUpperCase())

const todayRoutine = computed(() => routines.value.find((r) => r.id === d.value?.today?.id))
const heroTitle = computed(() => (w.active ? w.active.name : d.value?.today?.name || 'Free training'))
const heroSub = computed(() => {
  if (w.active) return 'Pick up right where you left off.'
  const n = todayRoutine.value?.exercises?.length
  return n ? `${n} exercises planned` : 'No routine planned. Log a free session.'
})

const weekTotal = computed(() => (d.value?.week || []).reduce((a: number, x: any) => a + x.count, 0))
const dayLabel = (s: string) => new Date(s + 'T00:00').toLocaleDateString(undefined, { weekday: 'narrow' })
const dayNum = (s: string) => new Date(s + 'T00:00').getDate()
const isToday = (s: string) => new Date(s + 'T00:00').toDateString() === new Date().toDateString()
const cellClass = (x: any) =>
  x.count ? ['bg-brand text-white', isToday(x.date) ? 'ring-2 ring-brand/40 ring-offset-2 ring-offset-panel' : '']
    : isToday(x.date) ? 'border-2 border-brand text-white' : 'bg-line text-neutral-500'

const parts = (s: string) => {
  const dt = new Date(s.replace(' ', 'T'))
  return { day: dt.getDate(), mon: dt.toLocaleDateString(undefined, { month: 'short' }) }
}
const progress = (g: any) => (g.target_value && g.current_value ? Math.min(100, Math.round((g.current_value / g.target_value) * 100)) : 0)

const recent = computed(() => (d.value?.recent || []).slice(0, 3))
const recentVolume = computed(() => Math.round(recent.value.reduce((a: number, s: any) => a + (Number(s.volume_kg) || 0), 0)))
const recentAvgMin = computed(() => recent.value.length
  ? Math.max(1, Math.round(recent.value.reduce((a: number, s: any) => a + (Number(s.duration_sec) || 0), 0) / recent.value.length / 60)) : 0)

const hatch = { backgroundImage: 'repeating-linear-gradient(135deg, rgba(255,255,255,.035) 0 1px, transparent 1px 12px)' }

function start() { if (!w.active) w.start(routines.value.find((r) => r.id === d.value?.today?.id)); router.push('/workout') }
async function removeSession() { const s = toDelete.value; toDelete.value = null; if (s) { await api(`/sessions/${s.id}`, { method: 'DELETE' }); load() } }
</script>

<template>
  <div class="space-y-4">
    <!-- header -->
    <header class="flex items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="text-xs text-neutral-500">{{ today }}</p>
        <h1 class="text-2xl font-black tracking-tight truncate">{{ greeting }}, {{ auth.user?.name }}</h1>
      </div>
      <div class="w-10 h-10 shrink-0 rounded-full bg-brand/15 border border-brand/40 text-brand font-black grid place-items-center">{{ initial }}</div>
    </header>

    <div v-if="failed" class="card text-center text-neutral-400">Couldn't load your dashboard. Check your connection and refresh.</div>
    <div v-else-if="!d" class="space-y-3 animate-pulse">
      <div class="h-64 rounded-3xl bg-panel" /><div class="grid grid-cols-3 gap-3"><div class="h-28 rounded-2xl bg-panel" /><div class="h-28 rounded-2xl bg-panel" /><div class="h-28 rounded-2xl bg-panel" /></div><div class="h-40 rounded-2xl bg-panel" />
    </div>

    <template v-else>
      <!-- hero: today + week strip -->
      <section class="relative overflow-hidden rounded-3xl border border-line bg-panel">
        <div class="absolute inset-0 pointer-events-none" :style="hatch" />
        <div class="absolute inset-y-0 left-0 w-1 bg-brand" />
        <div class="relative p-5 pl-6">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-ink/70 border border-line text-xs text-neutral-300">
            <span class="w-1.5 h-1.5 rounded-full" :class="w.active ? 'bg-green-500 animate-pulse' : 'bg-brand'" />
            {{ w.active ? 'Workout in progress' : 'Today’s workout' }}
          </span>
          <h2 class="mt-4 text-3xl font-black tracking-tight leading-tight break-words">{{ heroTitle }}</h2>
          <p class="mt-1 text-sm text-neutral-400">{{ heroSub }}</p>
          <button class="btn w-full mt-5 !py-3.5 text-base" @click="start"><Play :size="18" />{{ w.active ? 'Resume workout' : 'Start workout' }}</button>
        </div>
        <div class="relative border-t border-line bg-ink/40 px-4 py-3">
          <div class="flex items-center justify-between text-xs mb-3">
            <span class="text-neutral-400">This week</span>
            <span class="text-neutral-200 font-semibold">{{ weekTotal }} {{ weekTotal === 1 ? 'workout' : 'workouts' }}</span>
          </div>
          <div class="grid grid-cols-7 gap-1">
            <div v-for="x in d.week" :key="x.date" class="flex flex-col items-center gap-1.5">
              <span class="text-[11px]" :class="isToday(x.date) ? 'text-white font-semibold' : 'text-neutral-500'">{{ dayLabel(x.date) }}</span>
              <span class="w-8 h-8 rounded-full grid place-items-center text-xs font-bold" :class="cellClass(x)">
                <Check v-if="x.count" :size="15" :stroke-width="3" /><span v-else>{{ dayNum(x.date) }}</span>
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- stats -->
      <section class="grid grid-cols-3 gap-3">
        <div class="card !p-4">
          <div class="w-8 h-8 rounded-lg bg-brand/15 text-brand grid place-items-center"><Trophy :size="16" /></div>
          <p class="mt-3 text-2xl font-black leading-none tabular-nums">{{ shown.total }}</p>
          <p class="mt-1 text-xs text-neutral-500">Workouts</p>
        </div>
        <div class="card !p-4" :class="d.streak > 0 ? '!border-brand/40' : ''">
          <div class="w-8 h-8 rounded-lg bg-brand/15 text-brand grid place-items-center"><Flame :size="16" /></div>
          <p class="mt-3 text-2xl font-black leading-none tabular-nums">{{ shown.streak }}</p>
          <p class="mt-1 text-xs text-neutral-500">Day streak</p>
        </div>
        <div class="card !p-4">
          <div class="w-8 h-8 rounded-lg bg-brand/15 text-brand grid place-items-center"><Scale :size="16" /></div>
          <p class="mt-3 text-2xl font-black leading-none tabular-nums">{{ d.weight_kg ?? '–' }}</p>
          <p class="mt-1 text-xs text-neutral-500">Body kg</p>
        </div>
      </section>

      <div class="grid gap-4 md:grid-cols-2 md:items-start">
        <!-- goals -->
        <section v-if="d.goals.length" class="card !p-4 space-y-4">
          <h3 class="font-bold flex items-center gap-2"><Target :size="16" class="text-brand" />Goals</h3>
          <div v-for="g in d.goals" :key="g.id">
            <div class="flex items-baseline justify-between gap-3 mb-1.5">
              <span class="text-sm font-medium truncate">{{ g.title }}</span>
              <span class="text-sm font-bold shrink-0" :class="progress(g) >= 100 ? 'text-green-500' : 'text-brand'">{{ progress(g) }}%</span>
            </div>
            <div class="h-2 rounded-full bg-line overflow-hidden"><div class="h-full rounded-full bg-brand transition-all duration-700" :class="progress(g) >= 100 ? '!bg-green-500' : ''" :style="{ width: progress(g) + '%' }" /></div>
            <p v-if="g.target_value" class="mt-1 text-xs text-neutral-500">{{ g.current_value ?? 0 }} of {{ g.target_value }}</p>
          </div>
        </section>

        <!-- recent -->
        <section class="card !p-0 overflow-hidden" :class="d.goals.length ? '' : 'md:col-span-2'">
          <div class="flex items-end justify-between gap-3 px-4 pt-4 pb-3">
            <h3 class="font-bold">Recent workouts</h3>
            <p v-if="recent.length" class="text-xs text-neutral-500">Avg {{ recentAvgMin }} min<span v-if="recentVolume > 0"> · {{ recentVolume.toLocaleString() }} kg total</span></p>
          </div>
          <div v-if="!recent.length" class="px-4 pb-6 pt-2 text-center text-sm text-neutral-500">
            <Dumbbell :size="26" class="mx-auto mb-2 text-neutral-600" />
            Your finished workouts will show up here.
          </div>
          <div v-for="s in recent" :key="s.id" class="flex items-center gap-3 px-4 py-3 border-t border-line">
            <div class="w-11 h-11 shrink-0 rounded-xl bg-line flex flex-col items-center justify-center">
              <span class="text-base font-black leading-none">{{ parts(s.started_at).day }}</span>
              <span class="text-[10px] text-neutral-500 mt-0.5">{{ parts(s.started_at).mon }}</span>
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold truncate">{{ s.name }}</p>
              <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-neutral-500">
                <span class="inline-flex items-center gap-1"><Clock :size="12" />{{ Math.max(1, Math.round(s.duration_sec / 60)) }} min</span>
                <span v-if="s.volume_kg > 0" class="inline-flex items-center gap-1"><Dumbbell :size="12" />{{ Math.round(s.volume_kg).toLocaleString() }} kg</span>
              </p>
            </div>
            <button class="p-2 -mr-2 text-neutral-600 hover:text-red-400" aria-label="Delete workout" @click="toDelete = s"><Trash2 :size="16" /></button>
          </div>
        </section>
      </div>
    </template>

    <ConfirmModal v-if="toDelete" title="Delete workout?" :message="`“${toDelete.name}” will be permanently removed from your history.`" confirm-text="Delete" danger @confirm="removeSession" @cancel="toDelete = null" />
  </div>
</template>