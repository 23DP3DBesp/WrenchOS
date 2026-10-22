<script setup>
import { currentUser } from '../../services/auth'
import AppIcon from '../common/AppIcon.vue'
import { useRoute } from 'vue-router'
const route = useRoute()
defineEmits(['navigate'])
</script>
<template>
  <div class="sidebar-inner">
    <RouterLink
      :to="currentUser?.role === 'Mechanic' ? '/work' : '/'"
      class="brand"
      :aria-label="$t('WrenchOS dashboard')"
      @click="$emit('navigate')"
    >
      <AppIcon name="wrench" /><span
        ><strong>WrenchOS</strong><small>{{ $t('Workshop workspace') }}</small></span
      >
    </RouterLink>
    <nav :aria-label="$t('Main navigation')" class="navigation">
      <RouterLink
        v-if="currentUser?.role === 'Admin'"
        to="/admin"
        active-class="selected"
        @click="$emit('navigate')"
        ><AppIcon name="settings" /><span> {{ $t('Admin console') }} </span></RouterLink
      >
      <RouterLink to="/work" active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="wrench" /><span>{{ $t('Workshop floor') }}</span></RouterLink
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
      <RouterLink to="/documents" active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="document" /><span>{{ $t('Documents') }}</span></RouterLink
      >
      <RouterLink to="/calendar" active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="calendar" /><span>{{ $t('Calendar') }}</span></RouterLink
      >
      <RouterLink
        v-if="currentUser?.role === 'Admin'"
        to="/reports"
        active-class="selected"
        @click="$emit('navigate')"
        ><AppIcon name="reports" /><span>{{ $t('Reports') }}</span></RouterLink
      >
      <div class="nav-divider"></div>
      <RouterLink to="/settings" active-class="selected" @click="$emit('navigate')"
        ><AppIcon name="settings" /><span>{{ $t('Settings') }}</span></RouterLink
      >
      <RouterLink
        v-if="currentUser?.role === 'Admin'"
        to="/users"
        active-class="selected"
        @click="$emit('navigate')"
        ><AppIcon name="clients" /><span>{{ $t('Users') }}</span></RouterLink
      >
    </nav>
  </div>
</template>
