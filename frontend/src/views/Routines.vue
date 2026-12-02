<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, Check, Minus, Play, Plus, Search, Trash2, X } from 'lucide-vue-next'
import { api } from '@/services/api'
import { useWorkout } from '@/stores/workout'
import type { Exercise, Routine } from '@/types'
import ConfirmModal from '@/components/ConfirmModal.vue'

interface Pick { exercise_id: number; target_sets: number; target_reps: number }

const w = useWorkout(), router = useRouter()
const routines = ref<Routine[]>([]), exercises = ref<Exercise[]>([])
const show = ref(false), step = ref<1 | 2>(1), saving = ref(false), error = ref('')
const query = ref(''), group = ref('All')
const f = reactive({ name: '', days: [] as number[], picks: [] as Pick[] })

// app-styled confirm dialog (replaces native confirm())
interface Ask { title: string; message: string; confirmText: string; danger?: boolean; run: () => void }
const ask = ref<Ask | null>(null)
function onConfirm() { const a = ask.value; ask.value = null; a?.run() }

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

const load = async () => ([routines.value, exercises.value] = await Promise.all([api('/routines'), api('/exercises')]))
onMounted(load)

watch(show, (v) => { document.body.style.overflow = v ? 'hidden' : '' })
onUnmounted(() => { document.body.style.overflow = '' })

const groups = computed(() => ['All', ...new Set(exercises.value.map((e) => e.muscle_group))])
const filtered = computed(() => {
  const q = query.value.trim().toLowerCase()
  return exercises.value.filter((e) => (group.value === 'All' || e.muscle_group === group.value) && e.name.toLowerCase().includes(q))
})
const getPick = (id: number) => f.picks.find((p) => p.exercise_id === id)
const canSave = computed(() => f.picks.length > 0 && !saving.value)

function toggleDay(i: number) {
  const k = f.days.indexOf(i)
  k < 0 ? f.days.push(i) : f.days.splice(k, 1)
}
function togglePick(e: Exercise) {
  const k = f.picks.findIndex((p) => p.exercise_id === e.id)
  k >= 0 ? f.picks.splice(k, 1) : f.picks.push({ exercise_id: e.id, target_sets: 3, target_reps: 10 })
}
function bump(p: Pick, key: 'target_sets' | 'target_reps', d: number) {
  const [min, max] = key === 'target_sets' ? [1, 10] : [1, 50]
  p[key] = Math.min(max, Math.max(min, p[key] + d))
}

function openSheet() { step.value = 1; error.value = ''; show.value = true }
function back() {
  if (step.value === 2) return void (step.value = 1)
  if (!f.name && !f.picks.length) return reset()
  ask.value = { title: 'Discard routine?', message: 'The routine you are building will not be saved.', confirmText: 'Discard', danger: true, run: reset }
}
function reset() {
  Object.assign(f, { name: '', days: [], picks: [] })
  query.value = ''; group.value = 'All'; error.value = ''; step.value = 1; show.value = false
}
const next = () => { if (f.name.trim()) step.value = 2 }

async function save() {
  if (!canSave.value) return
  saving.value = true; error.value = ''
  try {
    await api('/routines', { method: 'POST', body: { name: f.name.trim(), days: [...f.days].sort(), exercises: f.picks } })
    reset(); load()
  } catch {
    error.value = 'Could not save. Check your connection and try again.'
  } finally {
    saving.value = false
  }
}

