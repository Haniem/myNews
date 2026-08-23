<script setup lang="ts">
import { useToastsStore } from '../stores/toasts'

const toasts = useToastsStore()
</script>

<template>
  <div class="toast-stack" aria-live="polite">
    <TransitionGroup name="toast">
      <button v-for="item in toasts.items" :key="item.id" class="toast-item" :class="`toast-${item.kind}`" type="button" @click="toasts.dismiss(item.id)">
        <span>{{ item.kind === 'success' ? '✓' : item.kind === 'error' ? '!' : 'i' }}</span>
        <strong>{{ item.message }}</strong>
        <b>×</b>
      </button>
    </TransitionGroup>
  </div>
</template>
