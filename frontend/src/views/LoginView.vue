<script setup>
import { ref } from 'vue'
import AppIcon from '../components/common/AppIcon.vue'
import { useRouter } from 'vue-router'
import { login, homeFor, sessionError } from '../services/auth'
import { locale, theme } from '../services/preferences'
const router = useRouter()
const email = ref(''),
  password = ref(''),
  busy = ref(false),
  error = ref('')
async function submit() {
  busy.value = true
  error.value = ''
  try {
    const user = await login(email.value.trim(), password.value)
    password.value = ''
    await router.replace(homeFor(user))
  } catch (failure) {
    error.value =
      failure.response?.status === 422
        ? 'The email or password is incorrect.'
        : failure.response?.status === 429
          ? 'Too many login attempts. Try again in a minute.'
          : 'Could not sign in. Please try again.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <main class="login-page">
    <aside class="login-intro">
      <div class="login-wordmark"><AppIcon name="wrench" /><span>WrenchOS</span></div>
      <div class="login-message">
        <p class="eyebrow">{{ $t('Workshop workspace') }}</p>
        <h1>{{ $t('Every repair. In focus.') }}</h1>
        <p>
          {{ $t('Vehicles, people and the work between them. One clear view of your workshop.') }}
        </p>
      </div>
      <div class="login-features">
        <div>
          <AppIcon name="orders" /><span>{{ $t('Orders and current statuses') }}</span>
        </div>
        <div>
          <AppIcon name="car" /><span>{{ $t('A service history for every vehicle') }}</span>
        </div>
        <div>
          <AppIcon name="clients" /><span>{{ $t('The right access for every role') }}</span>
        </div>
      </div>
      <span class="login-signature">SERVICE. TRACK. DRIVE.</span>
    </aside>
    <section class="card auth-card">
      <div class="auth-preferences">
        <select v-model="locale" :aria-label="$t('Language')">
          <option value="ru">Русский</option>
          <option value="en">English</option></select
        ><button class="button secondary" @click="theme = theme === 'light' ? 'dark' : 'light'">
          {{ $t(theme === 'light' ? 'Dark theme' : 'Light theme') }}
        </button>
      </div>
      <span class="eyebrow">{{ $t('Welcome back') }}</span>
      <h2>{{ $t('Sign in') }}</h2>
      <p>{{ $t('Your workshop, connected.') }}</p>
      <p v-if="sessionError" role="alert">{{ $t('Could not connect to the server.') }}</p>
      <form class="auth-form" @submit.prevent="submit">
        <fieldset :disabled="busy">
          <label for="login-email">{{ $t('Email') }}</label
          ><input
            id="login-email"
            v-model="email"
            type="email"
            autocomplete="username"
            required
            maxlength="255"
          />
          <label for="login-password">{{ $t('Password') }}</label
          ><input
            id="login-password"
            v-model="password"
            type="password"
            autocomplete="current-password"
            required
            maxlength="255"
          />
          <p v-if="error" role="alert">{{ $t(error) }}</p>
          <button class="button primary" type="submit">
            {{ $t(busy ? 'Signing in…' : 'Sign in') }}
          </button>
        </fieldset>
      </form>
      <p class="card-footnote">{{ $t('Ask your workshop administrator for an account.') }}</p>
    </section>
  </main>
</template>
