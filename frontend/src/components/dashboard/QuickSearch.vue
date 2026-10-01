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
      <h2>{{ $t('Quick search') }}</h2>
      <span class="eyebrow"> {{ $t('Orders') }} </span>
    </header>
    <label class="search-field"
      ><AppIcon name="search" /><span class="sr-only">
        {{ $t('Find order by car, plate or client') }} </span
      ><input v-model="query" :placeholder="$t('Search by car, plate or client…')"
    /></label>
    <div v-if="!results.length" class="empty-block">
      <span>{{
        query ? $t('No matching orders.') : $t('Your orders will be searchable here.')
      }}</span>
    </div>
    <RouterLink
      v-for="order in results"
      :key="order.id"
      :to="{ name: 'order-detail', params: { id: order.id } }"
      class="compact-row"
      ><span class="vehicle-symbol"><AppIcon name="car" /></span
      ><span
        ><strong>{{ order.car }}</strong
        ><small>{{ order.plate }} · #{{ order.id }}</small></span
      ><AppIcon name="chevron"
    /></RouterLink>
  </section>
</template>
