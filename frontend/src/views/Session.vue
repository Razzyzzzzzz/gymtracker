<script setup lang="ts">
import { onMounted, onUnmounted, reactive, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { Check, Plus, X, Activity, Timer, Trophy } from 'lucide-vue-next'
import { api } from '@/services/api'
import { e1rm, useWorkout } from '@/stores/workout'
import ConfirmModal from '@/components/ConfirmModal.vue'
import type { Exercise } from '@/types'

const w = useWorkout(), router = useRouter()
const exercises = ref<Exercise[]>([]), picker = ref(false), summary = ref<any>(null), localPRs = ref(0)
const confirmState = ref<'finish' | 'discard' | null>(null)
onMounted(async () => { try { exercises.value = await api('/exercises') } catch {} })

const doneSets = (i: number) => w.active!.exercises[i].sets.filter((s) => s.completed)
const volume = (i: number) => doneSets(i).reduce((a, s) => a + s.reps * s.weight_kg, 0)
const totalSets = computed(() => w.active ? w.active.exercises.reduce((a, e) => a + e.sets.filter((s) => s.completed).length, 0) : 0)
const totalVolume = computed(() => w.active ? w.active.exercises.reduce((a, e) => a + e.sets.reduce((b, s) => b + (s.completed ? s.reps * s.weight_kg : 0), 0), 0) : 0)
const tracked = computed(() => (w.active?.exercises || []).map((e) => ({ name: e.name, sets: e.sets.filter((s) => s.completed) })).filter((e) => e.sets.length))

/* ---------- personal records (computed, so it never goes stale) ---------- */
// A completed set is a PR when its estimated 1RM beats everything logged before it
// (all previous sessions + earlier sets in this one). No history yet = no PR badge.
const prMap = computed(() => {
  const out = new Set<string>()
  w.active?.exercises.forEach((ex, i) => {
    let bar = w.history[ex.exercise_id]?.best ?? 0
    if (!bar) return
    ex.sets.forEach((s, j) => {
      if (!s.completed || s.weight_kg <= 0 || s.reps <= 0) return
      const v = e1rm(s.weight_kg, s.reps)
      if (v > bar + 0.01) { out.add(`${i}-${j}`); bar = v }
    })
  })
  return out
})
const toast = ref('')
let toastT = 0
function flash(msg: string) {
  toast.value = msg
  navigator.vibrate?.(60)
  clearTimeout(toastT)
  toastT = window.setTimeout(() => (toast.value = ''), 3500)
}

/* ---------- progressive overload ---------- */
const sg = (id: number) => w.suggestionFor(id)
const lastText = (id: number) =>
  (w.history[id]?.sets || []).slice(0, 4).map((s) => (s.weight_kg > 0 ? `${s.weight_kg}×${s.reps}` : `${s.reps} reps`)).join(' · ')
const tryText = (g: { weight_kg: number; reps: number }) => (g.weight_kg > 0 ? `${g.weight_kg} kg × ${g.reps}` : `${g.reps} reps`)
function applySuggestion(i: number) {
  const ex = w.active!.exercises[i], g = sg(ex.exercise_id)
  if (!g) return
  ex.sets.forEach((s) => { if (!s.completed) { s.weight_kg = g.weight_kg; s.reps = g.reps } })
  w.persist()
}

/* ---------- rest timer ---------- */
const REST_STEPS = [45, 60, 90, 120, 180, 240]
const rest = reactive({ end: 0, total: 0, left: 0, label: '', done: false })
let tick = 0, doneT = 0
const fmt = (s: number) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
const restPct = computed(() => (rest.done ? 100 : Math.min(100, Math.max(0, (rest.left / Math.max(1, rest.total)) * 100))))
const restOf = (i: number) => w.active!.exercises[i].sets[0]?.rest_sec ?? 90

function startRest(sec: number, label: string) {
  clearInterval(tick); clearTimeout(doneT)
  Object.assign(rest, { end: Date.now() + sec * 1000, total: sec, left: sec, label, done: false })
  tick = window.setInterval(update, 250)
}
function update() {
  const left = Math.ceil((rest.end - Date.now()) / 1000)
  if (left <= 0) return stopRest(true)
  rest.left = left
}
function stopRest(finished = false) {
  clearInterval(tick); clearTimeout(doneT)
  rest.left = 0; rest.end = 0; rest.done = finished
  if (finished) { navigator.vibrate?.([200, 100, 200]); doneT = window.setTimeout(() => (rest.done = false), 4000) }
}
function adjustRest(d: number) {
  rest.end += d * 1000; rest.total = Math.max(1, rest.total + d)
  update()
}
function cycleRest(i: number) {
  const ex = w.active!.exercises[i], cur = restOf(i)
  const next = REST_STEPS.find((x) => x > cur) ?? REST_STEPS[0]
  ex.sets.forEach((s) => (s.rest_sec = next))
  w.persist()
}
onUnmounted(() => { clearInterval(tick); clearTimeout(doneT); clearTimeout(toastT) })

/* ---------- actions ---------- */
function done(i: number, j: number) {
  const ex = w.active!.exercises[i], s = ex.sets[j]
  s.completed = !s.completed
  w.persist()
  if (!s.completed) return
  if (prMap.value.has(`${i}-${j}`)) flash(`New PR on ${ex.name}: ${s.weight_kg} kg × ${s.reps}`)
  const remaining = w.active!.exercises.reduce((a, e) => a + e.sets.filter((x) => !x.completed).length, 0)
  if (remaining > 0) startRest(s.rest_sec || 90, ex.name)
}
async function doFinish() {
  confirmState.value = null
  localPRs.value = prMap.value.size
  stopRest()
  summary.value = (await w.finish()) || {}
}
function doDiscard() { confirmState.value = null; stopRest(); w.discard(); router.push('/') }
function add(e: Exercise) { w.addExercise(e.id, e.name); picker.value = false }
</script>

<template>
  <div v-if="summary" class="card text-center space-y-3 mt-10">
    <p class="text-3xl font-black">Workout saved</p>
    <p v-if="summary.queued" class="text-neutral-400">You're offline. It will sync automatically when you're back online.</p>
    <template v-else>
      <p class="text-neutral-300">{{ Math.round(summary.volume_kg) }} kg total volume</p>
      <p v-if="summary.new_prs?.length" class="text-brand font-bold">{{ summary.new_prs.length }} new personal record(s)!</p>
      <p v-else-if="localPRs" class="text-brand font-bold">{{ localPRs }} new personal record{{ localPRs > 1 ? 's' : '' }}!</p>
    </template>
    <button class="btn w-full" @click="router.push('/')">Done</button>
  </div>

  <div v-else-if="!w.active" class="text-center mt-16 space-y-4">
    <p class="text-neutral-400">No workout in progress.</p>
    <button class="btn" @click="w.start()">Start empty workout</button>
    <button class="btn-ghost" @click="router.push('/routines')">Pick a routine</button>
  </div>

  <div v-else class="space-y-4">
    <div class="sticky top-0 z-10 -mx-4 px-4 py-3 bg-ink/95 backdrop-blur flex items-center justify-between border-b border-line">
      <p class="font-bold text-lg">{{ w.active.name }}</p>
      <div class="flex gap-2">
        <button class="btn-ghost" @click="confirmState = 'discard'"><X :size="18" /></button>
        <button class="btn" @click="confirmState = 'finish'">Finish</button>
      </div>
    </div>

    <div class="card border-brand/40">
      <p class="flex items-center gap-2 font-semibold mb-3"><Activity :size="18" class="text-brand" />Live Track</p>
      <div class="grid grid-cols-3 gap-2 text-center mb-3">
        <div><p class="text-2xl font-black">{{ totalSets }}</p><p class="text-xs text-neutral-500">Sets done</p></div>
        <div><p class="text-2xl font-black">{{ Math.round(totalVolume) }}</p><p class="text-xs text-neutral-500">Volume (kg)</p></div>
        <div><p class="text-2xl font-black">{{ tracked.length }}</p><p class="text-xs text-neutral-500">Exercises</p></div>
      </div>
      <p v-if="!tracked.length" class="text-sm text-neutral-500">Check off each set after you lift it. Your completed sets will show up here.</p>
      <div v-for="e in tracked" :key="e.name" class="py-2 border-t border-line">
        <p class="text-sm font-semibold">{{ e.name }}</p>
        <div class="flex flex-wrap gap-2 mt-1"><span v-for="(s, k) in e.sets" :key="k" class="px-2 py-0.5 rounded-lg bg-brand/20 text-brand text-xs">{{ s.weight_kg }}kg × {{ s.reps }}</span></div>
      </div>
    </div>

    <div v-for="(ex, i) in w.active.exercises" :key="i" class="card">
      <div class="flex justify-between items-baseline gap-3 mb-3">
        <p class="font-bold min-w-0 truncate">{{ ex.name }}</p>
        <p class="text-xs text-neutral-400 shrink-0">{{ doneSets(i).length }}/{{ ex.sets.length }} sets · {{ Math.round(volume(i)) }} kg</p>
      </div>

      <!-- progressive overload hint -->
      <div v-if="sg(ex.exercise_id) && doneSets(i).length < ex.sets.length" class="mb-3 flex items-center justify-between gap-3 rounded-xl border border-line bg-ink/60 px-3 py-2.5">
        <div class="min-w-0 text-xs">
          <p class="text-neutral-500 truncate">Last time: {{ lastText(ex.exercise_id) }}</p>
          <p class="mt-0.5 text-sm font-semibold text-neutral-100">Try {{ tryText(sg(ex.exercise_id)!) }}</p>
          <p class="text-neutral-500">{{ sg(ex.exercise_id)!.note }}</p>
        </div>
        <button type="button" class="shrink-0 px-3 py-1.5 rounded-lg bg-brand/15 text-brand text-sm font-semibold" @click="applySuggestion(i)">Apply</button>
      </div>

      <div class="grid grid-cols-[28px_1fr_1fr_44px_28px] gap-2 text-xs text-neutral-500 mb-1 px-1"><span>#</span><span>kg</span><span>Reps</span><span /><span /></div>
      <div v-for="(s, j) in ex.sets" :key="j" class="grid grid-cols-[28px_1fr_1fr_44px_28px] gap-2 items-center mb-2" :class="s.completed && !prMap.has(`${i}-${j}`) && 'opacity-60'">
        <span class="text-center" :class="prMap.has(`${i}-${j}`) ? 'text-brand' : 'text-neutral-400'">
          <Trophy v-if="prMap.has(`${i}-${j}`)" :size="16" class="mx-auto" /><template v-else>{{ j + 1 }}</template>
        </span>
        <input v-model.number="s.weight_kg" type="number" inputmode="decimal" min="0" step="0.5" class="input !px-2 text-center" @change="w.persist()" />
        <input v-model.number="s.reps" type="number" inputmode="numeric" min="0" class="input !px-2 text-center" @change="w.persist()" />
        <button class="h-10 rounded-xl flex items-center justify-center" :class="s.completed ? 'bg-brand' : 'bg-line'" @click="done(i, j)"><Check :size="18" /></button>
        <button class="text-neutral-600" @click="w.removeSet(i, j)"><X :size="16" /></button>
      </div>

      <div class="flex items-center justify-between mt-1">
        <button class="text-sm text-brand font-semibold" @click="w.addSet(i)">+ Add set</button>
        <button type="button" class="inline-flex items-center gap-1.5 text-xs text-neutral-400 px-2.5 py-1.5 rounded-lg bg-line" aria-label="Change rest time" @click="cycleRest(i)"><Timer :size="13" />Rest {{ fmt(restOf(i)) }}</button>
      </div>
    </div>

    <button class="btn-ghost w-full" @click="picker = !picker"><Plus :size="18" />Add exercise</button>
    <div v-if="picker" class="card max-h-72 overflow-y-auto">
      <button v-for="e in exercises" :key="e.id" class="w-full flex justify-between py-2 border-b border-line last:border-0 text-left" @click="add(e)"><span>{{ e.name }}</span><span class="text-xs text-neutral-500 capitalize">{{ e.muscle_group }}</span></button>
    </div>

    <ConfirmModal v-if="confirmState === 'finish'" title="Finish workout?"
      :message="`${totalSets} sets completed · ${Math.round(totalVolume)} kg total volume. Your workout will be saved.`"
      confirm-text="Finish" cancel-text="Keep going" @confirm="doFinish" @cancel="confirmState = null" />
    <ConfirmModal v-if="confirmState === 'discard'" title="Discard workout?"
      message="All the sets you logged in this session will be lost."
      confirm-text="Discard" cancel-text="Cancel" danger @confirm="doDiscard" @cancel="confirmState = null" />

    <Teleport to="body">
      <!-- PR toast -->
      <div v-if="toast" class="fixed inset-x-0 z-[60] px-4 top-[max(1rem,env(safe-area-inset-top))] pointer-events-none">
        <div class="max-w-md mx-auto flex items-center gap-3 rounded-2xl bg-brand text-white px-4 py-3 shadow-2xl">
          <Trophy :size="20" class="shrink-0" /><p class="text-sm font-semibold">{{ toast }}</p>
        </div>
      </div>

      <!-- rest timer -->
      <div v-if="rest.left > 0 || rest.done" class="fixed inset-x-0 z-40 px-4 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] md:bottom-4 md:left-60 pointer-events-none">
        <div class="pointer-events-auto max-w-3xl mx-auto rounded-2xl border border-line bg-panel/95 backdrop-blur shadow-2xl overflow-hidden">
          <div class="flex items-center gap-2 px-4 py-3">
            <div class="min-w-0 flex-1">
              <p class="text-xs text-neutral-400 truncate">{{ rest.done ? 'Rest over' : `Rest · ${rest.label}` }}</p>
              <p class="text-2xl font-black tabular-nums leading-tight" :class="rest.done ? 'text-brand' : ''">{{ rest.done ? 'Next set' : fmt(rest.left) }}</p>
            </div>
            <template v-if="!rest.done">
              <button type="button" class="px-2.5 py-2 rounded-lg bg-line text-sm font-semibold" @click="adjustRest(-15)">−15</button>
              <button type="button" class="px-2.5 py-2 rounded-lg bg-line text-sm font-semibold" @click="adjustRest(15)">+15</button>
            </template>
            <button type="button" class="px-3 py-2 rounded-lg bg-brand/15 text-brand text-sm font-semibold" @click="stopRest()">{{ rest.done ? 'Dismiss' : 'Skip' }}</button>
          </div>
          <div class="h-1 bg-line"><div class="h-full bg-brand transition-[width] duration-300 ease-linear" :style="{ width: restPct + '%' }" /></div>
        </div>
      </div>
    </Teleport>
  </div>
</template>