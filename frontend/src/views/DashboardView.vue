<script setup>
import { localeTag } from '../services/preferences'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useOrdersStore } from '../stores/orders'
import { eventDate } from '../services/format'
import AppIcon from '../components/common/AppIcon.vue'
import StatCard from '../components/dashboard/StatCard.vue'
import DashboardOrders from '../components/dashboard/DashboardOrders.vue'
import QuickActions from '../components/dashboard/QuickActions.vue'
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
const attention = computed(() =>
  active.value.filter((order) => order.status === 'Waiting for Parts'),
)
const activity = computed(() =>
  store.orders
    .filter((order) => eventDate(order.created_at))
    .slice()
    .sort((a, b) => eventDate(b.created_at) - eventDate(a.created_at))
    .slice(0, 4),
)
const carsToday = computed(
  () =>
    new Set(
      store.orders
        .filter((order) => eventDate(order.created_at)?.toDateString() === now.value.toDateString())
        .map((order) => order.plate.trim().toUpperCase()),
    ).size,
)
const stats = computed(() => [
  { label: 'Cars today', value: carsToday.value, icon: 'car', tone: 'blue', detail: 'New orders' },
  {
    label: 'In progress',
    value: active.value.filter((order) => order.status === 'In Progress').length,
    icon: 'wrench',
    tone: 'blue',
  },
  {
    label: 'Ready',
    value: active.value.filter((order) => order.status === 'Ready').length,
    icon: 'check',
    tone: 'green',
  },
])
</script>
<template>
  <section>
    <header class="dashboard-header">
      <div>
        <h1>{{ $t(greeting) }}</h1>
        <p>{{ $t("Here's what's happening at your workshop today.") }}</p>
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
          <RecentActivity :orders="activity" /><QuickSearch :orders="store.orders" />
        </div>
      </div>
      <aside class="dashboard-secondary" :aria-label="$t('Workshop overview')">
        <section class="card appointments-card">
          <header class="card-heading">
            <h2>{{ $t("Today's appointments") }}</h2>
            <span class="soon-label"> {{ $t('Coming soon') }} </span>
          </header>
          <div class="empty-block compact-empty">
            <span class="empty-icon"><AppIcon name="calendar" /></span
            ><strong> {{ $t('A clear start to every visit') }} </strong
            ><span>
              {{ $t('Vehicle arrival bookings will appear here when the calendar is connected.') }}
            </span>
          </div>
        </section>
        <NeedsAttention v-if="store.loaded && !store.error && !store.loading" :orders="attention" />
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
