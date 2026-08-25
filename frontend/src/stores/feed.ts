import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { http } from '../api/http'
import type { Publication } from '../types/publication'

export const useFeedStore = defineStore('feed', () => {
  const publications = ref<Publication[]>([])
  const loading = ref(false); const loadingMore = ref(false); const error = ref<string | null>(null)
  const nextPage = ref<number | null>(null); const filters = ref<Record<string, unknown>>({})
  const hasMore = computed(() => nextPage.value !== null)
  async function fetchFeed(nextFilters: Record<string, unknown> = {}) {
    filters.value = nextFilters; publications.value = []; nextPage.value = null; loading.value = true; error.value = null
    try { const response = await http.get('/feed', { params: nextFilters }); publications.value = response.data.data; nextPage.value = response.data.meta?.current_page < response.data.meta?.last_page ? response.data.meta.current_page + 1 : null }
    catch { error.value = 'Не удалось загрузить городскую ленту.' } finally { loading.value = false }
  }
  async function loadMore() {
    if (!hasMore.value || loadingMore.value) return; loadingMore.value = true
    try { const response = await http.get('/feed', { params: { ...filters.value, page: nextPage.value } }); publications.value.push(...response.data.data); nextPage.value = response.data.meta?.current_page < response.data.meta?.last_page ? response.data.meta.current_page + 1 : null } finally { loadingMore.value = false }
  }
  return { publications, loading, loadingMore, error, hasMore, fetchFeed, loadMore }
})
