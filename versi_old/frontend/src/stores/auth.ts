import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/lib/api'
import type { User } from '@/types'

export const useAuth = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const loading = ref(false)

  async function fetchMe() {
    try { user.value = await api.get<User>('/api/auth/me') }
    catch { user.value = null }
  }
  async function login(email: string, password: string) {
    user.value = await api.post<User>('/api/auth/login', { email, password })
  }
  async function logout() {
    try { await api.post('/api/auth/logout') } catch {}
    user.value = null
  }
  return { user, loading, fetchMe, login, logout }
})