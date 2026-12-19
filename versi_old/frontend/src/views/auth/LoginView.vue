<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuth } from '@/stores/auth'

const email = ref('owner@lacitoko.local')
const password = ref('owner123')
const error = ref('')
const loading = ref(false)

const auth = useAuth()
const router = useRouter()
const route = useRoute()

async function submit() {
  error.value = ''; loading.value = true
  try {
    await auth.login(email.value, password.value)
    const redir = (route.query.redirect as string) || '/admin/dashboard'
    router.push(redir)
  } catch (e:any) { error.value = e.message }
  finally { loading.value = false }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-100 p-4">
    <form class="card w-full max-w-sm p-6 space-y-4" @submit.prevent="submit">
      <h1 class="text-xl font-bold text-brand-600">LaciToko</h1>
      <p class="text-sm text-slate-500">Login admin / kasir</p>
      <div>
        <label class="label">Email</label>
        <input v-model="email" type="email" class="input" required />
      </div>
      <div>
        <label class="label">Password</label>
        <input v-model="password" type="password" class="input" required />
      </div>
      <div v-if="error" class="text-sm text-rose-600">{{ error }}</div>
      <button class="btn-primary w-full" :disabled="loading">{{ loading ? 'Loading…' : 'Masuk' }}</button>
      <p class="text-xs text-slate-400">Default: owner@lacitoko.local / owner123</p>
    </form>
  </div>
</template>