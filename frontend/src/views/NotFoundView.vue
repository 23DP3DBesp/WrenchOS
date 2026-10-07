<script setup>
import { currentUser, homeFor } from '../services/auth'
</script>
<template>
  <main class="portal-page module-page">
    <h1>404</h1>
    <p>{{ $t('This page does not exist or was moved.') }}</p>
    <RouterLink class="button primary" :to="currentUser ? homeFor(currentUser) : '/login'">{{
      $t('Go to home')
    }}</RouterLink>
  </main>
</template>
