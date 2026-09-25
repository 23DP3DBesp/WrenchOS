<script setup>
import { onUnmounted, ref, watch } from 'vue'
import { vehiclesApi } from '../../services/vehicles'
import StatusBadge from '../common/StatusBadge.vue'
import { money } from '../../services/format'
const props = defineProps({ vehicleId: { type: Number, required: true } })
const data = ref(null)
const loading = ref(false)
const error = ref('')
const page = ref(1)
let controller
async function load(value = page.value) {
  controller?.abort()
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  page.value = value
  try {
    const result = await vehiclesApi.orders(props.vehicleId, value, request.signal)
    if (!request.signal.aborted) data.value = result
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load vehicle orders.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(
  () => props.vehicleId,
  () => load(1),
  { immediate: true },
)
onUnmounted(() => controller?.abort())
const created = (value) => new Date(value).toLocaleDateString('en-GB')
</script>
<template>
  <section class="card vehicle-related">
    <header class="card-heading">
      <h2>Orders</h2>
      <RouterLink
        :to="{ name: 'orders', query: { new: '1', vehicle: vehicleId } }"
        class="button primary"
        >New order</RouterLink
      >
    </header>
    <div v-if="loading" class="empty-block" role="status">Loading orders…</div>
    <div v-else-if="error" class="empty-block" role="alert">
      <span>{{ error }}</span
      ><button type="button" class="button secondary" @click="load()">Retry</button>
    </div>
    <template v-else-if="data">
      <div v-if="!data.data.length" class="empty-block compact-empty">
        <strong>No linked orders</strong
        ><span>Create an order for this vehicle, or link an existing order from Orders.</span>
      </div>
      <div v-else class="table-scroll">
        <table class="dashboard-table clients-table">
          <thead>
            <tr>
              <th scope="col">Order</th>
              <th scope="col">Created</th>
              <th scope="col">Customer at intake</th>
              <th scope="col">Mileage</th>
              <th scope="col">Status</th>
              <th scope="col">Total</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in data.data" :key="order.id">
              <td>
                <RouterLink
                  :to="{ name: 'orders', query: { edit: order.id } }"
                  class="owner-card-link"
                  >#{{ order.id }}</RouterLink
                ><small class="order-summary">{{ order.description || 'No description' }}</small>
              </td>
              <td>{{ created(order.created_at) }}</td>
              <td>{{ order.customer || 'Not recorded' }}</td>
              <td>
                {{ order.mileage == null ? '—' : `${order.mileage.toLocaleString('en-GB')} km` }}
              </td>
              <td><StatusBadge :status="order.status" /></td>
              <td>{{ money(order.price) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="data.last_page > 1" class="owner-pages">
        <button
          type="button"
          class="button secondary"
          :disabled="page <= 1"
          @click="load(page - 1)"
        >
          Previous</button
        ><span>{{ page }} / {{ data.last_page }}</span
        ><button
          type="button"
          class="button secondary"
          :disabled="page >= data.last_page"
          @click="load(page + 1)"
        >
          Next
        </button>
      </div>
    </template>
  </section>
</template>
<style scoped>
.order-summary {
  display: block;
  margin-top: 6px;
  color: var(--muted);
  max-width: 220px;
  white-space: normal;
  overflow-wrap: anywhere;
}
</style>
