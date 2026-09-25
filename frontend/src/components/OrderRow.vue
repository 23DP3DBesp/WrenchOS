<script setup>
import StatusBadge from './common/StatusBadge.vue'
import { money } from '../services/format'
defineProps({
  disabled: Boolean,
  deleting: Boolean,
  order: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['edit', 'delete'])
</script>

<template>
  <div class="table-row">
    <span class="order-id"> #{{ order.id }} </span>

    <strong class="vehicle">
      <RouterLink
        v-if="order.vehicle_id"
        :to="{ name: 'car-detail', params: { id: order.vehicle_id } }"
        >{{ order.car }}</RouterLink
      >
      <template v-else>{{ order.car }}</template>
    </strong>

    <span class="plate">
      {{ order.plate || '—' }}
    </span>

    <span class="customer">
      {{ order.customer || 'Not recorded' }}
    </span>

    <span>
      <StatusBadge :status="order.status" />
    </span>

    <span class="price"> {{ money(order.price) }} </span>

    <div class="actions">
      <button
        class="action-button"
        type="button"
        :disabled="disabled"
        :aria-label="`Edit order #${order.id}`"
        @click="emit('edit', order)"
      >
        Edit
      </button>

      <button
        class="action-button delete-button"
        type="button"
        :disabled="disabled"
        :aria-label="`Delete order #${order.id}`"
        @click="emit('delete', order.id)"
      >
        {{ deleting ? 'Deleting…' : 'Delete' }}
      </button>
    </div>
  </div>
</template>

<style scoped>
.action-button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.action-button:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}
.table-row {
  display: grid;
  grid-template-columns:
    90px
    minmax(180px, 1.5fr)
    minmax(100px, 1fr)
    minmax(140px, 1fr)
    minmax(145px, 1fr)
    90px
    150px;

  gap: 16px;
  align-items: center;

  min-height: 64px;
  padding: 12px 20px;

  border-top: 1px solid var(--border);

  font-size: 14px;

  transition: background 0.15s ease;
}

.table-row:hover {
  background: #f8faff;
}

.order-id {
  color: var(--muted);
}

.vehicle {
  overflow: hidden;

  font-weight: 500;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.plate,
.customer {
  overflow: hidden;

  text-overflow: ellipsis;
  white-space: nowrap;
}

.price {
  font-variant-numeric: tabular-nums;
}

.actions {
  display: flex;
  align-items: center;
  gap: 7px;
}

.action-button {
  padding: 7px 10px;

  border: 1px solid #ddd;
  border-radius: 7px;

  color: #333;
  background: #fff;

  font-size: 13px;

  cursor: pointer;

  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.action-button:hover {
  border-color: #bbb;
  background: #f5f5f5;
}

.delete-button:hover {
  border-color: #ccc;
}
</style>

<style scoped>
.delete-button:hover:not(:disabled) {
  color: #b42318;
  border-color: #e5b6b0;
  background: #fff5f4;
}
</style>
