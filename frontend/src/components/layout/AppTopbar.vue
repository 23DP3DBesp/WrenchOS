<script setup>
import AppIcon from '../common/AppIcon.vue'
defineEmits(['search', 'menu'])
</script>
<template>
  <header class="topbar">
    <button
      type="button"
      class="icon-button mobile-menu"
      aria-label="Open navigation"
      @click="$emit('menu')"
    >
      <AppIcon name="menu" />
    </button>
    <button type="button" class="global-search-trigger" @click="$emit('search')">
      <AppIcon name="search" /><span
        >Search cars, clients, orders… <small>(e.g. AB-1234, Denis)</small></span
      ><kbd>Ctrl K</kbd>
    </button>
    <div class="topbar-account">
      <button
        type="button"
        class="icon-button"
        disabled
        aria-label="Notifications — not available yet"
        title="Notifications are not available yet"
      >
        <AppIcon name="bell" />
      </button>
      <div
        class="account-label"
        title="Staff accounts will be connected in the authentication phase"
      >
        <span class="avatar"><AppIcon name="user" /></span
        ><span><strong>Workshop</strong><small>Staff workspace</small></span>
      </div>
    </div>
  </header>
</template>
