<script setup>
import OrderLineItems from './OrderLineItems.vue'
defineProps({ orderId: { type: Number, required: true } })
defineEmits(['busy', 'changed'])
</script>
<template>
  <OrderLineItems :order-id="orderId" @changed="$emit('changed')" @busy="$emit('busy', $event)" />
</template>
