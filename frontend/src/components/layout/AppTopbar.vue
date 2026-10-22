<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { currentUser, logout } from '../../services/auth'
const router = useRouter()
const signingOut = ref(false)
const signOutError = ref(false)
async function signOut() {
  signingOut.value = true
  signOutError.value = false
  try {
    await logout()
    router.replace('/login')
  } catch {
    signOutError.value = true
  } finally {
    signingOut.value = false
  }
}
defineProps({ portal: Boolean })
import AppIcon from '../common/AppIcon.vue'
import { locale, theme } from '../../services/preferences'
defineEmits(['search', 'menu'])
</script>
<template>
  <header class="topbar">
    <button
      type="button"
      v-if="!portal"
      class="icon-button mobile-menu"
      :aria-label="$t('Open navigation')"
      @click="$emit('menu')"
    >
      <AppIcon name="menu" />
    </button>
    <button v-if="!portal" type="button" class="global-search-trigger" @click="$emit('search')">
      <AppIcon name="search" /><span>
        {{ $t('Search cars, clients, orders…') }}
        <small> {{ $t('(e.g. AB-1234, Denis)') }} </small></span
      ><kbd>Ctrl K</kbd>
    </button>
    <strong v-if="portal">WrenchOS</strong>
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
      <div class="account-label">
        <span class="avatar"><AppIcon name="user" /></span
        ><span
          ><strong>{{ currentUser?.name }}</strong
          ><small>{{ $t(currentUser?.role) }}</small></span
        >
      </div>
    </div>
    <button v-if="currentUser?.system_role === 'platform_creator'" class="button secondary" type="button" @click="router.push('/platform')">
      {{ $t('Платформа') }}
    </button>
    <button
      class="button secondary signout-button"
      type="button"
      :disabled="signingOut"
      @click="signOut"
    >
      {{ $t(signingOut ? 'Signing out…' : 'Sign out') }}
    </button>
    <p v-if="signOutError" class="signout-error" role="alert">
      {{ $t('Could not sign out. Try again.') }}
    </p>
  </header>
</template>
