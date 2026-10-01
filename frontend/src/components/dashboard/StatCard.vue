<script setup>
import AppIcon from '../common/AppIcon.vue'
defineProps({ label: String, value: [String, Number], icon: String, tone: String, detail: String })
</script>
<template>
  <article class="stat-card">
    <span class="stat-icon" :class="`tone-${tone}`"><AppIcon :name="icon" /></span>
    <div>
      <strong>{{ value }}</strong
      ><span>{{ $t(label) }}</span>
    </div>
    <small v-if="detail">{{ $t(detail) }}</small>
  </article>
</template>
