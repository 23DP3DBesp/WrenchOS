<script setup>
defineProps({ status: { type: String, required: true } })
const tones = {
  Waiting: 'amber',
  'In Progress': 'blue',
  'Waiting for Parts': 'amber',
  Ready: 'green',
  Completed: 'green',
  Cancelled: 'neutral',
}
</script>
<template>
  <span class="status-badge" :class="`tone-${tones[status] || 'neutral'}`">{{ $t(status) }}</span>
</template>
