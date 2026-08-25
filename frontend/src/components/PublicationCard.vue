<script setup lang="ts">
import { computed, ref } from 'vue'
import { http } from '../api/http'
import type { Publication } from '../types/publication'
const props = defineProps<{ publication: Publication }>()
const expanded = ref(false); const commentsOpen = ref(false); const comments = ref<any[]>([]); const loadingComments = ref(false); const loadingMore = ref(false); const nextCommentsPage = ref<number | null>(null); const expandedReplies = ref<number[]>([])
const shortBody = computed(() => props.publication.body.length > 280 && !expanded.value ? `${props.publication.body.slice(0, 280)}…` : props.publication.body)
const date = computed(() => new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(props.publication.published_at)))
function setPagination(response: any) { nextCommentsPage.value = response.data.meta?.current_page < response.data.meta?.last_page ? response.data.meta.current_page + 1 : null }
async function openComments(event: Event) { event.preventDefault(); event.stopPropagation(); commentsOpen.value = !commentsOpen.value; if (commentsOpen.value && !comments.value.length) { loadingComments.value = true; try { const response = await http.get(`/publications/${props.publication.id}/comments`); comments.value = response.data.data; setPagination(response) } finally { loadingComments.value = false } } }
async function loadMoreComments(event: Event) { event.preventDefault(); event.stopPropagation(); if (!nextCommentsPage.value || loadingMore.value) return; loadingMore.value = true; try { const response = await http.get(`/publications/${props.publication.id}/comments`, { params: { page: nextCommentsPage.value } }); comments.value.push(...response.data.data); setPagination(response) } finally { loadingMore.value = false } }
function toggleReplies(event: Event, id: number) { event.preventDefault(); event.stopPropagation(); expandedReplies.value = expandedReplies.value.includes(id) ? expandedReplies.value.filter((item) => item !== id) : [...expandedReplies.value, id] }
async function toggleLike(event: Event) { event.preventDefault(); event.stopPropagation(); if (!localStorage.getItem('token')) return; const { data } = await http.post(`/publications/${props.publication.id}/like`); Object.assign(props.publication, data.data) }
</script>
<template>
  <RouterLink :to="`/publications/${publication.id}`" class="vk-post">
    <header class="vk-post-head"><div class="vk-avatar">{{ publication.author.name.slice(0, 1).toUpperCase() }}</div><div><strong>{{ publication.organization?.name ?? publication.author.name }}</strong><small>{{ publication.city.name }} · {{ date }}</small></div></header>
    <div class="vk-post-body"><h2>{{ publication.title }}</h2><p>{{ shortBody }}</p><button v-if="publication.body.length > 280" class="vk-more" @click.prevent="expanded = !expanded">{{ expanded ? 'Свернуть' : 'Показать полностью' }}</button></div>
    <footer class="vk-post-footer"><button @click="toggleLike">{{ publication.liked_by_me ? '♥' : '♡' }} {{ publication.likes_count ?? 0 }}</button><button @click="openComments">▢ {{ publication.comments_count }} · {{ commentsOpen ? 'Скрыть' : 'Комментарии' }}</button><span>◉ {{ publication.views_count }}</span></footer>
    <section v-if="commentsOpen" class="vk-comments" @click.prevent.stop><p v-if="loadingComments">Загружаем комментарии…</p><template v-else><article v-for="comment in comments" :key="comment.id"><div class="vk-comment-avatar">{{ comment.author.name.slice(0, 1) }}</div><div><b>{{ comment.author.name }}</b><span>{{ comment.body }}</span><button v-if="comment.replies?.length" class="vk-replies-toggle" @click="toggleReplies($event, comment.id)">{{ expandedReplies.includes(comment.id) ? 'Скрыть ответы' : `↳ Показать ответы (${comment.replies.length})` }}</button><div v-if="expandedReplies.includes(comment.id)" class="vk-replies"><div v-for="reply in comment.replies" :key="reply.id"><b>↳ {{ reply.author.name }}</b><span>{{ reply.body }}</span></div></div></div></article><button v-if="nextCommentsPage" class="vk-load-comments" :disabled="loadingMore" @click="loadMoreComments">{{ loadingMore ? 'Загружаем…' : 'Показать ещё комментарии' }}</button><RouterLink :to="`/publications/${publication.id}#comment-${comments[0]?.id ?? ''}`">Открыть обсуждение</RouterLink></template></section>
  </RouterLink>
</template>
