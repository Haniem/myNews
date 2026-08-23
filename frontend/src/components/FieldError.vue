<script setup lang="ts">defineProps<{ message?: string }>()</script>
<template><small v-if="message" class="field-error">{{ message }}</small></template>
