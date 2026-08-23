<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { http } from '../api/http'
import { useToastsStore } from '../stores/toasts'
import { errorMessage } from '../api/validation'

interface PublicationBrief { id: number; title: string; status: string }
interface CommentBrief { id: number; publication_id: number; body: string }
interface Report {
  id: number; reason: string; status: string; source: 'profile' | 'publication' | 'comment'
  reporter: { name: string; email: string }
  reported_user: { name: string; email: string; blocked_at?: string; bio?: string; publications: PublicationBrief[]; comments: CommentBrief[]; warnings: { id: number; reason: string }[] }
  publication?: { id: number; title: string }; comment?: { id: number; publication_id: number; body: string }
}
const reports = ref<Report[]>([])
const error = ref('')
const expanded = ref<number | null>(null)
const toasts = useToastsStore()
const sourceLabels = { profile: 'Профиль пользователя', publication: 'Публикация', comment: 'Комментарий' }
async function load() {
  try { reports.value = (await http.get('/moderation/user-reports')).data.data.data } catch { error.value = 'Раздел доступен только модераторам и администраторам.' }
}
async function decide(report: Report, decision: 'block' | 'warn' | 'dismiss') {
  const defaults = { block: 'Блокировка после рассмотрения жалобы', warn: 'Официальное предупреждение за нарушение правил', dismiss: 'Нарушение не подтверждено' }
  const note = window.prompt('Комментарий модератора', defaults[decision])
  if (note === null) return
  try {
    await http.patch(`/moderation/user-reports/${report.id}`, { decision, note }); await load()
    toasts.show(decision === 'block' ? 'Пользователь заблокирован.' : decision === 'warn' ? 'Предупреждение выдано.' : 'Жалоба отклонена.')
  } catch (exception: any) { toasts.show(errorMessage(exception, 'Не удалось обработать жалобу.'), 'error') }
}
onMounted(load)
</script>

<template>
  <main class="moderation-page"><p class="eyebrow">МОДЕРАЦИЯ</p><h1>Жалобы на пользователей</h1><p v-if="error" class="error">{{ error }}</p>
    <section v-else class="report-list">
      <article v-for="report in reports" :key="report.id" class="moderation-card">
        <div class="report-main"><div class="report-badges"><span class="status">{{ report.status }}</span><span class="report-source">{{ sourceLabels[report.source] }}</span></div><h2>{{ report.reported_user.name }}</h2><p>{{ report.reported_user.email }} · жалоба от {{ report.reporter.name }}</p><blockquote>{{ report.reason }}</blockquote>
          <div class="report-context"><strong>Где произошло нарушение</strong><RouterLink v-if="report.source === 'publication' && report.publication" :to="`/publications/${report.publication.id}`">Открыть публикацию «{{ report.publication.title }}» →</RouterLink><RouterLink v-else-if="report.source === 'comment' && report.publication && report.comment" :to="`/publications/${report.publication.id}#comment-${report.comment.id}`">Открыть комментарий: «{{ report.comment.body.slice(0, 100) }}» →</RouterLink><span v-else>Жалоба отправлена из профиля</span></div>
          <button class="history-toggle secondary" type="button" @click="expanded = expanded === report.id ? null : report.id">{{ expanded === report.id ? 'Скрыть историю' : 'Посмотреть историю автора' }}</button>
          <div v-if="expanded === report.id" class="author-history"><section><h3>Последние публикации</h3><RouterLink v-for="item in report.reported_user.publications" :key="item.id" :to="`/publications/${item.id}`">{{ item.title }} →</RouterLink><small v-if="!report.reported_user.publications.length">Нет публикаций</small></section><section><h3>Последние комментарии</h3><RouterLink v-for="item in report.reported_user.comments" :key="item.id" :to="`/publications/${item.publication_id}#comment-${item.id}`">{{ item.body.slice(0, 110) }} →</RouterLink><small v-if="!report.reported_user.comments.length">Нет комментариев</small></section><section><h3>Предупреждения: {{ report.reported_user.warnings.length }}</h3><small v-for="warning in report.reported_user.warnings" :key="warning.id">{{ warning.reason }}</small></section></div>
        </div>
        <div v-if="report.status === 'pending'" class="moderation-actions"><button class="danger" @click="decide(report, 'block')">Заблокировать</button><button class="warning" @click="decide(report, 'warn')">Предупредить</button><button class="secondary" @click="decide(report, 'dismiss')">Отклонить</button></div>
      </article><p v-if="!reports.length" class="state-message">Новых жалоб нет.</p>
    </section>
  </main>
</template>
