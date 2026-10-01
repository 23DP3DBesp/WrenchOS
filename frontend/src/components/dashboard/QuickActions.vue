<script setup>
import AppIcon from '../common/AppIcon.vue'
</script>
<template>
  <div class="quick-actions" :aria-label="$t('Quick actions')">
    <RouterLink :to="{ name: 'orders', query: { new: '1' } }" class="quick-action"
      ><span class="quick-icon tone-green"><AppIcon name="orders" /></span
      ><span
        ><strong> {{ $t('New Order') }} </strong
        ><small> {{ $t('Create a repair order') }} </small></span
      ></RouterLink
    >
    <RouterLink to="/clients" class="quick-action">
      <span class="quick-icon tone-blue"><AppIcon name="clients" /></span
      ><span
        ><strong> {{ $t('Find Client') }} </strong
        ><small> {{ $t('Search name, phone or email') }} </small></span
      >
    </RouterLink>
    <RouterLink to="/cars/new" class="quick-action">
      <span class="quick-icon tone-green"><AppIcon name="car" /></span
      ><span
        ><strong> {{ $t('Add Car') }} </strong><small> {{ $t('Register a vehicle') }} </small></span
      >
    </RouterLink>
    <button type="button" class="quick-action" disabled>
      <span class="quick-icon tone-blue"><AppIcon name="document" /></span
      ><span
        ><strong> {{ $t('Create Document') }} </strong
        ><small> {{ $t('Documents · coming soon') }} </small></span
      >
    </button>
  </div>
</template>
