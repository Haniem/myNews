<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { http } from './api/http'
import ToastStack from './components/ToastStack.vue'
import { useToastsStore } from './stores/toasts'

const router = useRouter()
const toasts = useToastsStore()
const isAuthenticated = ref(Boolean(localStorage.getItem('token')))
const menuOpen = ref(false)
const theme = ref(localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
function syncAuth() { isAuthenticated.value = Boolean(localStorage.getItem('token')) }
function applyTheme() { document.documentElement.dataset.theme = theme.value; localStorage.setItem('theme', theme.value) }
function toggleTheme() { theme.value = theme.value === 'light' ? 'dark' : 'light'; applyTheme() }
async function logout() {
  try { await http.post('/auth/logout') } catch { /* Token is removed locally in either case. */ }
  localStorage.removeItem('token'); syncAuth(); menuOpen.value = false; toasts.show('Вы вышли из аккаунта.', 'info'); await router.push('/')
}
function closeMenu() { menuOpen.value = false }
onMounted(() => { applyTheme(); window.addEventListener('auth-changed', syncAuth) })
onUnmounted(() => window.removeEventListener('auth-changed', syncAuth))
</script>

<template>
  <header class="topbar">
    <RouterLink class="logo" to="/">Город говорит<span>.</span></RouterLink>
    <button class="burger" :class="{ active: menuOpen }" type="button" aria-label="Открыть меню" @click="menuOpen = !menuOpen"><i></i><i></i><i></i></button>
    <nav :class="{ open: menuOpen }" @click="closeMenu"><RouterLink to="/">Лента</RouterLink><RouterLink to="/afisha">Афиша</RouterLink><RouterLink to="/faq">Правила</RouterLink><RouterLink to="/moderation">Модерация</RouterLink><RouterLink v-if="isAuthenticated" to="/profile">Профиль</RouterLink><RouterLink v-if="isAuthenticated" to="/my/publications">Мои публикации</RouterLink><RouterLink v-else to="/login">Войти</RouterLink></nav>
    <div class="header-actions"><button class="theme-toggle" type="button" :title="theme === 'light' ? 'Включить тёмную тему' : 'Включить светлую тему'" @click="toggleTheme"><span>{{ theme === 'light' ? '☾' : '☀' }}</span></button><button v-if="isAuthenticated" class="logout-button" type="button" @click="logout">Выйти</button></div>
  </header>
  <div v-if="menuOpen" class="menu-shade" @click="closeMenu"></div>
  <ToastStack />
  <RouterView />
</template>
