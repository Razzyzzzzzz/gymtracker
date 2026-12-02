<script setup lang="ts">
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { Home, ListChecks, Dumbbell, Play, LogOut, CalendarDays } from 'lucide-vue-next'
import { useAuth } from '@/stores/auth'
import { useWorkout } from '@/stores/workout'
const auth = useAuth(), w = useWorkout(), router = useRouter()
const nav = [{ to: '/', label: 'Home', icon: Home }, { to: '/history', label: 'History', icon: CalendarDays }, { to: '/routines', label: 'Routines', icon: ListChecks }, { to: '/exercises', label: 'Exercises', icon: Dumbbell }, { to: '/workout', label: 'Workout', icon: Play }]
const out = () => { auth.logout(); router.push('/login') }
</script>
<template>
  <div class="min-h-screen md:flex">
    <aside class="hidden md:flex w-60 flex-col border-r border-line p-5 gap-2 sticky top-0 h-screen">
      <div class="text-2xl font-black mb-6">FIT<span class="text-brand">TRACK</span></div>
      <RouterLink v-for="n in nav" :key="n.to" :to="n.to" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-neutral-400 hover:bg-panel" exact-active-class="!bg-panel !text-white">
        <component :is="n.icon" :size="20" />{{ n.label }}<span v-if="n.to==='/workout' && w.active" class="ml-auto w-2 h-2 rounded-full bg-brand animate-pulse"/>
      </RouterLink>
      <button class="mt-auto flex items-center gap-3 px-3 py-2.5 text-neutral-500" @click="out"><LogOut :size="20" />Logout</button>
    </aside>
    <main class="flex-1 p-4 pb-28 md:p-8 max-w-3xl w-full mx-auto"><RouterView /></main>
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-ink/95 backdrop-blur border-t border-line grid grid-cols-5 pb-[env(safe-area-inset-bottom)]">
      <RouterLink v-for="n in nav" :key="n.to" :to="n.to" class="relative flex flex-col items-center gap-1 py-2.5 text-[11px] text-neutral-500" exact-active-class="!text-brand">
        <component :is="n.icon" :size="22" />{{ n.label }}<span v-if="n.to==='/workout' && w.active" class="absolute top-2 right-4 w-2 h-2 rounded-full bg-brand animate-pulse"/>
      </RouterLink>
    </nav>
  </div>
</template>