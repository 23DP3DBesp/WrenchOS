<script setup>
import { computed, ref } from 'vue'
import { matchesOrder } from '../../services/format'
import AppIcon from '../common/AppIcon.vue'
const props = defineProps({ orders: { type: Array, default: () => [] } })
const query = ref('')
const results = computed(() =>
  props.orders.filter((order) => matchesOrder(order, query.value)).slice(0, 3),
)
</script>
<template>
  <section class="card quick-search-card">
    <header class="card-heading">
      <h2>Quick search</h2>
      <span class="eyebrow">Orders</span>
    </header>
    <label class="search-field"
      ><AppIcon name="search" /><span class="sr-only">Find order by car, plate or client</span
      ><input v-model="query" placeholder="Search by car, plate or client…"
    /></label>
    <div v-if="!results.length" class="empty-block">
      <span>{{ query ? 'No matching orders.' : 'Your orders will be searchable here.' }}</span>
    </div>
    <RouterLink
      v-for="order in results"
      :key="order.id"
      :to="{ name: 'orders', query: { edit: order.id } }"
      class="compact-row"
      ><span class="vehicle-symbol"><AppIcon name="car" /></span
      ><span
        ><strong>{{ order.car }}</strong
        ><small>{{ order.plate }} · #{{ order.id }}</small></span
      ><AppIcon name="chevron"
    /></RouterLink>
  </section>
</template>
