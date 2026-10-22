import { ref } from 'vue'
import axios from 'axios'
import api, { activeServiceStorageKey } from './api'
import { clearUserDrafts } from './draftStorage.js'
export const currentUser = ref(null)
export const sessionError = ref(false)
let checked = false
let pending
export const homeFor = (user) =>
  user?.email_verification_required
    ? '/verify-email'
    : user?.system_role === 'platform_creator'
    ? '/platform'
    : user?.role === 'User'
      ? '/portal'
      : user?.role === 'Mechanic'
        ? '/work'
        : '/'
export function selectActiveServiceId(serviceId) {
  window.localStorage.setItem(activeServiceStorageKey, String(serviceId))
}
window.addEventListener('wrench-session-expired', () => {
  currentUser.value = null
  checked = false
})
export async function ensureSession() {
  if (checked) return currentUser.value
  if (pending) return pending
  pending = api
    .get('/auth/me')
    .then(({ data }) => {
      currentUser.value = data
      checked = true
      sessionError.value = false
      return data
    })
    .catch((error) => {
      currentUser.value = null
      checked = error.response?.status === 401
      sessionError.value = !checked
      return null
    })
    .finally(() => {
      pending = null
    })
  return pending
}
async function csrf() {
  await axios.get(`${api.defaults.baseURL.replace(/\/api\/?$/, '')}/sanctum/csrf-cookie`, {
    withCredentials: true,
  })
}
export async function login(email, password) {
  const { data } = await authenticate('/auth/login', { email, password })
  currentUser.value = data
  checked = true
  sessionError.value = false
  return data
}
export async function resendVerificationEmail() {
  return api.post('/auth/email/verification-notification')
}
export async function refreshSession() {
  const { data } = await api.get('/auth/me')
  currentUser.value = data
  checked = true
  sessionError.value = false
  return data
}
export async function logout() {
  await api.post('/auth/logout')
  window.dispatchEvent(new Event('wrench-logout'))
  const owner = currentUser.value?.id
  currentUser.value = null
  try {
    window.localStorage.removeItem(activeServiceStorageKey)
    clearUserDrafts(window.localStorage, owner)
  } catch {
    /* Storage may be disabled. */
  }
  checked = true
}

export async function register(payload) {
  const { data } = await authenticate('/auth/register', payload)
  currentUser.value = data
  checked = true
  sessionError.value = false
  return data
}

export async function requestPasswordReset(email) {
  return api.post('/auth/password/forgot', { email })
}

export async function resetPassword(payload) {
  return api.post('/auth/password/reset', payload)
}

async function authenticate(url, payload) {
  await csrf()
  try {
    return await api.post(url, payload)
  } catch (error) {
    if (error.response?.status !== 419) throw error
    await csrf()
    return api.post(url, payload)
  }
}
