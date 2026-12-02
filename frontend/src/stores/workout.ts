import { defineStore } from 'pinia'
import { api } from '@/services/api'
import type { SessionExercise, Routine } from '@/types'
const ACTIVE = 'ft_active', QUEUE = 'ft_queue', HIST = 'ft_history'
const REP_FLOOR = 8, REP_CEILING = 12, WEIGHT_STEP = 2.5
export interface HistEntry { date: string; sets: { weight_kg: number; reps: number }[]; best: number }
export interface Suggestion { weight_kg: number; reps: number; note: string }
/** Estimated one-rep max (Epley). */
export const e1rm = (weight: number, reps: number) => weight * (1 + reps / 30)
const load = (k: string, d: any) => { try { return JSON.parse(localStorage.getItem(k) || '') ?? d } catch { return d } }
export const useWorkout = defineStore('workout', {
  state: () => ({ active: load(ACTIVE, null) as null | { uuid: string; name: string; routine_id: number | null; started_at: string; exercises: SessionExercise[] }, queue: load(QUEUE, []) as any[], history: load(HIST, {}) as Record<number, HistEntry> }),
  actions: {
    persist() { localStorage.setItem(ACTIVE, JSON.stringify(this.active)); localStorage.setItem(QUEUE, JSON.stringify(this.queue)); localStorage.setItem(HIST, JSON.stringify(this.history)) },
    start(routine?: Routine) {
      this.active = { uuid: crypto.randomUUID(), name: routine?.name || 'Quick Workout', routine_id: routine?.id ?? null, started_at: new Date().toISOString(),
        exercises: (routine?.exercises || []).map((e) => ({ exercise_id: e.exercise_id, name: e.name, sets: Array.from({ length: e.target_sets }, () => ({ reps: e.target_reps, weight_kg: 0, rest_sec: 90, completed: false })) })) }
      this.persist()
    },
    addExercise(id: number, name: string) { this.active?.exercises.push({ exercise_id: id, name, sets: [{ reps: 10, weight_kg: 0, rest_sec: 90, completed: false }] }); this.persist() },
    addSet(i: number) { const ex = this.active!.exercises[i]; const l = ex.sets[ex.sets.length - 1]; ex.sets.push({ reps: l?.reps ?? 10, weight_kg: l?.weight_kg ?? 0, rest_sec: l?.rest_sec ?? 90, completed: false }); this.persist() },
    removeSet(i: number, j: number) { this.active!.exercises[i].sets.splice(j, 1); this.persist() },
    /** Remember what was lifted so the next session can suggest progression and detect PRs. */
    record(active: { exercises: SessionExercise[] }) {
      for (const ex of active.exercises) {
        const done = ex.sets.filter((s) => s.completed && s.reps > 0)
        if (!done.length) continue
        const prev = this.history[ex.exercise_id]?.best ?? 0
        const best = Math.max(prev, ...done.map((s) => (s.weight_kg > 0 ? e1rm(s.weight_kg, s.reps) : 0)))
        this.history[ex.exercise_id] = { date: new Date().toISOString(), sets: done.map((s) => ({ weight_kg: s.weight_kg, reps: s.reps })), best }
      }
    },
    /** Double progression: add a rep until the ceiling, then add weight and reset reps. */
    suggestionFor(id: number): Suggestion | null {
      const h = this.history[id]
      if (!h?.sets.length) return null
      const top = h.sets.reduce((a, b) => (b.weight_kg > a.weight_kg || (b.weight_kg === a.weight_kg && b.reps > a.reps) ? b : a))
      if (top.weight_kg <= 0) return { weight_kg: 0, reps: top.reps + 1, note: 'Beat last time by one rep.' }
      if (top.reps >= REP_CEILING) return { weight_kg: top.weight_kg + WEIGHT_STEP, reps: REP_FLOOR, note: `You hit ${top.reps} reps. Time to add weight.` }
      return { weight_kg: top.weight_kg, reps: top.reps + 1, note: 'Same weight, one more rep.' }
    },
    discard() { this.active = null; this.persist() },
    async finish() {
      if (!this.active) return null
      this.record(this.active)
      const payload = { ...this.active, client_uuid: this.active.uuid, finished_at: new Date().toISOString() }
      this.active = null
      try { const r = await api('/sessions', { method: 'POST', body: payload }); this.persist(); return r }
      catch { this.queue.push(payload); this.persist(); return { queued: true } }
    },
    async sync() {
      if (!navigator.onLine || !localStorage.getItem('ft_token')) return
      const rest: any[] = []
      for (const p of this.queue) { try { await api('/sessions', { method: 'POST', body: p }) } catch { rest.push(p) } }
      this.queue = rest; this.persist()
    },
  },
})