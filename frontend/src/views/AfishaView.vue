<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { http } from '../api/http'

interface AfishaEvent { id: string; source: string; title: string; description?: string; category?: string; venue?: string; price?: string; age_restriction?: string; image_url?: string; url: string; starts_at: string; ends_at?: string }
interface CityGroup { city: { id: number; name: string }; events: AfishaEvent[] }
const groups = ref<CityGroup[]>([])
const loading = ref(true)
const error = ref('')
const period = ref<'all' | 'today' | 'weekend'>('all')
const categories = computed(() => [...new Set(groups.value.flatMap((group) => group.events.map((event) => event.category).filter(Boolean) as string[]))].sort())
const category = ref('')
const visibleGroups = computed(() => groups.value.map((group) => ({ ...group, events: group.events.filter(matchesFilters) })).filter((group) => group.events.length))

function matchesFilters(event: AfishaEvent) {
  if (category.value && event.category !== category.value) return false
  const date = new Date(event.starts_at)
  const now = new Date()
  if (period.value === 'today') return date.toDateString() === now.toDateString()
  if (period.value === 'weekend') {
    const daysUntilSaturday = (6 - now.getDay() + 7) % 7
    const saturday = new Date(now); saturday.setHours(0, 0, 0, 0); saturday.setDate(now.getDate() + daysUntilSaturday)
    const monday = new Date(saturday); monday.setDate(saturday.getDate() + 2)
    return date >= saturday && date < monday
  }
  return true
}
function dateLabel(value: string) { return new Intl.DateTimeFormat('ru-RU', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(value)) }
async function load() {
  loading.value = true; error.value = ''
  try { groups.value = (await http.get('/afisha')).data.data } catch { error.value = 'Не удалось загрузить афишу.' } finally { loading.value = false }
}
onMounted(load)
</script>

<template>
  <main class="afisha-page">
    <section class="afisha-hero"><div><p class="eyebrow">КУДА СХОДИТЬ</p><h1>Афиша твоих городов</h1><p>События из открытых источников и мероприятия городских организаций — в одном месте.</p></div><div class="afisha-mark"><span>АФИША</span><b>{{ groups.reduce((sum, group) => sum + group.events.length, 0) }}</b><small>событий</small></div></section>
    <div class="afisha-controls"><div class="period-tabs"><button :class="{ active: period === 'all' }" @click="period = 'all'">Все даты</button><button :class="{ active: period === 'today' }" @click="period = 'today'">Сегодня</button><button :class="{ active: period === 'weekend' }" @click="period = 'weekend'">Выходные</button></div><select v-model="category"><option value="">Все категории</option><option v-for="item in categories" :key="item">{{ item }}</option></select></div>
    <p v-if="loading" class="state-message">Собираем события…</p><p v-else-if="error" class="error">{{ error }}</p>
    <template v-else-if="visibleGroups.length"><section v-for="group in visibleGroups" :key="group.city.id" class="city-events"><header><div><span>ГОРОД</span><h2>{{ group.city.name }}</h2></div><b>{{ group.events.length }}</b></header><div class="event-grid"><article v-for="event in group.events" :key="event.id" class="afisha-card"><div v-if="event.image_url" class="event-image" :style="{ backgroundImage: `url(${event.image_url})` }"><span>{{ event.source === 'community' ? 'Город говорит' : 'KudaGo' }}</span></div><div v-else class="event-image event-placeholder"><span>{{ event.source === 'community' ? 'Город говорит' : 'KudaGo' }}</span><b>СОБЫТИЕ</b></div><div class="event-copy"><div class="event-date">{{ dateLabel(event.starts_at) }} <i v-if="event.age_restriction">{{ event.age_restriction }}</i></div><h3>{{ event.title }}</h3><p v-if="event.venue">⌖ {{ event.venue }}</p><p v-if="event.price" class="event-price">{{ event.price }}</p><RouterLink v-if="event.url.startsWith('/')" :to="event.url">Подробнее →</RouterLink><a v-else :href="event.url" target="_blank" rel="noopener noreferrer">Подробнее у источника ↗</a></div></article></div></section></template>
    <section v-else-if="!loading" class="afisha-empty"><h2>Для выбранных городов событий пока нет</h2><p>Попробуйте выбрать крупный город в профиле или вернитесь немного позже — афиша обновляется автоматически.</p><RouterLink to="/profile">Настроить города</RouterLink></section>
    <p class="afisha-credit">Данные внешних событий предоставлены <a href="https://kudago.com" target="_blank" rel="noopener noreferrer">KudaGo</a>. Мероприятия организаций отмечены как «Город говорит».</p>
  </main>
</template>
