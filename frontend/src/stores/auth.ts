import { defineStore } from 'pinia'
import { api } from '@/services/api'
export const useAuth = defineStore('auth', {
  state: () => ({ user: JSON.parse(localStorage.getItem('ft_user') || 'null') as any, token: localStorage.getItem('ft_token') }),
  getters: { isAuthed: (s) => !!s.token },
  actions: {
    async submit(mode: 'login' | 'register', form: Record<string, string>) {
      const d = await api(`/auth/${mode}`, { method: 'POST', body: form })
      this.token = d.token; this.user = d.user
      localStorage.setItem('ft_token', d.token); localStorage.setItem('ft_user', JSON.stringify(d.user))
    },
    logout() { this.token = null; this.user = null; localStorage.removeItem('ft_token'); localStorage.removeItem('ft_user') },
  },
})
