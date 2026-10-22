<script setup>
import { computed, ref, watch } from 'vue'
import AppIcon from '../components/common/AppIcon.vue'
import { useRoute, useRouter } from 'vue-router'
import { login, register, homeFor, sessionError } from '../services/auth'
import { locale, theme } from '../services/preferences'
import { authError } from '../services/authError'
const router = useRouter()
const route = useRoute()
const registering = computed(() => route.name === 'register')
const name = ref(''),
  confirmation = ref(''),
  fields = ref({})
watch(
  () => route.name,
  () => {
    password.value = ''
    confirmation.value = ''
    error.value = ''
    fields.value = {}
  },
)
const email = ref(''),
  password = ref(''),
  busy = ref(false),
  error = ref('')
async function submit() {
  busy.value = true
  error.value = ''
  fields.value = {}
  if (registering.value && password.value !== confirmation.value) {
    fields.value = { password_confirmation: ['The password field confirmation does not match.'] }
    busy.value = false
    return
  }
  try {
    const user = registering.value
      ? await register({
          name: name.value.trim(),
          email: email.value.trim(),
          password: password.value,
          password_confirmation: confirmation.value,
        })
          : await login(email.value.trim(), password.value)
    password.value = ''
    confirmation.value = ''
    await router.replace(homeFor(user))
  } catch (failure) {
    fields.value = registering.value ? failure.response?.data?.errors || {} : {}
    error.value = authError(failure, registering.value)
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
      <span class="eyebrow">{{ $t(registering ? 'Client registration' : 'Welcome back') }}</span>
      <h2>{{ $t(registering ? 'Create your account' : 'Sign in') }}</h2>
      <p>{{ $t('Your workshop, connected.') }}</p>
      <p v-if="sessionError" role="alert">{{ $t('Could not connect to the server.') }}</p>
      <form class="auth-form" @submit.prevent="submit">
        <fieldset :disabled="busy">
          <template v-if="registering"
            ><label for="register-name">{{ $t('Name') }}</label
            ><input
              id="register-name"
              v-model="name"
              autocomplete="name"
              required
              maxlength="255"
              :aria-invalid="!!fields.name"
          /></template>
          <label for="login-email">{{ $t('Email') }}</label
          ><input
            id="login-email"
            v-model="email"
            type="email"
            autocomplete="username"
            required
            maxlength="255"
            :aria-invalid="!!fields.email"
          />
          <label for="login-password">{{ $t('Password') }}</label
          ><input
            id="login-password"
            v-model="password"
            type="password"
            :autocomplete="registering ? 'new-password' : 'current-password'"
            :minlength="registering ? 6 : undefined"
            :aria-invalid="!!fields.password"
            required
            maxlength="255"
          />
          <template v-if="registering"
            ><small>{{ $t('At least 6 characters, including letters and numbers.') }}</small
            ><label for="register-confirmation">{{ $t('Confirm password') }}</label
            ><input
              id="register-confirmation"
              v-model="confirmation"
              type="password"
              autocomplete="new-password"
              :aria-invalid="!!fields.password_confirmation"
              required
              maxlength="255"
          /></template>
          <ul v-if="Object.keys(fields).length" role="alert">
            <li v-for="(messages, field) in fields" :key="field">{{ $error(messages[0]) }}</li>
          </ul>
          <p v-if="error" role="alert">{{ $t(error) }}</p>
          <button class="button primary" type="submit">
            {{
              $t(
                busy
                  ? registering
                    ? 'Creating account…'
                    : 'Signing in…'
                  : registering
                    ? 'Register'
                    : 'Sign in',
              )
            }}
          </button>
        </fieldset>
      </form>
      <p class="card-footnote">
        <RouterLink v-if="!registering" to="/forgot-password" class="auth-link">{{ $t('Forgot password?') }}</RouterLink>
      </p>
      <p class="card-footnote">
        {{ $t(registering ? 'Already have an account?' : 'New to WrenchOS?') }}
        <RouterLink v-if="!busy" :to="registering ? '/login' : '/register'" class="auth-link">{{
          $t(registering ? 'Sign in' : 'Register')
        }}</RouterLink>
      </p>
      <p v-if="registering" class="card-footnote">
        {{
          $t(
            'Registration creates a client account. Your workshop links your vehicles after checking your details.',
          )
        }}
      </p>
    </section>
  </main>
</template>
