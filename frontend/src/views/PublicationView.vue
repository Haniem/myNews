<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { http } from '../api/http'
import type { Publication } from '../types/publication'
import { useToastsStore } from '../stores/toasts'
import { errorMessage, validationErrors, type ValidationErrors } from '../api/validation'

interface Comment { id: number; body: string; author: { id: number; name: string }; images: { id: number; url: string; name: string }[]; likes_count?: number; liked_by_me?: boolean; replies?: Comment[]; created_at: string }
const route = useRoute()
const publication = ref<Publication | null>(null)
const comments = ref<Comment[]>([])
const loading = ref(true)
const error = ref('')
const commentBody = ref('')
const commentImages = ref<File[]>([])
const commentLoading = ref(false)
const replyTo = ref<number | null>(null)
const replyBody = ref('')
const commentErrors = ref<ValidationErrors>({})
const reportOpen = ref(false)
const reportReason = ref('')
const reportErrors = ref<ValidationErrors>({})
const reportedCommentId = ref<number | null>(null)
const commentReportReason = ref('')
const commentReportErrors = ref<ValidationErrors>({})
const toasts = useToastsStore()
const labels: Record<string, string> = { news: 'Новость', event: 'Мероприятие', announcement: 'Объявление', official: 'Официальное сообщение', alert: 'Важное предупреждение' }
const isAuthenticated = computed(() => Boolean(localStorage.getItem('token')))
const publishedAt = computed(() => publication.value ? new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(publication.value.published_at)) : '')
const eventDate = computed(() => publication.value?.event ? new Intl.DateTimeFormat('ru-RU', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(publication.value.event.starts_at)) : '')

async function load() {
  const [publicationResponse, commentsResponse] = await Promise.all([http.get(`/publications/${route.params.id}`), http.get(`/publications/${route.params.id}/comments`)])
  publication.value = publicationResponse.data.data
  comments.value = commentsResponse.data.data
}
onMounted(async () => { try { await load() } catch { error.value = 'Публикация не найдена или временно недоступна.' } finally { loading.value = false } })
function selectImages(event: Event) { commentImages.value = Array.from((event.target as HTMLInputElement).files ?? []).slice(0, 4) }
async function submitComment() {
  commentLoading.value = true; commentErrors.value = {}
  const data = new FormData(); data.append('body', commentBody.value); commentImages.value.forEach((image) => data.append('images[]', image))
  try {
    const response = await http.post(`/publications/${route.params.id}/comments`, data)
    comments.value.unshift(response.data.data); commentBody.value = ''; commentImages.value = []
    if (publication.value) publication.value.comments_count++
    toasts.show('Комментарий опубликован.')
  } catch (exception: any) { commentErrors.value = validationErrors(exception); toasts.show(errorMessage(exception, 'Не удалось отправить комментарий.'), 'error') } finally { commentLoading.value = false }
}
async function submitReply(comment: Comment) { if (!replyBody.value) return; try { const response = await http.post(`/publications/${route.params.id}/comments/${comment.id}/replies`, { body: replyBody.value }); comment.replies = [...(comment.replies ?? []), response.data.data]; replyTo.value = null; replyBody.value = ''; toasts.show('Ответ опубликован.') } catch (exception: any) { toasts.show(errorMessage(exception, 'Не удалось отправить ответ.'), 'error') } }
async function toggleLike(comment: Comment) { try { const response = await http.post(`/publications/${route.params.id}/comments/${comment.id}/like`); Object.assign(comment, response.data.data) } catch (exception: any) { toasts.show(errorMessage(exception, 'Не удалось изменить отметку.'), 'error') } }
async function submitReport() {
  if (!publication.value) return
  reportErrors.value = {}
  try { await http.post(`/users/${publication.value.author.id}/reports`, { reason: reportReason.value, publication_id: publication.value.id }); toasts.show('Жалоба отправлена модератору.'); reportOpen.value = false; reportReason.value = '' }
  catch (exception: any) { reportErrors.value = validationErrors(exception); toasts.show(errorMessage(exception, 'Не удалось отправить жалобу.'), 'error') }
}
async function submitCommentReport(comment: Comment) {
  commentReportErrors.value = {}
  try {
    await http.post(`/users/${comment.author.id}/reports`, { reason: commentReportReason.value, publication_id: publication.value?.id, comment_id: comment.id })
    toasts.show('Жалоба на комментарий отправлена.'); reportedCommentId.value = null; commentReportReason.value = ''
  } catch (exception: any) { commentReportErrors.value = validationErrors(exception); toasts.show(errorMessage(exception, 'Не удалось отправить жалобу.'), 'error') }
}
</script>

