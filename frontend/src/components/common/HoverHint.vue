<script setup>
import { ref, useId } from 'vue'
defineProps({ text: { type: String, required: true } })
const id = useId()
const dismissed = ref(false)
</script>
<template>
  <span
    class="hover-hint"
    :class="{ 'hint-dismissed': dismissed }"
    @mouseenter="dismissed = false"
    @focusin="dismissed = false"
    @keydown.esc="dismissed = true"
  >
    <button type="button" class="hint-trigger" :aria-describedby="id" :aria-label="$t('Help')">
      ?
    </button>
    <span :id="id" role="tooltip" class="hint-content">{{ text }}</span>
  </span>
</template>
