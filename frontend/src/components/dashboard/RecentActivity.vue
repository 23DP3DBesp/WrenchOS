<script setup>
import { localeTag } from '../../services/preferences'
import { eventDate } from '../../services/format'
defineProps({ orders: { type: Array, default: () => [] } })
const dateFormat = () =>
  new Intl.DateTimeFormat(localeTag(), {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  })
const format = (value) => dateFormat().format(eventDate(value))
</script>
<template>
  <section class="card activity-card">
    <header class="card-heading">
      <h2>{{ $t('Recent activity') }}</h2>
      <span class="eyebrow"> {{ $t('Order creation') }} </span>
    </header>
    <div v-if="!orders.length" class="empty-block">
      <strong> {{ $t('No activity yet') }} </strong
      ><span> {{ $t('Created orders will appear here.') }} </span>
    </div>
    <ol v-else class="activity-timeline">
      <li v-for="order in orders" :key="order.id">
        <time :datetime="order.created_at">{{ format(order.created_at) }}</time
        ><RouterLink :to="{ name: 'order-detail', params: { id: order.id } }"
          ><strong> {{ $t('Order #') }} {{ order.id }} {{ $t('created') }} </strong
          ><small>{{ order.car }} · {{ order.plate }}</small></RouterLink
        >
      </li>
    </ol>
    <p class="card-footnote">
      {{ $t('Status and media events will appear once activity logging is connected.') }}
    </p>
  </section>
</template>