function del(r: Routine) {
  ask.value = {
    title: 'Delete routine?', message: `“${r.name}” will be permanently removed.`, confirmText: 'Delete', danger: true,
    run: async () => { await api(`/routines/${r.id}`, { method: 'DELETE' }); load() },
  }
}
function go(r: Routine) { w.start(r); router.push('/workout') }
function start(r: Routine) {
  if (!w.active) return go(r)
  ask.value = { title: 'Replace current workout?', message: `Starting “${r.name}” will discard the workout you have in progress.`, confirmText: 'Replace', run: () => go(r) }
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-black">Routines</h1>
      <button class="btn" @click="openSheet"><Plus :size="18" />New</button>
    </div>

    <p v-if="!routines.length" class="text-neutral-500">No routines yet. Tap New to create your first one.</p>

    <div v-for="r in routines" :key="r.id" class="card">
      <div class="flex justify-between gap-3">
        <div class="min-w-0">
          <p class="font-bold truncate">{{ r.name }}</p>
          <p class="text-xs text-neutral-500">
            {{ r.exercises.length }} exercises<span v-if="r.days.length"> · {{ r.days.map((d) => DAYS[d]).join(', ') }}</span>
          </p>
        </div>
        <button class="text-neutral-500 p-1 -m-1" aria-label="Delete routine" @click="del(r)"><Trash2 :size="18" /></button>
      </div>
      <p class="text-sm text-neutral-400 mt-2 line-clamp-2">{{ r.exercises.map((e) => e.name).join(' · ') }}</p>
      <button class="btn mt-3 w-full" @click="start(r)"><Play :size="18" />Start</button>
    </div>

    <Teleport to="body">
      <div v-if="show" class="fixed inset-0 z-50 bg-ink flex flex-col" role="dialog" aria-modal="true">
        <!-- header -->
        <header class="border-b border-line">
          <div class="max-w-xl w-full mx-auto flex items-center gap-3 px-4 py-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
            <button type="button" class="p-1 -m-1 text-neutral-400" :aria-label="step === 2 ? 'Back' : 'Close'" @click="back">
              <ArrowLeft v-if="step === 2" :size="22" /><X v-else :size="22" />
            </button>
            <h2 class="text-lg font-black">{{ step === 1 ? 'New routine' : f.name }}</h2>
            <span class="ml-auto text-xs text-neutral-500">Step {{ step }} of 2</span>
          </div>
        </header>

        <!-- step 1: details -->
        <div v-if="step === 1" class="flex-1 overflow-y-auto">
          <div class="max-w-xl w-full mx-auto px-4 py-6 space-y-8">
            <div class="space-y-2">
              <label for="routine-name" class="text-sm text-neutral-400">Routine name</label>
              <input id="routine-name" v-model="f.name" class="input" placeholder="e.g. Push Day" maxlength="40" autocomplete="off" @keyup.enter="next" />
            </div>
            <div class="space-y-2">
              <p class="text-sm text-neutral-400">Which days? <span class="text-neutral-600">(optional)</span></p>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="(d, i) in DAYS" :key="d" type="button"
                  class="px-3.5 py-2 rounded-full text-sm"
                  :class="f.days.includes(i) ? 'bg-brand text-white' : 'bg-line text-neutral-400'"
                  @click="toggleDay(i)"
                >{{ d }}</button>
              </div>
            </div>
          </div>
        </div>

        <!-- step 2: exercises -->
        <template v-else>
          <div class="max-w-xl w-full mx-auto px-4 pt-3 space-y-3">
            <div class="relative">
              <Search :size="16" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 pointer-events-none" />
              <input v-model="query" type="search" class="input !pl-10" placeholder="Search exercises" autocomplete="off" />
            </div>
            <div class="flex gap-2 overflow-x-auto -mx-4 px-4">
              <button
                v-for="g in groups" :key="g" type="button"
                class="shrink-0 px-3 py-1 rounded-full text-sm capitalize"
                :class="group === g ? 'bg-white text-black font-semibold' : 'bg-line text-neutral-400'"
                @click="group = g"
              >{{ g }}</button>
            </div>
          </div>

          <div class="flex-1 overflow-y-auto">
            <ul class="max-w-xl w-full mx-auto px-4 divide-y divide-line">
              <li v-for="e in filtered" :key="e.id">
                <button type="button" class="w-full flex items-center gap-3 py-3 text-left" @click="togglePick(e)">
                  <span class="flex-1 min-w-0">
                    <span class="block truncate">{{ e.name }}</span>
                    <span class="block text-xs text-neutral-500 capitalize">{{ e.muscle_group }}</span>
                  </span>
                  <span
                    class="w-6 h-6 rounded-full grid place-items-center shrink-0 border"
                    :class="getPick(e.id) ? 'bg-brand border-brand text-white' : 'border-neutral-600 text-transparent'"
                  ><Check :size="14" /></span>
                </button>
                <!-- sets × reps appear only for picked exercises -->
                <div v-if="getPick(e.id)" class="flex items-center gap-4 pb-3 text-sm">
                  <div v-for="k in (['target_sets', 'target_reps'] as const)" :key="k" class="flex items-center gap-1">
                    <button type="button" class="w-7 h-7 rounded-full bg-line grid place-items-center" aria-label="Decrease" @click="bump(getPick(e.id)!, k, -1)"><Minus :size="14" /></button>
                    <span class="min-w-[4.5rem] text-center tabular-nums">{{ getPick(e.id)![k] }} {{ k === 'target_sets' ? 'sets' : 'reps' }}</span>
                    <button type="button" class="w-7 h-7 rounded-full bg-line grid place-items-center" aria-label="Increase" @click="bump(getPick(e.id)!, k, 1)"><Plus :size="14" /></button>
                  </div>
                </div>
              </li>
            </ul>
            <p v-if="!filtered.length" class="text-sm text-neutral-500 text-center py-10">No exercises found.</p>
          </div>
        </template>

        <!-- footer -->
        <footer class="border-t border-line bg-ink">
          <div class="max-w-xl w-full mx-auto px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <p v-if="error" class="text-sm text-red-500 mb-2">{{ error }}</p>
            <button v-if="step === 1" type="button" class="btn w-full disabled:opacity-40" :disabled="!f.name.trim()" @click="next">Next</button>
            <button v-else type="button" class="btn w-full disabled:opacity-40" :disabled="!canSave" @click="save">
              {{ saving ? 'Saving…' : f.picks.length ? `Save routine (${f.picks.length})` : 'Pick at least 1 exercise' }}
            </button>
          </div>
        </footer>
      </div>
    </Teleport>

    <ConfirmModal
      v-if="ask" :title="ask.title" :message="ask.message" :confirm-text="ask.confirmText" :danger="ask.danger"
      @confirm="onConfirm" @cancel="ask = null"
    />
  </div>
</template>