<script setup>
defineProps({ data: { type: Object, default: null }, busy: Boolean })
defineEmits(['change'])
</script>
<template>
  <nav v-if="data && data.last_page > 1" class="module-actions" :aria-label="$t('Pagination')">
    <button
      class="button secondary"
      :disabled="busy || data.current_page <= 1"
      @click="$emit('change', data.current_page - 1)"
    >
      {{ $t('Previous') }}
    </button>
    <span>{{ data.current_page }} / {{ data.last_page }}</span>
    <button
      class="button secondary"
      :disabled="busy || data.current_page >= data.last_page"
      @click="$emit('change', data.current_page + 1)"
    >
      {{ $t('Next') }}
    </button>
  </nav>
</template>
