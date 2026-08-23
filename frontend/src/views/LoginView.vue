<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { http } from '../api/http'
import FieldError from '../components/FieldError.vue'
import { firstError, validationErrors, type ValidationErrors } from '../api/validation'

const email = ref('admin@city.local')
const password = ref('Admin123!')
const error = ref('')
const errors = ref<ValidationErrors>({})
const loading = ref(false)
const router = useRouter()

async function login() {
  loading.value = true
  error.value = ''
  errors.value = {}
  try {
    const response = await http.post('/auth/login', { email: email.value, password: password.value })
    localStorage.setItem('token', response.data.data.token)
    window.dispatchEvent(new Event('auth-changed'))
    await router.push('/')
  } catch (exception: any) {
    errors.value = validationErrors(exception); error.value = exception.response?.data?.message ?? 'Не удалось войти.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="auth-page">
    <p class="eyebrow">ВХОД</p>
    <h1>Войти в «Город говорит»</h1>
    <form class="login-form" @submit.prevent="login">
      <label>Email<input v-model="email" type="email" :class="{ 'has-error': firstError(errors, 'email') }" required /><FieldError :message="firstError(errors, 'email')" /></label>
      <label>Пароль<input v-model="password" type="password" :class="{ 'has-error': firstError(errors, 'password') }" required /><FieldError :message="firstError(errors, 'password')" /></label>
      <p v-if="error && !Object.keys(errors).length" class="error">{{ error }}</p>
      <button :disabled="loading">{{ loading ? 'Входим…' : 'Войти' }}</button>
    </form>
  </main>
</template>
