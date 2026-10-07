<script setup>
defineProps({ errors: { type: Object, required: true }, field: { type: String, required: true } })
</script>
<template>
  <span v-if="errors[field]" class="field-error" role="alert">{{ $error(errors[field][0]) }}</span>
</template>
