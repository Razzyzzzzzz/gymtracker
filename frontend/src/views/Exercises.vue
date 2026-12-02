<script setup lang="ts">
import { onMounted, onUnmounted, ref, computed, reactive, watch } from 'vue'
import { Plus, Trash2, Search, ChevronDown, X } from 'lucide-vue-next'
import { api } from '@/services/api'
import { MUSCLES, type Exercise } from '@/types'
import ConfirmModal from '@/components/ConfirmModal.vue'

const list = ref<Exercise[]>([]), filter = ref('all'), query = ref('')
const show = ref(false), saving = ref(false), error = ref('')
const open = ref<number | null>(null), toDelete = ref<Exercise | null>(null)
const f = reactive({ name: '', muscle_group: 'chest', equipment: '', instructions: '' })

const load = async () => (list.value = await api('/exercises'))
onMounted(load)

watch(show, (v) => { document.body.style.overflow = v ? 'hidden' : '' })
onUnmounted(() => { document.body.style.overflow = '' })

const shown = computed(() => {
  const q = query.value.trim().toLowerCase()
  return list.value.filter((e) =>
    (filter.value === 'all' || e.muscle_group === filter.value) &&
    (!q || e.name.toLowerCase().includes(q) || (e.equipment || '').toLowerCase().includes(q)))
})
const grouped = computed(() => {
  const m = new Map<string, Exercise[]>()
  for (const e of shown.value) { if (!m.has(e.muscle_group)) m.set(e.muscle_group, []); m.get(e.muscle_group)!.push(e) }
  const order = (n: string) => (MUSCLES as readonly string[]).indexOf(n)
  return [...m].map(([name, items]) => ({ name, items })).sort((a, b) => order(a.name) - order(b.name))
})

function openSheet() {
  error.value = ''
  if (filter.value !== 'all') f.muscle_group = filter.value
  show.value = true
}
function closeSheet() { show.value = false; error.value = '' }

async function add() {
  if (!f.name.trim() || saving.value) return
  saving.value = true; error.value = ''
  try {
    await api('/exercises', { method: 'POST', body: { ...f, name: f.name.trim(), equipment: f.equipment.trim(), instructions: f.instructions.trim() } })
    Object.assign(f, { name: '', equipment: '', instructions: '' })
    closeSheet(); load()
  } catch {
    error.value = 'Could not save the exercise. Check your connection and try again.'
  } finally {
    saving.value = false
  }
}

async function removeExercise() {
  const e = toDelete.value; toDelete.value = null
  if (e) { await api(`/exercises/${e.id}`, { method: 'DELETE' }); open.value = null; load() }
}
</script>

