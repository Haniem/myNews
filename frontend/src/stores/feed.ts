import { defineStore } from 'pinia'
import { ref } from 'vue'
import { http } from '../api/http'
import type { Publication } from '../types/publication'

export const useFeedStore = defineStore('feed', () => {
  const publications = ref<Publication[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchFeed(filters: Record<string, unknown> = {}) {
    loading.value = true
    error.value = null
    try {
      const response = await http.get('/feed', { params: filters })
      publications.value = response.data.data
    } catch {
      error.value = 'Не удалось загрузить городскую ленту.'
    } finally {
      loading.value = false
    }
  }

  return { publications, loading, error, fetchFeed }
})
