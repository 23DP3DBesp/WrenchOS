<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { ordersApi } from '../../services/orders'
import AppIcon from '../common/AppIcon.vue'
const props = defineProps({ orders: { type: Array, default: () => [] } })
const query = ref(''),
  matches = ref([]),
  loading = ref(false),
  error = ref(false)
const results = computed(() => (query.value.trim() ? matches.value : props.orders.slice(0, 3)))
let timer, controller
watch(query, () => {
  clearTimeout(timer)
  controller?.abort()
  matches.value = []
  error.value = false
  loading.value = false
  if (!query.value.trim()) return
  loading.value = true
  timer = setTimeout(async () => {
    const request = new AbortController()
    controller = request
    try {
      const data = await ordersApi.list({ paginated: 1, q: query.value }, request.signal)
      if (!request.signal.aborted) matches.value = data.data.slice(0, 3)
    } catch {
      if (!request.signal.aborted) error.value = true
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  }, 250)
})
onUnmounted(() => {
  clearTimeout(timer)
  controller?.abort()
})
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
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <p v-else-if="error" role="alert">
      {{ $t('Could not complete the request. Please try again.') }}
    </p>
    <div v-else-if="!results.length" class="empty-block">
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
