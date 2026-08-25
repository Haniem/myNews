<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { http } from '../api/http'
import AsyncLocationSelect from '../components/AsyncLocationSelect.vue'
import RichTextEditor from '../components/RichTextEditor.vue'
import type { LocationOption } from '../stores/locations'
import { validationErrors, type ValidationErrors } from '../api/validation'

interface RankedCity { id: number; name: string; region: string; publications_count: number; comments_count: number; activity_count: number; districts: { id: number; name: string }[] }
const router = useRouter()
const route = useRoute()
const editingId = computed(() => typeof route.params.id === 'string' ? route.params.id : null)
const loading = ref(false); const loadingCities = ref(true); const error = ref('')
const errors = ref<ValidationErrors>({})
const allErrors = computed(() => Object.values(errors.value).flat())
const rankedCities = ref<RankedCity[]>([]); const selectedCity = ref<RankedCity | LocationOption | null>(null)
const cover = ref<File | null>(null); const coverPreview = ref(''); const attachments = ref<File[]>([])
const form = reactive({ city_id: 0, district_id: 0, type: 'news' as 'news' | 'event', title: '', category: '', body: '', body_html: '', starts_at: '', ends_at: '', venue: '', capacity: '' })

onMounted(async () => { try { rankedCities.value = (await http.get('/profile/cities/ranked')).data.data; if (editingId.value) { const publication = (await http.get(`/publications/${editingId.value}`)).data.data; Object.assign(form, { city_id: publication.city.id, district_id: publication.district?.id ?? 0, type: publication.type, title: publication.title, category: publication.category ?? '', body: publication.body, body_html: publication.body_html ?? publication.body, starts_at: publication.event?.starts_at?.slice(0, 16) ?? '', ends_at: publication.event?.ends_at?.slice(0, 16) ?? '', venue: publication.event?.venue ?? '', capacity: publication.event?.capacity ?? '' }); selectedCity.value = rankedCities.value.find((city) => city.id === publication.city.id) ?? { id: publication.city.id, name: publication.city.name, region: publication.city.region, districts: [], publications_count: 0, comments_count: 0, activity_count: 0 } } else if (rankedCities.value.length) chooseCity(rankedCities.value[0]) } finally { loadingCities.value = false } })
function chooseCity(city: RankedCity | LocationOption) { selectedCity.value = city; form.city_id = city.id; form.district_id = 0 }
function selectCover(event: Event) { cover.value = (event.target as HTMLInputElement).files?.[0] ?? null; if (cover.value) coverPreview.value = URL.createObjectURL(cover.value) }
function selectAttachments(event: Event) { attachments.value = Array.from((event.target as HTMLInputElement).files ?? []).slice(0, 10) }
function removeAttachment(index: number) { attachments.value.splice(index, 1) }
function updateContent(payload: { html: string; text: string }) { form.body_html = payload.html; form.body = payload.text }
function append(data: FormData, key: string, value: string | number | null | undefined) { if (value !== '' && value !== null && value !== undefined) data.append(key, String(value)) }
async function submit(intent: 'draft' | 'publish' = 'publish') {
  loading.value = true; error.value = ''; errors.value = {}
  const data = new FormData()
  append(data, 'city_id', form.city_id); append(data, 'district_id', form.district_id || null); append(data, 'type', form.type); append(data, 'title', form.title); append(data, 'category', form.category); append(data, 'body', form.body); append(data, 'body_html', form.body_html)
  if (form.type === 'event') { append(data, 'event[starts_at]', form.starts_at); append(data, 'event[ends_at]', form.ends_at); append(data, 'event[venue]', form.venue); append(data, 'event[capacity]', form.capacity) }
  if (cover.value) data.append('cover', cover.value); attachments.value.forEach((file) => data.append('attachments[]', file))
  try { const publication = editingId.value ? (await http.patch(`/publications/${editingId.value}`, data)).data.data : (await http.post('/publications', data)).data.data; if (intent === 'publish') { await http.post(`/publications/${publication.id}/publish`); await router.push(`/publications/${publication.id}`) } else { await router.push('/my/publications') } }
  catch (exception: any) { errors.value = validationErrors(exception); error.value = exception.response?.data?.message ?? 'Не удалось сохранить публикацию.' } finally { loading.value = false }
}
</script>

