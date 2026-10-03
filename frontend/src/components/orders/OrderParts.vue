<script setup>
import OrderLineItems from './OrderLineItems.vue'
defineProps({ orderId: { type: Number, required: true } })
defineEmits(['busy'])
</script>
<template><OrderLineItems :order-id="orderId" @busy="$emit('busy', $event)" /></template>
