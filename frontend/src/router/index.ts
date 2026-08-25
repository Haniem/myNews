import { createRouter, createWebHistory } from 'vue-router'
import FeedView from '../views/FeedView.vue'

export const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(to) {
    if (to.hash) return { el: to.hash, top: 80, behavior: 'smooth' }
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'feed', component: FeedView },
    { path: '/afisha', name: 'afisha', component: () => import('../views/AfishaView.vue') },
    { path: '/publications/new', name: 'publication-create', component: () => import('../views/PublicationEditorView.vue'), meta: { requiresAuth: true } },
    { path: '/publications/:id/edit', name: 'publication-edit', component: () => import('../views/PublicationEditorView.vue'), meta: { requiresAuth: true } },
    { path: '/my/publications', name: 'my-publications', component: () => import('../views/MyPublicationsView.vue'), meta: { requiresAuth: true } },
    { path: '/publications/:id', name: 'publication', component: () => import('../views/PublicationView.vue') },
    { path: '/login', name: 'login', component: () => import('../views/LoginView.vue') },
    { path: '/moderation', name: 'moderation', component: () => import('../views/ModerationView.vue'), meta: { requiresAuth: true } },
    { path: '/faq', name: 'faq', component: () => import('../views/FaqView.vue') },
    { path: '/profile', name: 'profile', component: () => import('../views/ProfileView.vue'), meta: { requiresAuth: true } },
  ],
})

router.beforeEach((to) => {
  if (to.meta.requiresAuth && !localStorage.getItem('token')) return { name: 'login' }
})
