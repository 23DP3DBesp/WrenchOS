export function authError(failure, registering) {
  const status = failure.response?.status
  if (!status) return 'Could not connect to the server. Check your connection and try again.'
  if (status === 419) return 'Your session expired. Refresh the page and try again.'
  if (status === 409) return 'You are already signed in. Refresh the page to open your account.'
  if (status === 429) return 'Too many attempts. Try again in a minute.'
  if (status >= 500) {
    const serverMessage = failure.response.data?.message
    if (import.meta.env?.DEV && typeof serverMessage === 'string' && serverMessage !== 'Server Error') return serverMessage
    return 'The server could not complete the request. Please try again later.'
  }
  if (status === 422) {
    if (!registering) return 'The email or password is incorrect.'
    if (Object.keys(failure.response.data?.errors || {}).length) return ''
    return 'Check the fields and try again.'
  }
  return registering
    ? 'Could not register. Please try again.'
    : 'Could not sign in. Please try again.'
}
