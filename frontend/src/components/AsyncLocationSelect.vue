<script setup lang="ts">
import { ref } from 'vue'
import { useLocationsStore } from '../stores/locations'
import type { LocationOption } from '../stores/locations'

const props = withDefaults(defineProps<{ placeholder?: string; citiesOnly?: boolean; excludedKeys?: string[] }>(), { placeholder: 'Введите регион или населённый пункт', citiesOnly: false, excludedKeys: () => [] })
const emit = defineEmits<{ select: [item: LocationOption] }>()
const locations = useLocationsStore()
const query = ref('')
const results = ref<LocationOption[]>([])
const loading = ref(false)
const error = ref('')
let timer: number | undefined
let requestNumber = 0

function onInput(event: Event) {
  query.value = (event.target as HTMLInputElement).value
  window.clearTimeout(timer)
  error.value = ''
  if (query.value.trim().length < 2) { results.value = []; loading.value = false; return }
  loading.value = true
  const currentRequest = ++requestNumber
  timer = window.setTimeout(async () => {
    try {
      const found = await locations.search(query.value)
      if (currentRequest !== requestNumber) return
      results.value = found.filter((item) => (!props.citiesOnly || item.type === 'city') && !props.excludedKeys.includes(`${item.type}-${item.id}`))
    } catch {
      if (currentRequest === requestNumber) error.value = 'Не удалось выполнить поиск.'
    } finally {
      if (currentRequest === requestNumber) loading.value = false
    }
  }, 300)
}
function choose(item: LocationOption) { emit('select', item); query.value = ''; results.value = [] }
</script>

<template>
  <div class="async-select">
    <input :value="query" :placeholder="placeholder" autocomplete="off" @input="onInput" />
    <span v-if="loading" class="async-spinner">Ищем…</span>
    <div v-if="results.length" class="location-results async-results">
      <button v-for="item in results" :key="`${item.type}-${item.id}`" type="button" @click="choose(item)"><span class="result-icon">{{ item.type === 'region' ? 'Р' : 'Г' }}</span><span><strong>{{ item.name }}</strong><small>{{ item.parent }}</small></span><b>＋</b></button>
    </div>
    <p v-else-if="!loading && query.length >= 2 && !error" class="search-empty">Ничего не найдено</p>
    <p v-if="error" class="error search-empty">{{ error }}</p>
  </div>
</template>
