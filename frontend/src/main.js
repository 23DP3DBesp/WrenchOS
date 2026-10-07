import './assets/main.css'
import './assets/clients.css'
import './assets/cars.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { t, km, validationMessage, countLabel } from './services/preferences'

const app = createApp(App)
app.config.globalProperties.$t = t
app.config.globalProperties.$km = km
app.config.globalProperties.$error = validationMessage
app.config.globalProperties.$countLabel = countLabel

app.use(createPinia())
app.use(router)

app.mount('#app')

import './assets/theme.css'

import './assets/motion.css'

import './assets/accounts.css'

import './assets/precision.css'

import './assets/modules.css'

import './assets/workspace.css'
