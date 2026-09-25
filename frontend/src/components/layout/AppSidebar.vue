<script setup>
import AppIcon from '../common/AppIcon.vue'
import { useRoute } from 'vue-router'
const route = useRoute()
defineEmits(['navigate'])
const upcoming = [
  ['document', 'Documents'],
  ['calendar', 'Calendar'],
  ['reports', 'Reports'],
]
</script>
<template>
  <div class="sidebar-inner">
    <RouterLink to="/" class="brand" aria-label="WrenchOS dashboard" @click="$emit('navigate')">
      <AppIcon name="wrench" /><span
        ><strong>WrenchOS</strong><small>Service. Track. Drive.</small></span
      >
    </RouterLink>
    <nav aria-label="Main navigation" class="navigation">
      <RouterLink to="/" exact-active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="dashboard" /><span>Dashboard</span></RouterLink
      >
      <RouterLink to="/orders" active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="orders" /><span>Orders</span></RouterLink
      >
      <RouterLink
        to="/cars"
        :class="{ selected: route.path === '/cars' || route.path.startsWith('/cars/') }"
        @click="$emit('navigate')"
      >
        <AppIcon name="car" /><span>Cars</span>
      </RouterLink>
      <RouterLink
        to="/clients"
        :class="{ selected: route.path === '/clients' || route.path.startsWith('/clients/') }"
        @click="$emit('navigate')"
        ><AppIcon name="clients" /><span>Clients</span></RouterLink
      >
      <button
        v-for="[icon, label] in upcoming"
        :key="label"
        type="button"
        disabled
        :title="`${label} is not available yet`"
      >
        <AppIcon :name="icon" /><span>{{ label }}</span
        ><small>Soon</small>
      </button>
      <div class="nav-divider"></div>
      <button type="button" disabled title="Settings is not available yet">
        <AppIcon name="settings" /><span>Settings</span><small>Soon</small>
      </button>
    </nav>
    <div class="sidebar-footer">
      <AppIcon name="wrench" /><strong>Better service.<br />Happier drivers.</strong
      ><span>Your workshop, organised.</span>
    </div>
  </div>
</template>
