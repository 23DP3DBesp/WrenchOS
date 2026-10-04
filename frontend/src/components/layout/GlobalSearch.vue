<script setup>
import { t } from '../../services/preferences'
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { searchWrenchOS } from '../../services/search'
import AppIcon from '../common/AppIcon.vue'
import StatusBadge from '../common/StatusBadge.vue'
const props = defineProps({ open: Boolean })
const emit = defineEmits(['close'])
const dialog = ref(null)
const input = ref(null)
const query = ref('')
const selected = ref(0)
const data = ref(null)
const loading = ref(false)
const error = ref('')
const router = useRouter()
let controller
let timer
const groups = computed(() => [
  {
    key: 'vehicles',
    label: 'Cars',
    icon: 'car',
    items: (data.value?.vehicles ?? []).map((car) => ({
      key: `car-${car.id}`,
      title: `${car.make} ${car.model}`,
      subtitle: [car.plate, car.vin].filter(Boolean).join(' · ') || t('No plate or VIN recorded'),
      to: { name: 'car-detail', params: { id: car.id } },
    })),
  },
  {
    key: 'clients',
    label: 'Clients',
    icon: 'clients',
    items: (data.value?.clients ?? []).map((client) => ({
      key: `client-${client.id}`,
      title: client.name,
      subtitle:
        [client.phone, client.email].filter(Boolean).join(' · ') ||
        t('No contact details recorded'),
      to: { name: 'client-detail', params: { id: client.id } },
    })),
  },
  {
    key: 'orders',
    label: 'Orders',
    icon: 'orders',
    items: (data.value?.orders ?? []).map((order) => ({
      key: `order-${order.id}`,
      title: `#${order.id} · ${order.car}`,
      subtitle:
        [order.plate, order.customer].filter(Boolean).join(' · ') ||
        t('No plate or customer recorded'),
      status: order.status,
      to: { name: 'order-detail', params: { id: order.id } },
    })),
  },
])
const results = computed(() => groups.value.flatMap((group) => group.items))
const active = computed(() => results.value[selected.value])
const hasMore = computed(() => Object.values(data.value?.has_more ?? {}).some(Boolean))
function stop() {
  clearTimeout(timer)
  controller?.abort()
}
function schedule() {
  stop()
  data.value = null
  error.value = ''
  selected.value = 0
  loading.value = props.open && !!query.value.trim()
  if (loading.value) timer = setTimeout(search, 250)
}
async function search() {
  stop()
  if (!props.open || !query.value.trim()) return
  const request = new AbortController()
  controller = request
  loading.value = true
  error.value = ''
  try {
    const result = await searchWrenchOS(query.value.trim(), request.signal)
    if (!request.signal.aborted) data.value = result
  } catch (failure) {
    if (!request.signal.aborted)
      error.value =
        failure.response?.status === 422
          ? 'Use a search of up to 255 characters.'
          : 'Search is unavailable. Check your connection and try again.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
watch(query, schedule, { flush: 'sync' })
watch(
  () => props.open,
  async (open) => {
    stop()
    data.value = null
    error.value = ''
    loading.value = false
    selected.value = 0
    if (open) {
      query.value = ''
      dialog.value.showModal()
      await nextTick()
      input.value?.focus()
    } else dialog.value?.close()
  },
)
onUnmounted(stop)
function move(direction) {
  if (loading.value || error.value || !results.value.length) return
  selected.value = Math.max(0, Math.min(results.value.length - 1, selected.value + direction))
  nextTick(() =>
    document.getElementById(`search-${active.value?.key}`)?.scrollIntoView({ block: 'nearest' }),
  )
}
function openResult() {
  if (!active.value || loading.value || error.value) return
  router.push(active.value.to)
  emit('close')
}
</script>
<template>
  <dialog
    ref="dialog"
    class="search-dialog"
    aria-labelledby="search-title"
    @cancel.prevent="emit('close')"
    @close="emit('close')"
    @click="
      (event) => {
        if (event.target === dialog) emit('close')
      }
    "
  >
    <header class="card-heading">
      <h2 id="search-title">{{ $t('Search WrenchOS') }}</h2>
      <button
        type="button"
        class="icon-button"
        :aria-label="$t('Close search')"
        @click="emit('close')"
      >
        <AppIcon name="close" />
      </button>
    </header>
    <div class="search-field">
      <AppIcon name="search" /><input
        ref="input"
        v-model="query"
        maxlength="255"
        :aria-label="$t('Search cars, clients and orders')"
        :placeholder="$t('Plate, VIN, name, phone or order number…')"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="search-results"
        :aria-expanded="!!data && !loading && !error"
        :aria-activedescendant="active && !loading && !error ? `search-${active.key}` : undefined"
        autocomplete="off"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="openResult"
      />
    </div>
    <p class="search-scope">
      {{ $t('Find a vehicle, client or order. Open an order to edit it.') }}
    </p>
    <div v-if="loading" class="empty-block" role="status">{{ $t('Searching…') }}</div>
    <div v-else-if="error" class="empty-block" role="alert">
      <span>{{ $t(error) }}</span
      ><button type="button" class="button secondary" @click="search">{{ $t('Retry') }}</button>
    </div>
    <div v-else-if="!query.trim()" class="empty-block">
      <strong> {{ $t('What are you looking for?') }} </strong
      ><span> {{ $t('Enter a plate, VIN, client contact or order number.') }} </span>
    </div>
    <div v-else-if="data && !results.length" class="empty-block" role="status">
      {{ $t('No matching results.') }} <span> {{ $t('Try a shorter name, plate or VIN.') }} </span>
    </div>
    <div
      id="search-results"
      class="search-results grouped-results"
      role="listbox"
      :aria-label="$t('Search results')"
      :aria-busy="loading"
      v-show="data && !loading && !error"
    >
      <template v-for="group in groups" :key="group.key">
        <div v-if="group.items.length" role="group" :aria-labelledby="`search-group-${group.key}`">
          <h3 :id="`search-group-${group.key}`" class="result-heading">
            {{ $t(group.label) }}
            <span>{{ group.items.length }}{{ data.has_more[group.key] ? '+' : '' }}</span>
          </h3>
          <RouterLink
            v-for="item in group.items"
            :id="`search-${item.key}`"
            :key="item.key"
            :to="item.to"
            role="option"
            :aria-selected="active?.key === item.key"
            tabindex="-1"
            class="search-result"
            @click="emit('close')"
          >
            <AppIcon :name="group.icon" /><span class="result-copy"
              ><strong>{{ item.title }}</strong
              ><small>{{ item.subtitle }}</small></span
            ><StatusBadge v-if="item.status" :status="item.status" />
          </RouterLink>
        </div>
      </template>
    </div>
    <p v-if="hasMore && !loading && !error" class="search-scope">
      {{ $t('Showing the first 5 matches per group. Add more detail to narrow your search.') }}
    </p>
    <footer class="search-footer">
      <span> {{ $t('↑ ↓ to navigate') }} </span><span> {{ $t('Enter to open') }} </span
      ><span> {{ $t('Esc to close') }} </span>
    </footer>
  </dialog>
</template>
<style scoped>
.grouped-results {
  margin: 14px 0;
}
.result-heading {
  display: flex;
  justify-content: space-between;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.7px;
  color: var(--muted);
  padding: 12px 10px 6px;
}
.search-result {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 10px;
  border-radius: 6px;
  color: inherit;
}
.search-result[aria-selected='true'] {
  background: var(--selection);
}
.search-result:hover {
  background: var(--surface-soft);
}
.result-copy {
  flex: 1;
  min-width: 0;
}
.result-copy small {
  color: var(--muted);
  overflow-wrap: anywhere;
}
@media (max-width: 550px) {
  .search-dialog {
    margin-top: 5dvh;
    padding: 16px;
    max-height: 90dvh;
  }
  .search-result {
    flex-wrap: wrap;
    gap: 8px;
  }
  .search-result > .status-badge {
    margin-left: 30px;
  }
}
</style>