<template>
  <div class="space-y-4">
    <!-- header -->
    <div class="flex items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-black">Exercises</h1>
        <p class="text-xs text-neutral-500">{{ list.length }} in your library</p>
      </div>
      <button class="btn" @click="openSheet"><Plus :size="18" />Custom</button>
    </div>

    <!-- search -->
    <div class="relative">
      <Search :size="16" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 pointer-events-none" />
      <input v-model="query" type="search" class="input !pl-10" placeholder="Search exercises or equipment" autocomplete="off" />
    </div>

    <!-- muscle filter -->
    <div class="no-scrollbar flex gap-2 overflow-x-auto -mx-4 px-4">
      <button
        v-for="m in ['all', ...MUSCLES]" :key="m" type="button"
        class="shrink-0 px-3.5 py-1.5 rounded-full text-sm capitalize whitespace-nowrap transition-colors"
        :class="filter === m ? 'bg-brand text-white font-semibold' : 'bg-panel text-neutral-400'"
        @click="filter = m"
      >{{ m }}</button>
    </div>

    <p v-if="list.length && !shown.length" class="text-sm text-neutral-500 text-center py-12">No exercises match your search.</p>

    <!-- grouped list -->
    <section v-for="g in grouped" :key="g.name" class="space-y-2">
      <h2 v-if="filter === 'all'" class="px-1 text-sm font-semibold text-neutral-400 capitalize">
        {{ g.name }} <span class="ml-1 font-normal text-neutral-600">{{ g.items.length }}</span>
      </h2>
      <ul class="card !p-0 divide-y divide-line overflow-hidden">
        <li v-for="e in g.items" :key="e.id">
          <button type="button" class="w-full flex items-center gap-3 px-4 py-3.5 text-left" :aria-expanded="open === e.id" @click="open = open === e.id ? null : e.id">
            <span class="min-w-0 flex-1">
              <span class="flex items-center gap-2">
                <span class="font-semibold truncate">{{ e.name }}</span>
                <span v-if="e.user_id" class="shrink-0 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-brand/15 text-brand">Custom</span>
              </span>
              <span class="block text-xs text-neutral-500 mt-0.5 truncate">{{ e.equipment || 'No equipment' }}</span>
            </span>
            <ChevronDown :size="18" class="shrink-0 text-neutral-500 transition-transform" :class="open === e.id ? 'rotate-180' : ''" />
          </button>
          <div v-if="open === e.id" class="px-4 pb-4 space-y-3">
            <p class="text-sm text-neutral-300 whitespace-pre-line">{{ e.instructions || 'No instructions yet.' }}</p>
            <button v-if="e.user_id" type="button" class="inline-flex items-center gap-1.5 text-sm text-red-400" @click="toDelete = e"><Trash2 :size="15" />Delete exercise</button>
          </div>
        </li>
      </ul>
    </section>

    <!-- custom exercise sheet -->
    <Teleport to="body">
      <div v-if="show" class="fixed inset-0 z-50 bg-ink flex flex-col" role="dialog" aria-modal="true">
        <header class="border-b border-line">
          <div class="max-w-xl w-full mx-auto flex items-center gap-3 px-4 py-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
            <button type="button" class="p-1 -m-1 text-neutral-400" aria-label="Close" @click="closeSheet"><X :size="22" /></button>
            <h2 class="text-lg font-black">New exercise</h2>
          </div>
        </header>

        <div class="flex-1 overflow-y-auto">
          <div class="max-w-xl w-full mx-auto px-4 py-6 space-y-6">
            <div class="space-y-2">
              <label for="ex-name" class="text-sm text-neutral-400">Name</label>
              <input id="ex-name" v-model="f.name" class="input" placeholder="e.g. Cable Fly" maxlength="60" autocomplete="off" />
            </div>
            <div class="space-y-2">
              <p class="text-sm text-neutral-400">Muscle group</p>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="m in MUSCLES" :key="m" type="button"
                  class="px-3.5 py-1.5 rounded-full text-sm capitalize"
                  :class="f.muscle_group === m ? 'bg-brand text-white font-semibold' : 'bg-line text-neutral-400'"
                  @click="f.muscle_group = m"
                >{{ m }}</button>
              </div>
            </div>
            <div class="space-y-2">
              <label for="ex-equip" class="text-sm text-neutral-400">Equipment <span class="text-neutral-600">(optional)</span></label>
              <input id="ex-equip" v-model="f.equipment" class="input" placeholder="e.g. Cable machine" autocomplete="off" />
            </div>
            <div class="space-y-2">
              <label for="ex-notes" class="text-sm text-neutral-400">Instructions <span class="text-neutral-600">(optional)</span></label>
              <textarea id="ex-notes" v-model="f.instructions" class="input" rows="4" placeholder="Setup, form cues, tempo…" />
            </div>
          </div>
        </div>

        <footer class="border-t border-line bg-ink">
          <div class="max-w-xl w-full mx-auto px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <p v-if="error" class="text-sm text-red-500 mb-2">{{ error }}</p>
            <button type="button" class="btn w-full disabled:opacity-40" :disabled="!f.name.trim() || saving" @click="add">{{ saving ? 'Saving…' : 'Save exercise' }}</button>
          </div>
        </footer>
      </div>
    </Teleport>

    <ConfirmModal
      v-if="toDelete" title="Delete exercise?" :message="`“${toDelete.name}” will be permanently removed from your library.`"
      confirm-text="Delete" danger @confirm="removeExercise" @cancel="toDelete = null"
    />
  </div>
</template>

<style scoped>
.no-scrollbar { scrollbar-width: none; }
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>