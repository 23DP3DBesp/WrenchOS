import { ref, watch } from 'vue'
import ru from './ru.json'

function saved(key, fallback, allowed) {
  try {
    const value = localStorage.getItem(key)
    return allowed.includes(value) ? value : fallback
  } catch {
    return fallback
  }
}
export const locale = ref(saved('wrenchos-language', 'ru', ['ru', 'en']))
export const theme = ref(saved('wrenchos-theme', 'light', ['light', 'dark']))
export const localeTag = () => (locale.value === 'ru' ? 'ru-RU' : 'en-GB')
export function t(key, values = {}) {
  if (key == null) return ''
  const normalized = String(key).trim().replace(/\s+/g, ' ')
  const message = locale.value === 'ru' ? (ru[normalized] ?? key) : key
  return String(message).replace(/\{(\w+)\}/g, (match, name) => values[name] ?? match)
}
export function km(value) {
  return value == null ? '—' : `${Number(value).toLocaleString(localeTag())} ${t('km')}`
}
export function countLabel(value, entity) {
  if (entity === 'car') return locale.value === 'ru' ? 'авто' : value === 1 ? 'car' : 'cars'
  if (locale.value === 'en') return value === 1 ? 'client' : 'clients'
  const category = new Intl.PluralRules('ru').select(value)
  return { one: 'клиент', few: 'клиента', many: 'клиентов', other: 'клиента' }[category]
}
export function validationMessage(message) {
  if (locale.value === 'en') return message
  const fields = {
    name: 'Имя',
    password: 'Пароль',
    role: 'Роль',
    phone: 'Телефон',
    email: 'Эл. почта',
    make: 'Марка',
    model: 'Модель',
    year: 'Год',
    plate: 'Госномер',
    vin: 'VIN',
    mileage: 'Пробег',
    fuel: 'Топливо',
    'client id': 'Клиент',
    'vehicle id': 'Автомобиль',
    car: 'Автомобиль',
    customer: 'Клиент',
    price: 'Стоимость',
    'purchase price': 'Закупочная цена',
    'customer price': 'Цена клиенту',
    'part number': 'Артикул',
    note: 'Примечание',
    description: 'Описание',
    'customer request': 'Обращение клиента',
    status: 'Статус',
  }
  const match = String(message).match(/^The (.+?) field (.+)\.$/)
  if (match) {
    const label = fields[match[1]] || t(match[1])
    const rule = match[2]
    if (rule === 'has already been taken') return `${label}: это значение уже используется.`
    if (rule === 'must contain at least one letter') return 'Пароль должен содержать буквы.'
    if (rule === 'must contain at least one number') return 'Пароль должен содержать цифры.'
    const minimum = rule.match(/^must be at least (\d+) characters$/)
    if (minimum) return `${label}: не менее ${minimum[1]} символов.`
    if (rule === 'is required') return `${label}: заполните поле.`
    if (rule === 'must be a valid email address')
      return 'Введите корректный адрес электронной почты.'
    if (rule === 'must be an integer') return `${label}: введите целое число.`
    if (rule === 'must be a number') return `${label}: введите число.`
    if (rule === 'must be a string') return `${label}: введите текст.`
    if (rule === 'format is invalid') return `${label}: неверный формат.`
    const max = rule.match(/^must not be greater than (\d+) characters$/)
    if (max) return `${label}: не более ${max[1]} символов.`
    if (rule === 'must have between 0 and 2 decimal places')
      return `${label}: не более двух знаков после запятой.`
    const numericMax = rule.match(/^must not be greater than ([\d.]+)$/)
    if (numericMax) return `${label}: значение не больше ${numericMax[1]}.`
    const range = rule.match(/^must be between (\d+) and (\d+)$/)
    if (range) return `${label}: допустимо от ${range[1]} до ${range[2]}.`
    const min = rule.match(/^must be at least (\d+)$/)
    if (min) return `${label}: значение не меньше ${min[1]}.`
  }
  if (message === 'The vin has already been taken.') return 'Автомобиль с таким VIN уже существует.'
  if (/^The selected .+ is invalid\.$/.test(message))
    return 'Выбранное значение недоступно. Выберите его заново.'
  return t(message) === message ? 'Проверьте значение этого поля.' : t(message)
}
watch(
  locale,
  (value) => {
    document.documentElement.lang = value
    try {
      localStorage.setItem('wrenchos-language', value)
    } catch {
      /* Preferences remain usable without storage. */
    }
  },
  { immediate: true },
)
watch(
  theme,
  (value) => {
    document.documentElement.dataset.theme = value
    try {
      localStorage.setItem('wrenchos-theme', value)
    } catch {
      /* Preferences remain usable without storage. */
    }
  },
  { immediate: true },
)
