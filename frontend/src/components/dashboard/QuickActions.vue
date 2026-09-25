<script setup>
import AppIcon from '../common/AppIcon.vue'
</script>
<template>
  <div class="quick-actions" aria-label="Quick actions">
    <RouterLink :to="{ name: 'orders', query: { new: '1' } }" class="quick-action"
      ><span class="quick-icon tone-green"><AppIcon name="orders" /></span
      ><span><strong>New Order</strong><small>Create a repair order</small></span></RouterLink
    >
    <RouterLink to="/clients" class="quick-action">
      <span class="quick-icon tone-blue"><AppIcon name="clients" /></span
      ><span><strong>Find Client</strong><small>Search name, phone or email</small></span>
    </RouterLink>
    <RouterLink to="/cars/new" class="quick-action">
      <span class="quick-icon tone-green"><AppIcon name="car" /></span
      ><span><strong>Add Car</strong><small>Register a vehicle</small></span>
    </RouterLink>
    <button type="button" class="quick-action" disabled>
      <span class="quick-icon tone-blue"><AppIcon name="document" /></span
      ><span><strong>Create Document</strong><small>Documents · coming soon</small></span>
    </button>
  </div>
</template>
