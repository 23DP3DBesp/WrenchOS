import { localeTag, t, validationMessage } from './preferences'
export const money = (value) =>
  new Intl.NumberFormat(localeTag(), { style: 'currency', currency: 'EUR' }).format(
    Number(value || 0),
  )
export function displayDate(value, timezone = 'Europe/Riga') {
  return value
    ? new Date(value).toLocaleString(localeTag(), {
        timeZone: timezone,
        dateStyle: 'medium',
        timeStyle: 'short',
      })
    : '—'
}
export function dateInZone(value = new Date(), timezone = 'Europe/Riga') {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: timezone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(value)
  const part = (name) => parts.find((item) => item.type === name).value
  return `${part('year')}-${part('month')}-${part('day')}`
}
export function localInput(value) {
  const date = new Date(value)
  return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16)
}
export const timestamp = (value) => new Date(value).toISOString().replace('.000Z', '+00:00')
export function requestError(error) {
  if (error.response?.status === 409)
    return t('This record changed. Reload the list before editing again.')
  const errors = error.response?.data?.errors
  if (errors) return Object.values(errors).flat().map(validationMessage).join(' ')
  return t('Could not complete the request. Please try again.')
}
