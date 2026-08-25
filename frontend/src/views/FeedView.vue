<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import PublicationCard from '../components/PublicationCard.vue'
import { useFeedStore } from '../stores/feed'
import { useLocationsStore } from '../stores/locations'

const feed = useFeedStore()
const locations = useLocationsStore()
const activeType = ref('')
const sort = ref('newest')
const isAuthenticated = Boolean(window.localStorage.getItem('token'))
const loadMoreTrigger = ref<HTMLElement | null>(null)
let observer: IntersectionObserver | null = null
const types = [
  { value: '', label: 'Вся лента' }, { value: 'news', label: 'Новости' }, { value: 'event', label: 'Мероприятия' },
  { value: 'announcement', label: 'Объявления' }, { value: 'official', label: 'Официальное' },
]
function refresh() { feed.fetchFeed({ type: activeType.value, sort: sort.value, region_ids: locations.selectedRegionIds, city_ids: locations.selectedCityIds }) }
function setType(value: string) { activeType.value = value; refresh() }
function setSort(value: string) { sort.value = value; refresh() }
onMounted(async () => { await locations.load(); await refresh(); observer = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) feed.loadMore() }, { rootMargin: '500px' }); if (loadMoreTrigger.value) observer.observe(loadMoreTrigger.value) })
onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <main>
    <section class="hero"><div><span class="eyebrow">ГОРОДСКАЯ ЛЕНТА · СЕЙЧАС</span><h1>Что происходит рядом?</h1></div><RouterLink class="button" to="/publications/new">Рассказать новость</RouterLink></section>
    <section class="location-summary"><div class="location-mark">⌖</div><div><span>МОЯ ГЕОГРАФИЯ</span><strong v-if="locations.selectedNames.length">{{ locations.selectedNames.join(' · ') }}</strong><strong v-else>Все регионы и города</strong></div><RouterLink v-if="isAuthenticated" to="/profile">Настроить</RouterLink><RouterLink v-else to="/login">Войти и настроить</RouterLink></section>
    <section class="feed-controls"><div class="type-tabs"><button v-for="type in types" :key="type.value" class="filter-chip" :class="{ active: activeType === type.value }" @click="setType(type.value)">{{ type.label }}</button></div><div class="sort-switch"><button :class="{ active: sort === 'newest' }" @click="setSort('newest')">Новые</button><button :class="{ active: sort === 'popular' }" @click="setSort('popular')">Популярные</button></div></section>
    <p v-if="feed.loading" class="state-message">Обновляем ленту…</p><p v-else-if="feed.error" class="error">{{ feed.error }}</p><div v-else-if="feed.publications.length"><section class="feed vk-feed"><PublicationCard v-for="item in feed.publications" :key="item.id" :publication="item" /></section><div ref="loadMoreTrigger" class="feed-loader">{{ feed.loadingMore ? 'Загружаем ещё публикации…' : feed.hasMore ? 'Прокрутите, чтобы загрузить ещё' : 'Это все публикации' }}</div></div><p v-else class="state-message">По выбранным локациям пока нет публикаций.</p>
  </main>
</template>
