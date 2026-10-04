<script setup>
import StatusBadge from '../common/StatusBadge.vue'
import AppIcon from '../common/AppIcon.vue'
import { money } from '../../services/format'
defineProps({ orders: { type: Array, default: () => [] } })
</script>
<template>
  <section class="card dashboard-orders">
    <header class="card-heading">
      <h2>{{ $t('Active orders') }}</h2>
      <RouterLink to="/orders" class="subtle-link">
        {{ $t('View all') }} <AppIcon name="chevron"
      /></RouterLink>
    </header>
    <div v-if="!orders.length" class="empty-block">
      <span class="empty-icon"><AppIcon name="orders" /></span
      ><strong> {{ $t('No active orders') }} </strong
      ><span> {{ $t('New repair orders will appear here.') }} </span
      ><RouterLink :to="{ name: 'orders', query: { new: '1' } }" class="button secondary">
        {{ $t('Create an order') }}
      </RouterLink>
    </div>
    <div v-else class="table-scroll">
      <table class="dashboard-table">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">{{ $t('Car') }}</th>
            <th scope="col">{{ $t('Client') }}</th>
            <th scope="col">{{ $t('Status') }}</th>
            <th scope="col">{{ $t('Total') }}</th>
            <th scope="col">
              <span class="sr-only"> {{ $t('Open') }} </span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="order in orders.slice(0, 6)" :key="order.id">
            <td>
              <RouterLink class="order-id" :to="{ name: 'order-detail', params: { id: order.id } }"
                >#{{ order.id }}</RouterLink
              >
            </td>
            <td>
              <RouterLink
                class="vehicle-link"
                :to="{ name: 'order-detail', params: { id: order.id } }"
                ><span class="vehicle-symbol"><AppIcon name="car" /></span
                ><span
                  ><strong>{{ order.car }}</strong
                  ><small>{{ order.plate }}</small></span
                ></RouterLink
              >
            </td>
            <td>{{ order.customer }}</td>
            <td><StatusBadge :status="order.status" /></td>
            <td class="amount">{{ money(order.price) }}</td>
            <td>
              <RouterLink
                :to="{ name: 'order-detail', params: { id: order.id } }"
                class="icon-button"
                :aria-label="$t('Open order #{id}', { id: order.id })"
                ><AppIcon name="chevron"
              /></RouterLink>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
