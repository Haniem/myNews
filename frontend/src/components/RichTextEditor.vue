<script setup lang="ts">
import { ref, watch } from 'vue'
const props = defineProps<{ initialHtml?: string }>()
const emit = defineEmits<{ change: [payload: { html: string; text: string }] }>()
const editor = ref<HTMLElement | null>(null)
watch(() => props.initialHtml, (html) => { if (editor.value && html !== undefined) editor.value.innerHTML = html }, { immediate: true })
function update() { emit('change', { html: editor.value?.innerHTML ?? '', text: editor.value?.innerText.trim() ?? '' }) }
function command(name: string, value?: string) { editor.value?.focus(); document.execCommand(name, false, value); update() }
function addLink() { const url = window.prompt('Адрес ссылки', 'https://'); if (url) command('createLink', url) }
</script>
<template>
  <div class="rich-editor"><div class="editor-toolbar"><button type="button" title="Заголовок" @click="command('formatBlock', 'h2')">H2</button><button type="button" title="Жирный" @click="command('bold')"><b>B</b></button><button type="button" title="Курсив" @click="command('italic')"><i>I</i></button><button type="button" title="Цитата" @click="command('formatBlock', 'blockquote')">❝</button><button type="button" title="Маркированный список" @click="command('insertUnorderedList')">• Список</button><button type="button" title="Нумерованный список" @click="command('insertOrderedList')">1. Список</button><button type="button" title="Ссылка" @click="addLink">🔗</button><button type="button" title="Очистить форматирование" @click="command('removeFormat')">Очистить</button></div><div ref="editor" class="editor-content" contenteditable="true" data-placeholder="Расскажите, что произошло. Добавляйте заголовки, списки, цитаты и ссылки…" @input="update"></div></div>
</template>
