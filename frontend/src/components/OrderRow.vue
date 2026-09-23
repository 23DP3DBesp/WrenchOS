<script setup>
defineProps({
  order: {
    type: Object,
    required: true,
  },
})
</script>

<template>
  <div class="table-row">
    <span>#{{ order.id }}</span>
    <strong>{{ order.car }}</strong>
    <span>{{ order.plate }}</span>
    <span>{{ order.customer }}</span>
    <span>{{ order.status }}</span>
    <span>{{ order.price }}</span>
  </div>
</template>

<style scoped>
.table-row {
  display: grid;
  grid-template-columns: 100px 1.5fr 1fr 1fr 1fr 1fr;
  gap: 16px;

  align-items: center;
  padding: 16px 20px;

  border-top: 1px solid #e5e5e5;
}
</style>