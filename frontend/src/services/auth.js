import { ref } from 'vue'
import axios from 'axios'
import api from './api'
export const currentUser = ref(null)
export const sessionError = ref(false)
let checked = false
let pending
export const homeFor = (user) => (user?.role === 'User' ? '/portal' : '/')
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
  await csrf()
  const { data } = await api.post('/auth/login', { email, password })
  currentUser.value = data
  checked = true
  sessionError.value = false
  return data
}
export async function logout() {
  await api.post('/auth/logout')
  currentUser.value = null
  checked = true
}

export async function register(payload) {
  await csrf()
  const { data } = await api.post('/auth/register', payload)
  currentUser.value = data
  checked = true
  sessionError.value = false
  return data
}
