<script setup>
import AppIcon from '../common/AppIcon.vue'
defineProps({ orders: { type: Array, default: () => [] } })
</script>
<template>
  <section class="card attention-card">
    <header class="card-heading">
      <h2>{{ $t('Needs attention') }}</h2>
      <span v-if="orders.length" class="count-badge tone-amber">{{ orders.length }}</span>
    </header>
    <div v-if="!orders.length" class="empty-block compact-empty">
      <span class="empty-icon tone-green"><AppIcon name="check" /></span
      ><strong> {{ $t('No orders waiting for parts') }} </strong
      ><span> {{ $t('Parts-related attention will appear here.') }} </span>
    </div>
    <RouterLink
      v-for="order in orders.slice(0, 4)"
      :key="order.id"
      :to="{ name: 'order-detail', params: { id: order.id } }"
      class="compact-row"
      ><span class="quick-icon tone-amber"><AppIcon name="warning" /></span
      ><span
        ><strong>{{ order.car }}</strong
        ><small>{{ order.plate }} {{ $t('· Waiting for Parts') }} </small></span
      ><AppIcon name="chevron"
    /></RouterLink>
    <RouterLink v-if="orders.length > 4" to="/orders" class="subtle-link">
      {{ $t('View all orders') }}
    </RouterLink>
  </section>
</template>
