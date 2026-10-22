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
const warrantyDate = (value) => new Date(`${value}T00:00:00`).toLocaleDateString(localeTag())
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
      <div v-else-if="history" class="vehicle-timeline">
        <article v-for="order in data.data" :key="order.id" class="vehicle-timeline-item">
          <div class="vehicle-timeline-marker" aria-hidden="true"></div>
          <div class="vehicle-timeline-content">
            <header class="vehicle-timeline-heading">
              <div>
                <RouterLink :to="{ name: 'order-detail', params: { id: order.id } }" class="owner-card-link">{{ $t('Order #') }}{{ order.id }}</RouterLink>
                <p>{{ order.completed_at ? created(order.completed_at) : $t('Completion date not recorded') }}<span v-if="order.mileage != null"> · {{ $km(order.mileage) }}</span></p>
              </div>
              <strong>{{ money(order.price) }}</strong>
            </header>
            <p v-if="order.description" class="timeline-description">{{ order.description }}</p>
            <div v-if="order.labours?.length" class="timeline-lines">
              <strong>{{ $t('Work performed') }}</strong>
              <ul><li v-for="item in order.labours" :key="item.id">{{ item.name }}<span v-if="item.warranty_days"> · {{ $t('Warranty through') }} {{ warrantyDate(item.warranty_expires_at) }}</span></li></ul>
            </div>
            <div v-if="order.parts?.length" class="timeline-lines">
              <strong>{{ $t('Parts installed') }}</strong>
              <ul><li v-for="item in order.parts" :key="item.id">{{ item.name }}<span v-if="item.part_number"> ({{ item.part_number }})</span><span v-if="item.warranty_days"> · {{ $t('Warranty through') }} {{ warrantyDate(item.warranty_expires_at) }}</span></li></ul>
            </div>
          </div>
        </article>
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
.vehicle-timeline {
  display: grid;
  gap: 0;
  padding: 8px 0;
}
.vehicle-timeline-item {
  position: relative;
  display: grid;
  grid-template-columns: 18px minmax(0, 1fr);
  gap: 14px;
  padding-bottom: 24px;
}
.vehicle-timeline-item:not(:last-child)::before {
  position: absolute;
  top: 14px;
  bottom: -2px;
  left: 7px;
  width: 2px;
  background: var(--border);
  content: '';
}
.vehicle-timeline-marker {
  z-index: 1;
  width: 16px;
  height: 16px;
  border: 3px solid var(--accent, #315ed5);
  border-radius: 50%;
  background: var(--surface, #fff);
}
.vehicle-timeline-content {
  min-width: 0;
  padding: 0 0 16px;
  border-bottom: 1px solid var(--border);
}
.vehicle-timeline-heading {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 12px;
}
.vehicle-timeline-heading p,
.timeline-description {
  margin: 5px 0;
  color: var(--muted);
}
.timeline-lines { margin-top: 12px; }
.timeline-lines ul { margin: 5px 0 0; padding-left: 20px; }
.timeline-lines li { padding: 2px 0; }
.timeline-lines li span { color: var(--muted); }
.order-summary {
  display: block;
  margin-top: 6px;
  color: var(--muted);
  max-width: 220px;
  white-space: normal;
  overflow-wrap: anywhere;
}
</style>
