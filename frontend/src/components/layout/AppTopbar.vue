<script setup>
import AppIcon from '../common/AppIcon.vue'
import { locale, theme } from '../../services/preferences'
defineEmits(['search', 'menu'])
</script>
<template>
  <header class="topbar">
    <button
      type="button"
      class="icon-button mobile-menu"
      :aria-label="$t('Open navigation')"
      @click="$emit('menu')"
    >
      <AppIcon name="menu" />
    </button>
    <button type="button" class="global-search-trigger" @click="$emit('search')">
      <AppIcon name="search" /><span>
        {{ $t('Search cars, clients, orders…') }}
        <small> {{ $t('(e.g. AB-1234, Denis)') }} </small></span
      ><kbd>Ctrl K</kbd>
    </button>
    <div class="topbar-preferences">
      <label class="language-switch"
        ><span class="sr-only"> {{ $t('Language') }} </span
        ><select v-model="locale" :aria-label="$t('Language')">
          <option value="ru">RU</option>
          <option value="en">EN</option>
        </select></label
      >
      <button
        type="button"
        class="icon-button theme-toggle"
        :aria-label="$t(theme === 'light' ? 'Dark theme' : 'Light theme')"
        :title="$t(theme === 'light' ? 'Dark theme' : 'Light theme')"
        @click="theme = theme === 'light' ? 'dark' : 'light'"
      >
        <AppIcon :name="theme === 'light' ? 'moon' : 'sun'" />
      </button>
    </div>
    <div class="topbar-account">
      <button
        type="button"
        class="icon-button"
        disabled
        :aria-label="$t('Notifications — not available yet')"
        :title="$t('Notifications are not available yet')"
      >
        <AppIcon name="bell" />
      </button>
      <div
        class="account-label"
        :title="$t('Staff accounts will be connected in the authentication phase')"
      >
        <span class="avatar"><AppIcon name="user" /></span
        ><span
          ><strong> {{ $t('Workshop') }} </strong><small> {{ $t('Staff workspace') }} </small></span
        >
      </div>
    </div>
  </header>
</template>
