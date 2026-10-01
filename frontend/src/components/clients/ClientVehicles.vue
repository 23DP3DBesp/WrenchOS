<script setup>
import { onUnmounted, ref, watch } from 'vue'
import { vehiclesApi } from '../../services/vehicles'
import AppIcon from '../common/AppIcon.vue'
const props = defineProps({ clientId: { type: Number, required: true } })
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
    const result = await vehiclesApi.list(
      { client_id: props.clientId, page: value },
      request.signal,
    )
    if (!request.signal.aborted) data.value = result
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load linked vehicles.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(
  () => props.clientId,
  () => load(1),
  { immediate: true },
)
onUnmounted(() => controller?.abort())
</script>
<template>
  <section class="card">
    <header class="card-heading">
      <h2>{{ $t('Vehicles') }}</h2>
      <RouterLink :to="{ name: 'car-new', query: { client: clientId } }" class="button secondary">
        {{ $t('Add car') }}
      </RouterLink>
    </header>
    <div v-if="loading" class="empty-block compact-empty" role="status">
      {{ $t('Loading vehicles…') }}
    </div>
    <div v-else-if="error" class="empty-block compact-empty" role="alert">
      <span>{{ $t(error) }}</span
      ><button type="button" class="button secondary" @click="load()">{{ $t('Retry') }}</button>
    </div>
    <template v-else-if="data">
      <ul v-if="data.data.length" class="linked-vehicles">
        <li v-for="car in data.data" :key="car.id">
          <RouterLink :to="{ name: 'car-detail', params: { id: car.id } }"
            ><span class="vehicle-symbol"><AppIcon name="car" /></span
            ><span
              ><strong>{{ car.make }} {{ car.model }}</strong
              ><small
                >{{ car.plate || $t('No plate recorded')
                }}<span v-if="car.year"> · {{ car.year }}</span></small
              ></span
            ><AppIcon name="chevron"
          /></RouterLink>
        </li>
      </ul>
      <div v-else class="empty-block compact-empty">
        <strong> {{ $t('No linked vehicles') }} </strong
        ><span>
          {{ $t('Add a car or select this client when editing an existing vehicle.') }}
        </span>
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
