<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Dumbbell, Mail, Lock, User, Eye, EyeOff, TrendingUp, Trophy, WifiOff, Loader2, AlertCircle, Check, ArrowRight } from 'lucide-vue-next'
import { useAuth } from '@/stores/auth'

const auth = useAuth(), router = useRouter()
const mode = ref<'login' | 'register'>('login'), err = ref(''), busy = ref(false), showPw = ref(false), caps = ref(false)
const online = ref(navigator.onLine)
const f = reactive({ name: '', email: '', password: '' })

const setOnline = () => (online.value = navigator.onLine)
onMounted(() => { window.addEventListener('online', setOnline); window.addEventListener('offline', setOnline) })
onUnmounted(() => { window.removeEventListener('online', setOnline); window.removeEventListener('offline', setOnline) })

const features = [
  { icon: TrendingUp, title: 'Know what to lift next', text: 'Suggestions based on your last session.' },
  { icon: Trophy, title: 'Beat your records', text: 'Personal records are detected as you train.' },
  { icon: WifiOff, title: 'Works offline', text: 'Log in the gym, sync when you are back online.' },
]
const week = [true, true, false, true, false, false, false]
const dayLetters = ['M', 'T', 'W', 'T', 'F', 'S', 'S']

// password strength (register only)
const strength = computed(() => {
  const p = f.password
  let n = 0
  if (p.length >= 8) n++
  if (p.length >= 12) n++
  if (/[a-z]/.test(p) && /[A-Z]/.test(p)) n++
  if (/\d/.test(p) && /[^A-Za-z0-9]/.test(p)) n++
  return p ? Math.max(1, n) : 0
})
const strengthLabel = computed(() => ['', 'Weak', 'Fair', 'Good', 'Strong'][strength.value])
const strengthColor = ['', 'bg-red-500', 'bg-amber-500', 'bg-lime-500', 'bg-green-500']

function setMode(m: 'login' | 'register') { mode.value = m; err.value = ''; f.password = ''; showPw.value = false }
const onKey = (e: KeyboardEvent) => (caps.value = !!e.getModifierState?.('CapsLock'))

async function go() {
  if (busy.value) return
  err.value = ''; busy.value = true
  try { await auth.submit(mode.value, { ...f }); router.push('/') }
  catch (e: any) {
    err.value = e instanceof TypeError
      ? 'Can’t reach the server. Check your connection and try again.'
      : e?.message || 'Something went wrong. Please try again.'
  } finally { busy.value = false }
}
</script>

