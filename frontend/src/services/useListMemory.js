import { nextTick } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { currentUser } from './auth'
const lists = new Map()
window.addEventListener('wrench-session-expired', () => lists.clear())
window.addEventListener('wrench-logout', () => lists.clear())
export function useListMemory(name, snapshot) {
  const key = `${currentUser.value?.id}:${name}`
  const previous = lists.get(key) || {}
  let restored = false
  onBeforeRouteLeave(() => {
    lists.set(key, { ...snapshot(), scroll: window.scrollY })
  })
  async function restoreScroll() {
    if (restored) return
    restored = true
    await nextTick()
    window.scrollTo({ top: previous.scroll || 0, behavior: 'instant' })
  }
  return { previous, restoreScroll }
}
