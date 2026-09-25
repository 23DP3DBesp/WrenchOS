<script setup>
import { eventDate } from '../../services/format'
defineProps({ orders: { type: Array, default: () => [] } })
const dateFormat = new Intl.DateTimeFormat('en-GB', {
  day: 'numeric',
  month: 'short',
  hour: '2-digit',
  minute: '2-digit',
})
const format = (value) => dateFormat.format(eventDate(value))
</script>
<template>
  <section class="card activity-card">
    <header class="card-heading">
      <h2>Recent activity</h2>
      <span class="eyebrow">Order creation</span>
    </header>
    <div v-if="!orders.length" class="empty-block">
      <strong>No activity yet</strong><span>Created orders will appear here.</span>
    </div>
    <ol v-else class="activity-timeline">
      <li v-for="order in orders" :key="order.id">
        <time :datetime="order.created_at">{{ format(order.created_at) }}</time
        ><RouterLink :to="{ name: 'orders', query: { edit: order.id } }"
          ><strong>Order #{{ order.id }} created</strong
          ><small>{{ order.car }} · {{ order.plate }}</small></RouterLink
        >
      </li>
    </ol>
    <p class="card-footnote">
      Status and media events will appear once activity logging is connected.
    </p>
  </section>
</template>
