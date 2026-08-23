<script setup lang="ts">
import type { Publication } from '../types/publication'
defineProps<{ publication: Publication }>()

const labels: Record<string, string> = {
  news: 'Новость', event: 'Мероприятие', announcement: 'Объявление', official: 'Официальное', alert: 'Важно',
}
</script>

<template>
  <article class="card">
    <img v-if="publication.cover_url" class="card-cover" :src="publication.cover_url" :alt="publication.title" />
    <div class="meta">
      <span>{{ publication.city.name }}</span>
      <span>{{ labels[publication.type] }}</span>
      <span v-if="publication.organization">{{ publication.organization.name }}</span>
    </div>
    <RouterLink :to="`/publications/${publication.id}`"><h2>{{ publication.title }}</h2></RouterLink>
    <p class="card-copy">{{ publication.body }}</p>
    <footer>
      <span>{{ publication.author.name }}</span>
      <span>{{ publication.comments_count }} комментариев</span>
      <span class="views" :title="`Уникальных просмотров: ${publication.unique_views_count}`">◉ {{ publication.views_count }}</span>
    </footer>
  </article>
</template>
