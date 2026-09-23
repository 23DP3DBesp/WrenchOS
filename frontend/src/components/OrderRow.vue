<script setup>
defineProps({
  order: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['delete'])
</script>

<template>
  <div class="table-row">
    <span class="order-id">#{{ order.id }}</span>

    <strong class="vehicle">
      {{ order.car }}
    </strong>

    <span>{{ order.plate }}</span>

    <span>{{ order.customer }}</span>

    <span>
      <span class="status">
        {{ order.status }}
      </span>
    </span>

    <span>€{{ order.price }}</span>

    <div class="actions">
      <button
        class="delete-button"
        type="button"
        @click="emit('delete', order.id)"
      >
        Delete
      </button>
    </div>
  </div>
</template>

<style scoped>
.table-row {
  display: grid;
  grid-template-columns:
    90px
    minmax(180px, 1.5fr)
    minmax(100px, 1fr)
    minmax(140px, 1fr)
    minmax(110px, 1fr)
    90px
    100px;

  gap: 16px;
  align-items: center;

  min-height: 64px;
  padding: 12px 20px;

  border-top: 1px solid #eee;

  font-size: 14px;
}

.table-row:hover {
  background: #fafafa;
}

.order-id {
  color: #777;
}

.vehicle {
  overflow: hidden;

  text-overflow: ellipsis;
  white-space: nowrap;
}

.status {
  display: inline-flex;
  align-items: center;

  padding: 5px 9px;

  border: 1px solid #e5e5e5;
  border-radius: 999px;

  font-size: 12px;
  white-space: nowrap;
}

.actions {
  display: flex;
  align-items: center;
}

.delete-button {
  padding: 7px 10px;

  border: 1px solid #ddd;
  border-radius: 7px;

  color: #333;
  background: white;

  font-size: 13px;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.delete-button:hover {
  border-color: #bbb;
  background: #f5f5f5;
}
</style>