<template>
  <div class="min-h-screen lg:grid lg:grid-cols-2 bg-ink">
    <!-- brand panel (desktop) -->
    <aside class="hidden lg:flex relative overflow-hidden flex-col justify-between p-12 bg-panel border-r border-line">
      <div class="absolute inset-0 pointer-events-none" style="background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.035) 0 1px, transparent 1px 12px)" />
      <div class="absolute inset-y-0 left-0 w-1.5 bg-brand" />
      <div class="relative flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-brand flex items-center justify-center"><Dumbbell :size="24" /></div>
        <span class="text-2xl font-black tracking-tight">FIT<span class="text-brand">TRACK</span></span>
      </div>

      <div class="relative space-y-10 max-w-md">
        <h2 class="text-5xl font-black leading-[1.05] tracking-tight">Every rep counts.<br />Make it count.</h2>
        <ul class="space-y-5">
          <li v-for="x in features" :key="x.title" class="flex gap-4">
            <div class="w-10 h-10 shrink-0 rounded-lg bg-brand/15 text-brand flex items-center justify-center"><component :is="x.icon" :size="20" /></div>
            <div><p class="font-semibold">{{ x.title }}</p><p class="text-sm text-neutral-400">{{ x.text }}</p></div>
          </li>
        </ul>

        <!-- product preview (decorative) -->
        <div class="rounded-2xl border border-line bg-ink/70 p-4 space-y-4" aria-hidden="true">
          <div class="flex items-center justify-between text-xs"><span class="text-neutral-400">This week</span><span class="font-semibold text-neutral-200">3 workouts</span></div>
          <div class="grid grid-cols-7 gap-1">
            <div v-for="(d, i) in week" :key="i" class="flex flex-col items-center gap-1.5">
              <span class="text-[11px] text-neutral-500">{{ dayLetters[i] }}</span>
              <span class="w-8 h-8 rounded-full grid place-items-center" :class="d ? 'bg-brand text-white' : 'bg-line'"><Check v-if="d" :size="15" :stroke-width="3" /></span>
            </div>
          </div>
          <div class="flex items-center gap-3 rounded-xl bg-brand/10 border border-brand/30 px-3 py-2.5">
            <Trophy :size="18" class="text-brand shrink-0" />
            <p class="text-sm"><span class="font-semibold">New PR</span> <span class="text-neutral-400">· Bench Press 62.5 kg × 8</span></p>
          </div>
        </div>
      </div>

      <p class="relative text-xs text-neutral-500">© {{ new Date().getFullYear() }} FitTrack. Your personal gym companion.</p>
    </aside>

    <!-- form -->
    <main class="flex items-center justify-center p-6 min-h-screen">
      <div class="w-full max-w-sm">
        <div class="lg:hidden flex items-center gap-3 mb-10">
          <div class="w-11 h-11 rounded-xl bg-brand flex items-center justify-center"><Dumbbell :size="24" /></div>
          <span class="text-2xl font-black tracking-tight">FIT<span class="text-brand">TRACK</span></span>
        </div>

        <h1 class="text-3xl font-black tracking-tight">{{ mode === 'login' ? 'Welcome back' : 'Create your account' }}</h1>
        <p class="text-neutral-400 text-sm mt-1.5 mb-6">{{ mode === 'login' ? 'Log in to continue your training.' : 'Start tracking your workouts today.' }}</p>

        <div class="grid grid-cols-2 p-1 mb-6 rounded-xl bg-panel border border-line text-sm font-semibold" role="tablist">
          <button type="button" role="tab" :aria-selected="mode === 'login'" class="py-2 rounded-lg transition-colors" :class="mode === 'login' ? 'bg-brand text-white' : 'text-neutral-400'" @click="setMode('login')">Log in</button>
          <button type="button" role="tab" :aria-selected="mode === 'register'" class="py-2 rounded-lg transition-colors" :class="mode === 'register' ? 'bg-brand text-white' : 'text-neutral-400'" @click="setMode('register')">Register</button>
        </div>

        <div v-if="!online" class="flex items-start gap-2 rounded-xl border border-line bg-panel px-3 py-2.5 mb-4 text-sm text-neutral-300">
          <WifiOff :size="18" class="shrink-0 mt-0.5 text-neutral-500" /><span>You’re offline. Connect to the internet to {{ mode === 'login' ? 'log in' : 'create an account' }}.</span>
        </div>

        <form class="space-y-4" @submit.prevent="go">
          <div v-if="mode === 'register'" class="space-y-1.5">
            <label for="name" class="text-sm text-neutral-400">Full name</label>
            <div class="relative">
              <User :size="18" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 pointer-events-none" />
              <input id="name" v-model="f.name" class="input !pl-11" placeholder="Juan Dela Cruz" autocomplete="name" required />
            </div>
          </div>

          <div class="space-y-1.5">
            <label for="email" class="text-sm text-neutral-400">Email</label>
            <div class="relative">
              <Mail :size="18" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 pointer-events-none" />
              <input id="email" v-model="f.email" type="email" class="input !pl-11" placeholder="you@example.com" autocomplete="email" autofocus required />
            </div>
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between">
              <label for="password" class="text-sm text-neutral-400">Password</label>
              <span v-if="caps" class="text-xs text-amber-400">Caps Lock is on</span>
            </div>
            <div class="relative">
              <Lock :size="18" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 pointer-events-none" />
              <input
                id="password" v-model="f.password" :type="showPw ? 'text' : 'password'" class="input !pl-11 !pr-12"
                :placeholder="mode === 'login' ? 'Your password' : 'At least 8 characters'" minlength="8"
                :autocomplete="mode === 'login' ? 'current-password' : 'new-password'" required
                @keyup="onKey" @keydown="onKey" @blur="caps = false"
              />
              <button type="button" class="absolute right-1.5 top-1/2 -translate-y-1/2 p-2.5 text-neutral-500 hover:text-white" :aria-label="showPw ? 'Hide password' : 'Show password'" @click="showPw = !showPw">
                <component :is="showPw ? EyeOff : Eye" :size="18" />
              </button>
            </div>
            <div v-if="mode === 'register'" class="pt-1">
              <div class="grid grid-cols-4 gap-1.5">
                <span v-for="n in 4" :key="n" class="h-1 rounded-full transition-colors" :class="n <= strength ? strengthColor[strength] : 'bg-line'" />
              </div>
              <p class="mt-1.5 text-xs text-neutral-500">{{ strength ? `${strengthLabel} password` : 'Use 8 or more characters. Mix letters, numbers and symbols for a stronger one.' }}</p>
            </div>
          </div>

          <div v-if="err" class="flex items-start gap-2 rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2.5 text-sm text-red-300" role="alert" aria-live="polite">
            <AlertCircle :size="18" class="shrink-0 mt-0.5" /><span>{{ err }}</span>
          </div>

          <button class="btn w-full !py-3.5 text-base disabled:opacity-60" :disabled="busy || !online">
            <Loader2 v-if="busy" :size="18" class="animate-spin" />
            {{ busy ? 'Please wait…' : mode === 'login' ? 'Log in' : 'Create account' }}
            <ArrowRight v-if="!busy" :size="18" />
          </button>
        </form>

        <p class="mt-6 text-center text-sm text-neutral-500">
          {{ mode === 'login' ? 'New to FitTrack?' : 'Already have an account?' }}
          <button type="button" class="font-semibold text-brand" @click="setMode(mode === 'login' ? 'register' : 'login')">{{ mode === 'login' ? 'Create an account' : 'Log in' }}</button>
        </p>
      </div>
    </main>
  </div>
</template>