<script setup lang="ts">
import { onMounted, ref, computed, reactive } from 'vue'
import { ChevronLeft, ChevronRight, Plus, X, Trash2, Dumbbell, Clock } from 'lucide-vue-next'
import { api } from '@/services/api'
import ConfirmModal from '@/components/ConfirmModal.vue'
import type { Exercise } from '@/types'

const pad = (n: number) => String(n).padStart(2, '0')
const key = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const todayKey = key(new Date())
const month = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1))
const selected = ref(todayKey)
const sessions = ref<any[]>([]), exercises = ref<Exercise[]>([]), details = ref<Record<number, any>>({})
const adding = ref(false), picker = ref(false), toDelete = ref<any>(null), saving = ref(false), err = ref('')
const draft = reactive({ name: '', minutes: 60, exercises: [] as { exercise_id: number; name: string; sets: { reps: number; weight_kg: number }[] }[] })

async function load() { sessions.value = await api('/sessions') }
onMounted(async () => { await load(); exercises.value = await api('/exercises'); loadDay() })

const byDay = computed(() => { const m: Record<string, any[]> = {}; for (const s of sessions.value) (m[s.started_at.slice(0, 10)] ||= []).push(s); return m })
const daySessions = computed(() => byDay.value[selected.value] || [])
const cells = computed(() => {
  const y = month.value.getFullYear(), m = month.value.getMonth()
  const lead = new Date(y, m, 1).getDay(), days = new Date(y, m + 1, 0).getDate()
  return [...Array(lead).fill(null), ...Array.from({ length: days }, (_, i) => key(new Date(y, m, i + 1)))]
})
const title = computed(() => month.value.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }))
const selectedLabel = computed(() => new Date(selected.value + 'T00:00').toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' }))
const shift = (n: number) => (month.value = new Date(month.value.getFullYear(), month.value.getMonth() + n, 1))

async function loadDay() { for (const s of daySessions.value) if (!details.value[s.id]) details.value[s.id] = await api(`/sessions/${s.id}`) }
function pick(k: string) { selected.value = k; adding.value = false; loadDay() }

function openAdd() { Object.assign(draft, { name: '', minutes: 60, exercises: [] }); err.value = ''; adding.value = true }
function addEx(e: Exercise) { draft.exercises.push({ exercise_id: e.id, name: e.name, sets: [{ reps: 10, weight_kg: 0 }] }); picker.value = false }
function addSet(i: number) { const l = draft.exercises[i].sets.at(-1)!; draft.exercises[i].sets.push({ ...l }) }
const local = (d: Date) => `${key(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}:00`
async function save() {
  if (!draft.exercises.length) { err.value = 'Add at least one exercise.'; return }
  saving.value = true; err.value = ''
  const start = new Date(selected.value + 'T12:00:00'), end = new Date(start.getTime() + Math.max(1, draft.minutes) * 60000)
  try {
    await api('/sessions', { method: 'POST', body: { name: draft.name.trim() || 'Workout', started_at: local(start), finished_at: local(end),
      exercises: draft.exercises.map((e) => ({ exercise_id: e.exercise_id, sets: e.sets.map((s) => ({ ...s, rest_sec: 60, completed: true })) })) } })
    adding.value = false; await load(); await loadDay()
  } catch (e: any) { err.value = e.message } finally { saving.value = false }
}
async function remove() { const s = toDelete.value; toDelete.value = null; if (s) { await api(`/sessions/${s.id}`, { method: 'DELETE' }); delete details.value[s.id]; load() } }
</script>

<template>
  <div class="space-y-4">
    <h1 class="text-2xl font-black">History</h1>

    <!-- Calendar -->
    <section class="card !p-4">
      <div class="flex items-center justify-between mb-3">
        <button class="p-2 text-neutral-400" @click="shift(-1)"><ChevronLeft :size="20" /></button>
        <p class="font-semibold">{{ title }}</p>
        <button class="p-2 text-neutral-400" @click="shift(1)"><ChevronRight :size="20" /></button>
      </div>
      <div class="grid grid-cols-7 text-center text-[11px] text-neutral-500 mb-1"><span v-for="(d, i) in ['S','M','T','W','T','F','S']" :key="i">{{ d }}</span></div>
      <div class="grid grid-cols-7 gap-1">
        <template v-for="(c, i) in cells" :key="i">
          <span v-if="!c" />
          <button v-else class="relative h-10 rounded-xl text-sm transition" :class="[c === selected ? 'bg-brand text-white font-bold' : c === todayKey ? 'bg-line text-white' : 'text-neutral-300 hover:bg-line']" @click="pick(c)">
            {{ Number(c.slice(8)) }}
            <span v-if="byDay[c]" class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full" :class="c === selected ? 'bg-white' : 'bg-brand'" />
          </button>
        </template>
      </div>
    </section>

    <!-- Selected day -->
    <div class="flex items-center justify-between">
      <p class="font-semibold">{{ selectedLabel }}</p>
      <button v-if="!adding" class="btn !py-2 !px-3 text-sm" @click="openAdd"><Plus :size="16" />Log workout</button>
    </div>

    <!-- Manual log form -->
    <form v-if="adding" class="card space-y-3" @submit.prevent="save">
      <div class="flex gap-2">
        <input v-model="draft.name" class="input" placeholder="Workout name (e.g. Chest day)" />
        <div class="relative w-28 shrink-0"><input v-model.number="draft.minutes" type="number" min="1" class="input !pr-10" /><span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-neutral-500">min</span></div>
      </div>
      <div v-for="(ex, i) in draft.exercises" :key="i" class="rounded-xl border border-line p-3">
        <div class="flex justify-between mb-2"><p class="font-semibold text-sm">{{ ex.name }}</p><button type="button" class="text-neutral-500" @click="draft.exercises.splice(i, 1)"><X :size="16" /></button></div>
        <div class="grid grid-cols-[24px_1fr_1fr_24px] gap-2 text-[11px] text-neutral-500 mb-1"><span>#</span><span>kg</span><span>Reps</span><span /></div>
        <div v-for="(s, j) in ex.sets" :key="j" class="grid grid-cols-[24px_1fr_1fr_24px] gap-2 items-center mb-2">
          <span class="text-center text-neutral-400 text-sm">{{ j + 1 }}</span>
          <input v-model.number="s.weight_kg" type="number" inputmode="decimal" min="0" step="0.5" class="input !px-2 text-center" />
          <input v-model.number="s.reps" type="number" inputmode="numeric" min="0" class="input !px-2 text-center" />
          <button type="button" class="text-neutral-600" @click="ex.sets.length > 1 && ex.sets.splice(j, 1)"><X :size="14" /></button>
        </div>
        <button type="button" class="text-sm text-brand font-semibold" @click="addSet(i)">+ Add set</button>
      </div>
      <button type="button" class="btn-ghost w-full" @click="picker = !picker"><Plus :size="16" />Add exercise</button>
      <div v-if="picker" class="max-h-56 overflow-y-auto rounded-xl border border-line">
        <button v-for="e in exercises" :key="e.id" type="button" class="w-full flex justify-between px-3 py-2 border-b border-line last:border-0 text-left" @click="addEx(e)"><span>{{ e.name }}</span><span class="text-xs text-neutral-500 capitalize">{{ e.muscle_group }}</span></button>
      </div>
      <p v-if="err" class="text-sm text-red-400">{{ err }}</p>
      <div class="grid grid-cols-2 gap-3"><button type="button" class="btn-ghost" @click="adding = false">Cancel</button><button class="btn" :disabled="saving">{{ saving ? 'Saving…' : 'Save workout' }}</button></div>
    </form>

    <!-- Sessions of the day -->
    <p v-if="!daySessions.length && !adding" class="card text-center text-sm text-neutral-500"><Dumbbell :size="24" class="mx-auto mb-2 text-neutral-600" />No workout logged for this day.</p>
    <div v-for="s in daySessions" :key="s.id" class="card">
      <div class="flex items-start justify-between">
        <div><p class="font-bold">{{ s.name }}</p>
          <p class="flex items-center gap-1 text-xs text-neutral-500 mt-0.5"><Clock :size="11" />{{ Math.max(1, Math.round(s.duration_sec / 60)) }} min<span v-if="s.volume_kg > 0"> · {{ Math.round(s.volume_kg).toLocaleString() }} kg volume</span></p></div>
        <button class="p-1 text-neutral-600 hover:text-red-400" @click="toDelete = s"><Trash2 :size="16" /></button>
      </div>
      <div v-for="e in details[s.id]?.exercises" :key="e.id" class="mt-3 pt-3 border-t border-line">
        <p class="text-sm font-semibold">{{ e.name }}</p>
        <div class="flex flex-wrap gap-2 mt-1.5"><span v-for="x in e.sets" :key="x.set_number" class="px-2 py-0.5 rounded-lg text-xs" :class="x.completed == 1 ? 'bg-brand/20 text-brand' : 'bg-line text-neutral-500'">{{ Number(x.weight_kg) }}kg × {{ x.reps }}</span></div>
      </div>
    </div>

    <ConfirmModal v-if="toDelete" title="Delete workout?" :message="`“${toDelete.name}” will be removed from your history.`" confirm-text="Delete" danger @confirm="remove" @cancel="toDelete = null" />
  </div>
</template>