import axios from 'axios'
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
  withCredentials: true,
  withXSRFToken: true,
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
