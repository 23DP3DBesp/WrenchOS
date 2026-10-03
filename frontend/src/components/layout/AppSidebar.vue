<script setup>
import { currentUser } from '../../services/auth'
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
    <RouterLink
      to="/"
      class="brand"
      :aria-label="$t('WrenchOS dashboard')"
      @click="$emit('navigate')"
    >
      <AppIcon name="wrench" /><span
        ><strong>WrenchOS</strong><small> {{ $t('Service. Track. Drive.') }} </small></span
      >
    </RouterLink>
    <nav :aria-label="$t('Main navigation')" class="navigation">
      <RouterLink to="/" exact-active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="dashboard" /><span> {{ $t('Dashboard') }} </span></RouterLink
      >
      <RouterLink
        to="/orders"
        :class="{ selected: route.path === '/orders' || route.path.startsWith('/orders/') }"
        @click="$emit('navigate')"
        ><AppIcon name="orders" /><span> {{ $t('Orders') }} </span></RouterLink
      >
      <RouterLink
        to="/cars"
        :class="{ selected: route.path === '/cars' || route.path.startsWith('/cars/') }"
        @click="$emit('navigate')"
      >
        <AppIcon name="car" /><span> {{ $t('Cars') }} </span>
      </RouterLink>
      <RouterLink
        to="/clients"
        :class="{ selected: route.path === '/clients' || route.path.startsWith('/clients/') }"
        @click="$emit('navigate')"
        ><AppIcon name="clients" /><span> {{ $t('Clients') }} </span></RouterLink
      >
      <button
        v-for="[icon, label] in upcoming"
        :key="label"
        type="button"
        disabled
        :title="$t('{feature} is not available yet', { feature: $t(label) })"
      >
        <AppIcon :name="icon" /><span>{{ $t(label) }}</span
        ><small> {{ $t('Soon') }} </small>
      </button>
      <div class="nav-divider"></div>
      <button type="button" disabled :title="$t('Settings is not available yet')">
        <AppIcon name="settings" /><span> {{ $t('Settings') }} </span
        ><small> {{ $t('Soon') }} </small>
      </button>
      <RouterLink
        v-if="currentUser?.role === 'Admin'"
        to="/users"
        active-class="selected"
        @click="$emit('navigate')"
        ><AppIcon name="clients" /><span>{{ $t('Users') }}</span></RouterLink
      >
    </nav>
    <div class="sidebar-footer">
      <AppIcon name="wrench" /><strong>
        {{ $t('Better service.') }} <br />
        {{ $t('Happier drivers.') }} </strong
      ><span> {{ $t('Your workshop, organised.') }} </span>
    </div>
  </div>
</template>
