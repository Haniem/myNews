<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { http } from '../api/http'
import { useLocationsStore } from '../stores/locations'
import type { LocationOption } from '../stores/locations'
import AsyncLocationSelect from '../components/AsyncLocationSelect.vue'
import { useToastsStore } from '../stores/toasts'
import FieldError from '../components/FieldError.vue'
import { errorMessage, firstError, validationErrors, type ValidationErrors } from '../api/validation'

const locations = useLocationsStore()
const loading = ref(true)
const saving = ref(false)
const toasts = useToastsStore()
const error = ref('')
const errors = ref<ValidationErrors>({})
const avatar = ref<File | null>(null)
const avatarPreview = ref<string | null>(null)
const selectedLocations = ref<LocationOption[]>([])
const form = reactive({ name: '', email: '', role: '', bio: '', phone: '', telegram: '', website: '', regionIds: [] as number[], cityIds: [] as number[] })
onMounted(async () => {
  try {
    await locations.load()
    const profile = (await http.get('/profile')).data.data
    Object.assign(form, { name: profile.name, email: profile.email, role: profile.role, bio: profile.bio ?? '', phone: profile.phone ?? '', telegram: profile.telegram ?? '', website: profile.website ?? '', regionIds: profile.regions.map((item: any) => item.id), cityIds: profile.cities.map((item: any) => item.id) })
    selectedLocations.value = [
      ...profile.regions.map((item: any) => ({ type: 'region', id: item.id, name: item.name, parent: 'Весь регион' })),
      ...profile.cities.map((item: any) => ({ type: 'city', id: item.id, name: item.name, parent: locations.regions.find((region) => region.id === item.region_id)?.name ?? '' })),
    ]
    avatarPreview.value = profile.avatar_url
  } catch { error.value = 'Не удалось загрузить профиль.' } finally { loading.value = false }
})

function selectAvatar(event: Event) {
  avatar.value = (event.target as HTMLInputElement).files?.[0] ?? null
  if (avatar.value) avatarPreview.value = URL.createObjectURL(avatar.value)
}
function toggle(list: number[], id: number) { const index = list.indexOf(id); index === -1 ? list.push(id) : list.splice(index, 1) }
function addLocation(item: LocationOption) { (item.type === 'region' ? form.regionIds : form.cityIds).push(item.id); selectedLocations.value.push(item) }
function removeLocation(item: LocationOption) { toggle(item.type === 'region' ? form.regionIds : form.cityIds, item.id); selectedLocations.value = selectedLocations.value.filter((selected) => !(selected.type === item.type && selected.id === item.id)) }
async function save() {
  saving.value = true; error.value = ''; errors.value = {}
  const data = new FormData()
  data.append('name', form.name); data.append('bio', form.bio); data.append('phone', form.phone); data.append('telegram', form.telegram); data.append('website', form.website)
  form.regionIds.forEach((id) => data.append('region_ids[]', String(id))); form.cityIds.forEach((id) => data.append('city_ids[]', String(id)))
  if (avatar.value) data.append('avatar', avatar.value)
  try {
    const profile = (await http.post('/profile', data)).data.data
    avatarPreview.value = profile.avatar_url; locations.setPreferences(form.regionIds, form.cityIds, selectedLocations.value.map((item) => item.name)); toasts.show('Профиль сохранён.')
  } catch (exception: any) { errors.value = validationErrors(exception); toasts.show(errorMessage(exception, 'Не удалось сохранить профиль.'), 'error') } finally { saving.value = false }
}
</script>

<template>
  <main class="profile-page"><p v-if="loading" class="state-message">Загружаем профиль…</p><template v-else>
    <section class="profile-heading"><div class="avatar-wrap"><img v-if="avatarPreview" :src="avatarPreview" alt="Аватар" /><span v-else>{{ form.name.slice(0, 1) }}</span><label>Изменить<input type="file" accept="image/jpeg,image/png,image/webp" @change="selectAvatar" /></label></div><div><p class="eyebrow">ЛИЧНЫЙ ПРОФИЛЬ</p><h1>{{ form.name }}</h1><p>{{ form.email }} · {{ form.role }}</p></div></section>
    <form class="profile-form" @submit.prevent="save">
      <section class="profile-section"><div><h2>О себе</h2><p>Эти данные помогают другим участникам понимать, с кем они общаются.</p></div><div class="profile-fields"><label><span>Имя</span><input v-model="form.name" :class="{ 'has-error': firstError(errors, 'name') }" required /><FieldError :message="firstError(errors, 'name')" /></label><label><span>О себе</span><textarea v-model="form.bio" rows="5" maxlength="2000" :class="{ 'has-error': firstError(errors, 'bio') }" /><FieldError :message="firstError(errors, 'bio')" /></label><div class="form-row"><label><span>Телефон</span><input v-model="form.phone" :class="{ 'has-error': firstError(errors, 'phone') }" /><FieldError :message="firstError(errors, 'phone')" /></label><label><span>Telegram</span><input v-model="form.telegram" placeholder="@username" :class="{ 'has-error': firstError(errors, 'telegram') }" /><FieldError :message="firstError(errors, 'telegram')" /></label></div><label><span>Сайт</span><input v-model="form.website" type="url" placeholder="https://" :class="{ 'has-error': firstError(errors, 'website') }" /><FieldError :message="firstError(errors, 'website')" /></label><FieldError :message="firstError(errors, 'avatar')" /></div></section>
      <section class="profile-section"><div><h2>Моя лента</h2><p>Найдите область или населённый пункт. Подписка на регион включает все входящие в него города и округа.</p></div><div class="location-selector"><label class="location-search"><span>Поиск локации</span><AsyncLocationSelect placeholder="Например: Магнитогорск или Челябинская область" :excluded-keys="selectedLocations.map((item) => `${item.type}-${item.id}`)" @select="addLocation" /></label><div class="selected-location-title">ВЫБРАНО · {{ selectedLocations.length }}</div><div class="selected-location-chips"><button v-for="item in selectedLocations" :key="`selected-${item.type}-${item.id}`" type="button" @click="removeLocation(item)"><span>{{ item.name }}</span><small>{{ item.parent }}</small><b>×</b></button><p v-if="!selectedLocations.length">Лента пока показывает всю Россию.</p></div></div></section>
      <p v-if="error" class="error">{{ error }}</p><FieldError :message="firstError(errors, 'region_ids') || firstError(errors, 'city_ids')" /><div class="profile-save"><button :disabled="saving">{{ saving ? 'Сохраняем…' : 'Сохранить профиль' }}</button></div>
    </form>
  </template></main>
</template>
