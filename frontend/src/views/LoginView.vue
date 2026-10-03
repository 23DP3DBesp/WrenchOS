<script setup>
import { ref } from 'vue'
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
    <section class="card auth-card">
      <div class="auth-preferences">
        <select v-model="locale" :aria-label="$t('Language')">
          <option value="ru">Русский</option>
          <option value="en">English</option></select
        ><button class="button secondary" @click="theme = theme === 'light' ? 'dark' : 'light'">
          {{ $t(theme === 'light' ? 'Dark theme' : 'Light theme') }}
        </button>
      </div>
      <strong class="auth-brand">WrenchOS</strong>
      <h1>{{ $t('Sign in') }}</h1>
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
