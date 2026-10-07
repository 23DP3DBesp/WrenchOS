<script setup>
import HoverHint from '../components/common/HoverHint.vue'
import { localeTag } from '../services/preferences'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useOrdersStore } from '../stores/orders'
import AppIcon from '../components/common/AppIcon.vue'
import StatCard from '../components/dashboard/StatCard.vue'
import DashboardOrders from '../components/dashboard/DashboardOrders.vue'
import QuickActions from '../components/dashboard/QuickActions.vue'
import TodayAppointments from '../components/dashboard/TodayAppointments.vue'
import RecentActivity from '../components/dashboard/RecentActivity.vue'
import QuickSearch from '../components/dashboard/QuickSearch.vue'
import NeedsAttention from '../components/dashboard/NeedsAttention.vue'
const store = useOrdersStore()
const now = ref(new Date())
let timer
onMounted(() => {
  store.load()
  timer = setInterval(() => {
    now.value = new Date()
  }, 60000)
})
onUnmounted(() => clearInterval(timer))
const greeting = computed(() =>
  now.value.getHours() < 12
    ? 'Good morning'
    : now.value.getHours() < 18
      ? 'Good afternoon'
      : 'Good evening',
)
const date = computed(() =>
  now.value.toLocaleDateString(localeTag(), {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }),
)
const active = computed(() =>
  store.orders.filter((order) => !['Completed', 'Cancelled'].includes(order.status)),
)
const attention = computed(() => store.attention)
const stats = computed(() => [
  { label: 'Cars today', value: store.carsToday, icon: 'car', tone: 'blue', detail: 'New orders' },
  {
    label: 'In progress',
    value: store.counts['In Progress'] || 0,
    icon: 'wrench',
    tone: 'blue',
  },
  {
    label: 'Ready',
    value: store.counts.Ready || 0,
    icon: 'check',
    tone: 'green',
  },
])
</script>
<template>
  <section>
    <header class="dashboard-header">
      <div>
        <div class="heading-with-hint">
          <h1>{{ $t(greeting) }}</h1>
          <HoverHint :text="$t('Here\'s what\'s happening at your workshop today.')" />
        </div>
      </div>
      <time :datetime="now.toISOString()">{{ date }}</time>
    </header>
    <div v-if="store.error" class="connection-error" role="alert">
      <AppIcon name="warning" /><span
        >{{ $t(store.error)
        }}<small v-if="store.loaded">
          {{ $t('Previously loaded information is hidden until connection is restored.') }}
        </small></span
      ><button class="button secondary" type="button" :disabled="store.loading" @click="store.load">
        {{ $t('Retry') }}
      </button>
    </div>
    <div class="dashboard-grid" :aria-busy="store.loading">
      <div class="dashboard-primary">
        <div class="stats-grid">
          <StatCard
            v-for="stat in stats"
            :key="stat.label"
            v-bind="stat"
            :value="store.error || store.loading || !store.loaded ? '—' : stat.value"
          />
        </div>
        <div v-if="store.loading" class="card loading-card" role="status">
          <span class="skeleton wide"></span><span v-for="n in 4" :key="n" class="skeleton"></span
          ><span class="sr-only"> {{ $t('Loading workshop orders…') }} </span>
        </div>
        <div v-else-if="store.error" class="card empty-block unavailable-card">
          <AppIcon name="orders" />
          <h2>{{ $t('Workshop data is unavailable') }}</h2>
          <span> {{ $t('Reconnect to see current orders and workshop activity.') }} </span>
        </div>
        <template v-else-if="store.loaded"><DashboardOrders :orders="active" /></template>
        <QuickActions />
        <div v-if="store.loaded && !store.error && !store.loading" class="dashboard-bottom">
          <RecentActivity /><QuickSearch :orders="store.orders" />
        </div>
      </div>
      <aside class="dashboard-secondary" :aria-label="$t('Workshop overview')">
        <TodayAppointments />
        <NeedsAttention
          v-if="store.loaded && !store.error && !store.loading"
          :orders="attention"
          :total="Number(store.counts['Waiting for Parts'] || 0)"
        />
        <section class="workshop-note">
          <span class="eyebrow"> {{ $t('WRENCHOS · YOUR WORKSHOP') }} </span><AppIcon name="car" />
          <h2>
            {{ $t('Keep every') }} <br />
            {{ $t('mile in history.') }}
          </h2>
          <p>{{ $t('Every repair starts with a clear record.') }}</p>
          <RouterLink :to="{ name: 'orders', query: { new: '1' } }">
            {{ $t('Create an order') }} <AppIcon name="arrow"
          /></RouterLink>
        </section>
      </aside>
    </div>
  </section>
</template>
