<script setup>
import AppIcon from '../common/AppIcon.vue'
defineProps({ total: { type: Number, default: 0 }, orders: { type: Array, default: () => [] } })
</script>
<template>
  <section class="card attention-card">
    <header class="card-heading">
      <h2>{{ $t('Needs attention') }}</h2>
      <span v-if="total" class="count-badge tone-amber">{{ total }}</span>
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
    <RouterLink v-if="total > 4" to="/work" class="subtle-link">
      {{ $t('View all orders') }}
    </RouterLink>
  </section>
</template>
