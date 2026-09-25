<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useOrdersStore } from '../../stores/orders'
import { matchesOrder } from '../../services/format'
import AppIcon from '../common/AppIcon.vue'
import StatusBadge from '../common/StatusBadge.vue'
const props = defineProps({ open: Boolean })
const emit = defineEmits(['close'])
const dialog = ref(null)
const input = ref(null)
const query = ref('')
const selected = ref(0)
const store = useOrdersStore()
const router = useRouter()
const results = computed(() =>
  store.orders.filter((order) => matchesOrder(order, query.value)).slice(0, 8),
)
watch(query, () => {
  selected.value = 0
})
watch(
  () => props.open,
  async (open) => {
    if (open) {
      query.value = ''
      selected.value = 0
      dialog.value.showModal()
      await nextTick()
      input.value.focus()
      store.load()
    } else {
      dialog.value?.close()
    }
  },
)
function move(direction) {
  selected.value = Math.max(0, Math.min(results.value.length - 1, selected.value + direction))
  nextTick(() =>
    document.getElementById(`search-order-${selected.value}`)?.scrollIntoView({ block: 'nearest' }),
  )
}
function openOrder(order) {
  if (!order || store.loading || store.error) return
  emit('close')
  router.push({ name: 'orders', query: { edit: order.id } })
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
      <h2 id="search-title">Search WrenchOS</h2>
      <button type="button" class="icon-button" aria-label="Close search" @click="emit('close')">
        <AppIcon name="close" />
      </button>
    </header>
    <div class="search-field">
      <AppIcon name="search" /><input
        ref="input"
        v-model="query"
        aria-label="Search orders by number, car, plate or client"
        placeholder="Order number, car, plate or client…"
        role="combobox"
        aria-controls="search-results"
        :aria-expanded="true"
        :aria-activedescendant="
          results[selected] && !store.loading && !store.error
            ? `search-order-${selected}`
            : undefined
        "
        autocomplete="off"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="openOrder(results[selected])"
      />
    </div>
    <p class="search-scope">
      Search orders by car, plate or client name. You can also search the
      <RouterLink to="/cars" @click="emit('close')">car directory</RouterLink> or
      <RouterLink to="/clients" @click="emit('close')">client directory</RouterLink>.
    </p>
    <div v-if="store.loading" class="empty-block" role="status">Searching orders…</div>
    <div v-else-if="store.error" class="empty-block" role="alert">
      {{ store.error
      }}<button type="button" class="button secondary" @click="store.load">Retry</button>
    </div>
    <div v-else-if="!results.length" class="empty-block">
      No matching orders.<span>Try a plate, client name or order number.</span>
    </div>
    <ul
      id="search-results"
      role="listbox"
      aria-label="Orders"
      class="search-results"
      v-show="!store.loading && !store.error"
    >
      <li
        v-for="(order, index) in results"
        :id="`search-order-${index}`"
        :key="order.id"
        role="option"
        :aria-selected="index === selected"
        @click="openOrder(order)"
      >
        <AppIcon name="car" /><span
          ><strong>#{{ order.id }} · {{ order.car }}</strong
          ><small>{{ order.plate }} · {{ order.customer }}</small></span
        ><StatusBadge :status="order.status" />
      </li>
    </ul>
    <footer class="search-footer">
      <span>↑ ↓ to navigate</span><span>Enter to edit order</span><span>Esc to close</span>
    </footer>
  </dialog>
</template>
