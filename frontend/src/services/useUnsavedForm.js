import { onMounted, onUnmounted } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { t } from './preferences'
export function useUnsavedForm(snapshot) {
  let baseline = JSON.stringify(snapshot())
  const dirty = () => JSON.stringify(snapshot()) !== baseline
  const markSaved = () => {
    baseline = JSON.stringify(snapshot())
  }
  function unload(event) {
    if (dirty()) {
      event.preventDefault()
      event.returnValue = ''
    }
  }
  onMounted(() => window.addEventListener('beforeunload', unload))
  onUnmounted(() => window.removeEventListener('beforeunload', unload))
  onBeforeRouteLeave(() => !dirty() || window.confirm(t('Leave without saving your changes?')))
  return { markSaved, dirty }
}
