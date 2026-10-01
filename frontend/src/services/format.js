import { localeTag } from './preferences'
const currency = () => new Intl.NumberFormat(localeTag(), { style: 'currency', currency: 'EUR' })
export function money(value) {
  return value == null || !Number.isFinite(Number(value)) ? '—' : currency().format(Number(value))
}
export function eventDate(value) {
  const date = new Date(value)
  return value && !Number.isNaN(date.getTime()) ? date : null
}
export function matchesOrder(order, query) {
  const term = query.trim().toLocaleLowerCase().replace(/^#/, '')
  return [order.id, order.car, order.plate, order.customer].some((value) =>
    String(value ?? '')
      .toLocaleLowerCase()
      .includes(term),
  )
}
