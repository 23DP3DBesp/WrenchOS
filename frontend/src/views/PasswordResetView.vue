<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { requestPasswordReset, resetPassword } from '../services/auth'
import { authError } from '../services/authError'

const route = useRoute()
const router = useRouter()
const resetting = computed(() => Boolean(route.params.token))
const email = ref(String(route.query.email || ''))
const token = computed(() => String(route.params.token || ''))
const password = ref('')
const confirmation = ref('')
const busy = ref(false)
const error = ref('')
const done = ref(false)

async function submit() {
  busy.value = true
  error.value = ''
  try {
    if (resetting.value) {
      await resetPassword({
        email: email.value.trim(),
        token: token.value,
        password: password.value,
        password_confirmation: confirmation.value,
      })
      done.value = true
    } else {
      await requestPasswordReset(email.value.trim())
      done.value = true
    }
  } catch (failure) {
    const errors = failure.response?.data?.errors
    error.value = errors ? Object.values(errors).flat().join(' ') : authError(failure, false)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main class="password-reset-page">
    <section class="card password-reset-card">
      <RouterLink class="auth-link" to="/login">← {{ $t('Sign in') }}</RouterLink>
      <h1>{{ $t(resetting ? 'Choose a new password' : 'Reset your password') }}</h1>
      <p v-if="done" role="status">
        {{ $t(resetting ? 'Password changed. You can sign in now.' : 'If an account exists for this email, a reset link has been sent.') }}
      </p>
      <form v-else class="auth-form" @submit.prevent="submit">
        <label for="reset-email">{{ $t('Email') }}</label>
        <input id="reset-email" v-model="email" type="email" autocomplete="email" required maxlength="255" :readonly="resetting" />
        <template v-if="resetting">
          <label for="reset-password">{{ $t('New password') }}</label>
          <input id="reset-password" v-model="password" type="password" autocomplete="new-password" minlength="6" maxlength="255" required />
          <small>{{ $t('At least 6 characters, including letters and numbers.') }}</small>
          <label for="reset-confirmation">{{ $t('Confirm password') }}</label>
          <input id="reset-confirmation" v-model="confirmation" type="password" autocomplete="new-password" maxlength="255" required />
        </template>
        <p v-if="error" role="alert">{{ error }}</p>
        <button class="button primary" type="submit" :disabled="busy">
          {{ $t(busy ? 'Please wait…' : resetting ? 'Change password' : 'Send reset link') }}
        </button>
      </form>
      <button v-if="done && resetting" class="button primary" type="button" @click="router.replace('/login')">{{ $t('Sign in') }}</button>
    </section>
  </main>
</template>

<style scoped>
.password-reset-page { display: grid; min-height: 100vh; place-items: center; padding: 24px; background: var(--surface-soft); color: var(--text); }
.password-reset-card { display: grid; gap: 16px; width: min(100%, 440px); padding: 28px; }
.password-reset-card h1 { margin: 0; font-size: clamp(22px, 5vw, 28px); }
.auth-form { display: grid; gap: 12px; }
.auth-form label { font-size: 13px; font-weight: 600; }
.auth-form input { min-width: 0; padding: 11px 12px; border: 1px solid var(--border); border-radius: 7px; background: var(--surface); color: var(--text); font: inherit; }
.auth-form small { color: var(--muted); }
.auth-link { color: var(--blue); }
</style>
