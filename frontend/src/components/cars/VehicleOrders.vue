<script setup>
import { localeTag } from '../../services/preferences'
import { onUnmounted, ref, watch } from 'vue'
import { vehiclesApi } from '../../services/vehicles'
import StatusBadge from '../common/StatusBadge.vue'
import { money } from '../../services/format'
const props = defineProps({ vehicleId: { type: Number, required: true }, history: Boolean })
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
    const result = await (props.history ? vehiclesApi.history : vehiclesApi.orders)(
      props.vehicleId,
      value,
      request.signal,
    )
    if (!request.signal.aborted) data.value = result
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load vehicle orders.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(
  () => [props.vehicleId, props.history],
  () => load(1),
  { immediate: true },
)
onUnmounted(() => controller?.abort())
const created = (value) => new Date(value).toLocaleDateString(localeTag())
</script>
<template>
  <section class="card vehicle-related">
    <header class="card-heading">
      <h2>{{ history ? $t('Service history') : $t('Orders') }}</h2>
      <RouterLink
        :to="{ name: 'orders', query: { new: '1', vehicle: vehicleId } }"
        class="button secondary"
      >
        {{ $t('New order') }}
      </RouterLink>
    </header>
    <div v-if="loading" class="empty-block" role="status">{{ $t('Loading orders…') }}</div>
    <div v-else-if="error" class="empty-block" role="alert">
      <span>{{ $t(error) }}</span
      ><button type="button" class="button secondary" @click="load()">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="data">
      <div v-if="!data.data.length" class="empty-block compact-empty">
        <strong>{{ history ? $t('No completed repairs yet') : $t('No linked orders') }}</strong>
        <span>{{
          history
            ? $t('Completed orders appear here automatically.')
            : $t('Create an order for this vehicle, or link an existing order from Orders.')
        }}</span>
      </div>
      <div v-else class="table-scroll">
        <table class="dashboard-table clients-table">
          <thead>
            <tr>
              <th scope="col">{{ $t('Order') }}</th>
              <th scope="col">{{ history ? $t('Completed on') : $t('Created') }}</th>
              <th scope="col">{{ $t('Customer at intake') }}</th>
              <th scope="col">{{ $t('Mileage') }}</th>
              <th scope="col">{{ $t('Status') }}</th>
              <th scope="col">{{ $t('Total') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in data.data" :key="order.id">
              <td>
                <RouterLink
                  :to="{ name: 'order-detail', params: { id: order.id } }"
                  class="owner-card-link"
                  >#{{ order.id }}</RouterLink
                ><small class="order-summary">{{
                  order.description || $t('No description')
                }}</small>
              </td>
              <td>
                {{
                  history
                    ? order.completed_at
                      ? created(order.completed_at)
                      : $t('Completion date not recorded')
                    : created(order.created_at)
                }}
              </td>
              <td>{{ order.customer || $t('Not recorded') }}</td>
              <td>
                {{ order.mileage == null ? '—' : $km(order.mileage) }}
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
          {{ $t('Previous') }}</button
        ><span>{{ page }} / {{ data.last_page }}</span
        ><button
          type="button"
          class="button secondary"
          :disabled="page >= data.last_page"
          @click="load(page + 1)"
        >
          {{ $t('Next') }}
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
