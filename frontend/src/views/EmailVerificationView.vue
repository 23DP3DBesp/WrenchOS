<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { currentUser, homeFor, refreshSession, resendVerificationEmail } from '../services/auth'

const route = useRoute()
const router = useRouter()
const verified = computed(() => route.name === 'email-verified')
const busy = ref(false)
const error = ref('')
const sent = ref(false)
const deliveryFailed = ref(currentUser.value?.verification_email_sent === false)

onMounted(async () => {
  if (!verified.value) return
  try {
    await refreshSession()
  } catch {
    // The signed link can be opened in a browser without the account's active session.
  }
})

async function resend() {
  busy.value = true
  error.value = ''
  try {
    await resendVerificationEmail()
    deliveryFailed.value = false
    sent.value = true
  } catch (failure) {
    error.value = failure.response?.data?.message || 'Не удалось отправить письмо. Попробуйте позже.'
  } finally {
    busy.value = false
  }
}

function continueToWorkspace() {
  router.replace(currentUser.value ? homeFor(currentUser.value) : '/login')
}
</script>

<template>
  <main class="verify-page">
    <section class="card verify-card">
      <h1>{{ $t(verified ? 'Email confirmed' : 'Confirm your email') }}</h1>
      <p v-if="verified">{{ $t('Email address confirmed. Your account is ready.') }}</p>
      <template v-else>
        <p v-if="deliveryFailed" role="alert">{{ $t('Your account was created, but the confirmation email could not be sent. Check the mail settings or try again.') }}</p>
        <p v-else>{{ $t('Open the confirmation link sent to {email} to continue.', { email: currentUser?.email }) }}</p>
        <p v-if="sent" role="status">{{ $t('Confirmation email sent. Check your inbox and spam folder.') }}</p>
        <p v-if="error" role="alert">{{ error }}</p>
        <button class="button primary" type="button" :disabled="busy" @click="resend">{{ $t(busy ? 'Please wait…' : 'Resend confirmation email') }}</button>
      </template>
      <button v-if="verified" class="button primary" type="button" @click="continueToWorkspace">{{ $t(currentUser ? 'Continue' : 'Sign in') }}</button>
    </section>
  </main>
</template>

<style scoped>
.verify-page { display: grid; min-height: 100vh; place-items: center; padding: 24px; background: var(--surface-soft); color: var(--text); }
.verify-card { display: grid; gap: 14px; width: min(100%, 480px); padding: 28px; }
.verify-card h1 { margin: 0; font-size: clamp(22px, 5vw, 28px); }
</style>