<template>
  <main class="publication-page">
    <p v-if="loading" class="state-message">Загружаем публикацию…</p><p v-else-if="error" class="error">{{ error }}</p>
    <template v-else-if="publication">
      <RouterLink class="back-link" to="/">← Вернуться в ленту</RouterLink>
      <article class="publication-article">
        <img v-if="publication.cover_url" class="publication-cover" :src="publication.cover_url" :alt="publication.title" />
        <header class="article-header">
          <div class="article-kicker"><span>{{ labels[publication.type] }}</span><span>{{ publication.city.name }}</span><span v-if="publication.district">{{ publication.district.name }}</span><span>{{ publication.category }}</span></div>
          <h1>{{ publication.title }}</h1>
          <div class="article-byline"><strong>{{ publication.organization?.name ?? publication.author.name }}</strong><span>{{ publishedAt }}</span><span :title="`Уникальных: ${publication.unique_views_count}`">◉ {{ publication.views_count }} просмотров</span></div>
          <button v-if="isAuthenticated" class="report-link" @click="reportOpen = !reportOpen">Пожаловаться на автора</button>
          <form v-if="reportOpen" class="report-form" @submit.prevent="submitReport"><textarea v-model="reportReason" minlength="10" placeholder="Опишите нарушение" required></textarea><small v-if="reportErrors.reason" class="field-error">{{ reportErrors.reason[0] }}</small><button>Отправить жалобу</button></form>
        </header>
        <aside v-if="publication.event" class="event-panel"><div><small>КОГДА</small><strong>{{ eventDate }}</strong></div><div><small>ГДЕ</small><strong>{{ publication.event.venue }}</strong></div><div v-if="publication.event.capacity"><small>МЕСТ</small><strong>{{ publication.event.capacity }}</strong></div></aside>
        <div v-if="publication.body_html" class="article-body rich-body" v-html="publication.body_html"></div><div v-else class="article-body">{{ publication.body }}</div>
        <div v-if="publication.attachments?.length" class="publication-files"><template v-for="file in publication.attachments" :key="file.id"><a v-if="file.kind === 'image'" class="publication-media" :href="file.url" target="_blank"><img :src="file.url" :alt="file.name" /></a><video v-else-if="file.kind === 'video'" class="publication-media" :src="file.url" controls preload="metadata"></video><a v-else class="publication-file" :href="file.url" target="_blank" download><span>📎</span><strong>{{ file.name }}</strong><small>{{ (file.size / 1024 / 1024).toFixed(1) }} МБ</small></a></template></div>
      </article>

      <section class="discussion">
        <div class="discussion-title"><p class="eyebrow">ОБСУЖДЕНИЕ</p><h2>{{ publication.comments_count }} комментариев</h2></div>
        <form v-if="isAuthenticated" class="comment-form" @submit.prevent="submitComment"><textarea v-model="commentBody" rows="3" maxlength="3000" placeholder="Добавить комментарий…" required></textarea><small v-if="commentErrors.body" class="field-error">{{ commentErrors.body[0] }}</small><small v-if="commentErrors.images || commentErrors['images.0']" class="field-error">{{ (commentErrors.images || commentErrors['images.0'])[0] }}</small><div class="comment-actions"><label class="file-button">＋ Добавить фото<input type="file" accept="image/jpeg,image/png,image/webp" multiple @change="selectImages" /></label><span v-if="commentImages.length">Выбрано: {{ commentImages.length }}</span><button :disabled="commentLoading">Отправить</button></div></form>
        <div v-else class="login-callout"><RouterLink to="/login">Войдите</RouterLink>, чтобы участвовать в обсуждении.</div>
        <div v-if="comments.length" class="comments"><article v-for="comment in comments" :id="`comment-${comment.id}`" :key="comment.id" class="comment comment-root"><div class="comment-head"><div class="comment-avatar">{{ comment.author.name.slice(0, 1) }}</div><div><strong>{{ comment.author.name }}</strong><small>Комментарий к публикации</small></div><button v-if="isAuthenticated" class="comment-report" type="button" @click="reportedCommentId = reportedCommentId === comment.id ? null : comment.id; commentReportReason = ''; commentReportErrors = {}">Пожаловаться</button></div><p>{{ comment.body }}</p><div v-if="isAuthenticated" class="comment-tools"><button class="comment-like" type="button" @click="toggleLike(comment)">{{ comment.liked_by_me ? '♥' : '♡' }} {{ comment.likes_count ?? 0 }}</button><button class="comment-reply" type="button" @click="replyTo = replyTo === comment.id ? null : comment.id">Ответить</button></div><form v-if="replyTo === comment.id" class="inline-report" @submit.prevent="submitReply(comment)"><textarea v-model="replyBody" maxlength="3000" placeholder="Ваш ответ" required></textarea><div><button type="button" class="secondary" @click="replyTo = null">Отмена</button><button>Ответить</button></div></form><div v-if="comment.replies?.length" class="comment-replies"><article v-for="reply in comment.replies" :id="`comment-${reply.id}`" :key="reply.id" class="comment comment-reply-card"><div class="reply-line">↳ Ответ для <b>{{ comment.author.name }}</b></div><div class="comment-head"><div class="comment-avatar">{{ reply.author.name.slice(0, 1) }}</div><div><strong>{{ reply.author.name }}</strong><small>Ответ на комментарий</small></div></div><p>{{ reply.body }}</p><div v-if="isAuthenticated" class="comment-tools"><button class="comment-like" type="button" @click="toggleLike(reply)">{{ reply.liked_by_me ? '♥' : '♡' }} {{ reply.likes_count ?? 0 }}</button><button class="comment-reply" type="button" @click="replyTo = comment.id">Ответить автору</button></div></article></div><div v-if="comment.images.length" class="comment-gallery"><a v-for="image in comment.images" :key="image.id" :href="image.url" target="_blank"><img :src="image.url" :alt="image.name" /></a></div><form v-if="reportedCommentId === comment.id" class="inline-report" @submit.prevent="submitCommentReport(comment)"><textarea v-model="commentReportReason" minlength="10" placeholder="Что нарушает этот комментарий?" required></textarea><div><button type="button" class="secondary" @click="reportedCommentId = null">Отмена</button><button>Отправить</button></div></form></article></div>
        <p v-else>Пока никто не прокомментировал эту публикацию.</p>
      </section>
    </template>
  </main>
</template>