<template>
  <main class="editor-page"><RouterLink class="back-link" to="/">← Вернуться в ленту</RouterLink><p class="eyebrow">{{ editingId ? 'РЕДАКТИРОВАНИЕ' : 'НОВАЯ ПУБЛИКАЦИЯ' }}</p><h1>{{ form.type === 'event' ? 'Добавить мероприятие' : 'Расскажите, что происходит' }}</h1>
    <form class="editor-form" @submit.prevent="submit('publish')">
      <div class="publication-kind"><button type="button" :class="{ active: form.type === 'news' }" @click="form.type = 'news'">Новость</button><button type="button" :class="{ active: form.type === 'event' }" @click="form.type = 'event'">Мероприятие</button></div>
      <section class="quick-city"><span>НАСЕЛЁННЫЙ ПУНКТ</span><p v-if="loadingCities">Загружаем города профиля…</p><div v-else-if="rankedCities.length" class="profile-city-list"><button v-for="city in rankedCities" :key="city.id" type="button" :class="{ active: form.city_id === city.id }" @click="chooseCity(city)"><strong>{{ city.name }}</strong><small>{{ city.region }}</small><i>{{ city.publications_count }} публикаций · {{ city.comments_count }} комментариев</i></button></div><div v-else><p>В профиле пока не выбраны города — найдите нужный здесь.</p><AsyncLocationSelect cities-only @select="chooseCity" /></div></section>
      <label v-if="selectedCity?.districts?.length"><span>Округ</span><select v-model.number="form.district_id"><option :value="0">Весь населённый пункт</option><option v-for="district in selectedCity.districts" :key="district.id" :value="district.id">{{ district.name }}</option></select></label>
      <div v-if="form.type === 'event'" class="event-fields"><div class="form-row"><label><span>Начало</span><input v-model="form.starts_at" type="datetime-local" required /></label><label><span>Окончание</span><input v-model="form.ends_at" type="datetime-local" /></label></div><div class="form-row"><label><span>Место проведения</span><input v-model="form.venue" required placeholder="Площадка или адрес" /></label><label><span>Количество мест</span><input v-model="form.capacity" type="number" min="1" /></label></div></div>
      <label><span>Заголовок</span><input v-model="form.title" maxlength="180" placeholder="Коротко и по существу" required /></label><label><span>Категория</span><input v-model="form.category" maxlength="80" placeholder="Например: транспорт, культура, помощь" /></label>
      <label class="cover-picker"><span>Обложка</span><input type="file" accept="image/jpeg,image/png,image/webp" @change="selectCover" /><div v-if="coverPreview" class="cover-preview" :style="{ backgroundImage: `url(${coverPreview})` }"><b>Изменить обложку</b></div><div v-else class="cover-empty"><b>＋ Загрузить обложку</b><small>JPEG, PNG или WebP до 8 МБ</small></div></label>
      <label><span>Содержание</span><RichTextEditor :initial-html="form.body_html" @change="updateContent" /></label>
      <label class="attachment-picker"><span>Фото, видео и файлы</span><input type="file" accept="image/*,video/mp4,video/webm,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" multiple @change="selectAttachments" /><div class="attachment-drop">＋ Прикрепить файлы <small>До 10 файлов, каждый до 25 МБ</small></div></label><div v-if="attachments.length" class="pending-files"><button v-for="(file, index) in attachments" :key="`${file.name}-${index}`" type="button" @click="removeAttachment(index)"><span>{{ file.type.startsWith('image/') ? '🖼' : file.type.startsWith('video/') ? '▶' : '📎' }}</span><strong>{{ file.name }}</strong><small>{{ (file.size / 1024 / 1024).toFixed(1) }} МБ</small><b>×</b></button></div>
      <div v-if="allErrors.length" class="form-error-summary"><strong>Исправьте ошибки:</strong><ul><li v-for="message in allErrors" :key="message">{{ message }}</li></ul></div><p v-else-if="error" class="error">{{ error }}</p><div class="form-actions"><RouterLink to="/">Отмена</RouterLink><button type="button" :disabled="loading || !selectedCity || !form.body" @click="submit('draft')">Сохранить черновик</button><button :disabled="loading || !selectedCity || !form.body">{{ loading ? 'Публикуем…' : 'Опубликовать' }}</button></div>
    </form>
  </main>
</template>
