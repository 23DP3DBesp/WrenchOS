<script setup>
import StatusBadge from '../common/StatusBadge.vue'
import AppIcon from '../common/AppIcon.vue'
import { money } from '../../services/format'
defineProps({ orders: { type: Array, default: () => [] } })
</script>
<template>
  <section class="card dashboard-orders">
    <header class="card-heading">
      <h2>Active orders</h2>
      <RouterLink to="/orders" class="subtle-link">View all <AppIcon name="chevron" /></RouterLink>
    </header>
    <div v-if="!orders.length" class="empty-block">
      <span class="empty-icon"><AppIcon name="orders" /></span><strong>No active orders</strong
      ><span>New repair orders will appear here.</span
      ><RouterLink :to="{ name: 'orders', query: { new: '1' } }" class="button secondary"
        >Create an order</RouterLink
      >
    </div>
    <div v-else class="table-scroll">
      <table class="dashboard-table">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Car</th>
            <th scope="col">Client</th>
            <th scope="col">Status</th>
            <th scope="col">Total</th>
            <th scope="col"><span class="sr-only">Open</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="order in orders.slice(0, 6)" :key="order.id">
            <td>
              <RouterLink :to="{ name: 'orders', query: { edit: order.id } }"
                >#{{ order.id }}</RouterLink
              >
            </td>
            <td>
              <RouterLink class="vehicle-link" :to="{ name: 'orders', query: { edit: order.id } }"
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
                :to="{ name: 'orders', query: { edit: order.id } }"
                class="icon-button"
                :aria-label="`Edit order #${order.id}`"
                ><AppIcon name="chevron"
              /></RouterLink>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
