<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { http } from '../api/http'
import { errorMessage } from '../api/validation'
import { useToastsStore } from '../stores/toasts'

interface Publication { id: number; title: string; type: string; status: string; created_at: string; scheduled_at: string | null }
const items = ref<Publication[]>([])
const loading = ref(true)
const scheduleTimes = ref<Record<number, string>>({})
const toasts = useToastsStore()
async function load() { loading.value = true; try { items.value = (await http.get('/my/publications/unpublished')).data.data } catch (e: any) { toasts.show(errorMessage(e, 'Не удалось загрузить черновики.'), 'error') } finally { loading.value = false } }
async function publish(item: Publication) { try { await http.post(`/publications/${item.id}/publish`); toasts.show('Публикация опубликована.'); await load() } catch (e: any) { toasts.show(errorMessage(e, 'Не удалось опубликовать.'), 'error') } }
async function schedule(item: Publication) { try { await http.post(`/publications/${item.id}/schedule`, { scheduled_at: scheduleTimes.value[item.id] }); toasts.show('Публикация запланирована.'); await load() } catch (e: any) { toasts.show(errorMessage(e, 'Укажите будущую дату публикации.'), 'error') } }
async function remove(item: Publication) { if (!confirm(`Удалить «${item.title}»?`)) return; try { await http.delete(`/publications/${item.id}`); await load() } catch (e: any) { toasts.show(errorMessage(e, 'Не удалось удалить публикацию.'), 'error') } }
onMounted(load)
</script>

<template>
  <main class="editor-page"><RouterLink class="back-link" to="/profile">← В профиль</RouterLink><p class="eyebrow">МОИ МАТЕРИАЛЫ</p><h1>Черновики и отложенные публикации</h1><RouterLink class="button-link" to="/publications/new">Создать публикацию</RouterLink>
    <p v-if="loading" class="state-message">Загружаем…</p><p v-else-if="!items.length" class="state-message">Здесь появятся ваши черновики и запланированные материалы.</p>
    <section v-else class="draft-list"><article v-for="item in items" :key="item.id" class="draft-card"><div><small>{{ item.status === 'pending' ? 'ЗАПЛАНИРОВАНО' : item.status === 'rejected' ? 'ТРЕБУЕТ ДОРАБОТКИ' : 'ЧЕРНОВИК' }}</small><h2>{{ item.title }}</h2><p v-if="item.scheduled_at">Будет опубликовано: {{ new Date(item.scheduled_at).toLocaleString('ru-RU') }}</p></div><div class="draft-actions"><button v-if="item.status === 'draft'" @click="publish(item)">Опубликовать сейчас</button><label v-if="item.status === 'draft'">Отложить<input v-model="scheduleTimes[item.id]" type="datetime-local" /><button @click="schedule(item)">Запланировать</button></label><RouterLink :to="`/publications/${item.id}/edit`">Редактировать</RouterLink><button class="danger" @click="remove(item)">Удалить</button></div></article></section>
  </main>
</template>
