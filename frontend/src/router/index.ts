import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '@/stores/auth'
const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', component: () => import('@/views/Login.vue'), meta: { public: true } },
    { path: '/', component: () => import('@/layouts/AppLayout.vue'), children: [
      { path: '', component: () => import('@/views/Home.vue') },
      { path: 'routines', component: () => import('@/views/Routines.vue') },
      { path: 'exercises', component: () => import('@/views/Exercises.vue') },
      { path: 'history', component: () => import('@/views/History.vue') },
      { path: 'workout', component: () => import('@/views/Session.vue') },
    ] },
  ],
})
router.beforeEach((to) => { const a = useAuth(); if (!to.meta.public && !a.isAuthed) return '/login'; if (to.path === '/login' && a.isAuthed) return '/' })
export default router