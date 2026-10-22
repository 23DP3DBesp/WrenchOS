import axios from 'axios'
export const activeServiceStorageKey = 'wrenchos-active-service-id'
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
  withCredentials: true,
  withXSRFToken: true,
})
api.interceptors.request.use((config) => {
  try {
    const serviceId = window.localStorage.getItem(activeServiceStorageKey)
    if (serviceId) config.headers['X-Service-Id'] = serviceId
  } catch {
    // Storage can be unavailable in private browsing; the platform screen will ask again.
  }
  return config
})
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (
      [401, 419].includes(error.response?.status) &&
      !['/auth/login', '/auth/register', '/auth/me'].includes(error.config?.url)
    )
      window.dispatchEvent(new Event('wrench-session-expired'))
    return Promise.reject(error)
  },
)
export default api
