<script setup>
import { ref } from 'vue'
const inner = ref(null)
defineExpose({ open: () => inner.value?.open() })
import OrderLineItems from './OrderLineItems.vue'
defineProps({ orderId: { type: Number, required: true }, readOnly: { type: Boolean, default: false } })
defineEmits(['busy', 'changed'])
</script>
<template>
  <OrderLineItems
    ref="inner"
    :order-id="orderId"
    :read-only="readOnly"
    @changed="$emit('changed')"
    @busy="$emit('busy', $event)"
  />
</template>
