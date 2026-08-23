import { defineStore } from 'pinia'
import { ref } from 'vue'
import { http } from '../api/http'

export interface District { id: number; name: string }
export interface Region { id: number; name: string; cities_count: number }
export interface LocationOption { type: 'region' | 'city'; id: number; name: string; parent: string; region_id?: number; districts?: District[] }

export const useLocationsStore = defineStore('locations', () => {
  const regions = ref<Region[]>([])
  const selectedRegionIds = ref<number[]>([])
  const selectedCityIds = ref<number[]>([])
  const selectedNames = ref<string[]>([])
  const preferencesLoaded = ref(false)

  async function load() {
    if (!regions.value.length) regions.value = (await http.get('/locations')).data.data
    if (localStorage.getItem('token') && !preferencesLoaded.value) {
      const profile = (await http.get('/profile')).data.data
      setPreferences(profile.regions.map((item: any) => item.id), profile.cities.map((item: any) => item.id), [...profile.regions, ...profile.cities].map((item: any) => item.name))
    }
  }
  async function search(query: string): Promise<LocationOption[]> {
    if (query.trim().length < 2) return []
    return (await http.get('/locations/search', { params: { q: query } })).data.data
  }
  function setPreferences(regionIds: number[], cityIds: number[], names: string[] = selectedNames.value) {
    selectedRegionIds.value = [...regionIds]; selectedCityIds.value = [...cityIds]; selectedNames.value = [...names]; preferencesLoaded.value = true
  }

  return { regions, selectedRegionIds, selectedCityIds, selectedNames, load, search, setPreferences }
})
