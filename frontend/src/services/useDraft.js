import { ref, watch } from 'vue'
import { currentUser } from './auth'
import { readDraft, writeDraft, removeDraft } from './draftStorage.js'
export function useDraft(key, value, enabled = () => true) {
  const owner = currentUser.value?.id
  let storage
  try {
    storage = window.localStorage
  } catch {
    /* Private browsing can deny storage. */
  }
  const stored = readDraft(storage, owner, key)
  const previous =
    stored !== null && typeof stored === typeof value.value && !Array.isArray(stored)
      ? stored
      : null
  if (previous !== null) value.value = previous
  const restored = ref(previous !== null),
    saved = ref(previous !== null),
    unavailable = ref(!storage)
  watch(
    value,
    (draft) => {
      if (!enabled() || currentUser.value?.id !== owner) return
      saved.value = writeDraft(storage, owner, key, draft)
      unavailable.value = !saved.value
    },
    { deep: true, flush: 'sync' },
  )
  function clear() {
    removeDraft(storage, owner, key)
    restored.value = false
    saved.value = false
  }
  function persist() {
    saved.value = writeDraft(storage, owner, key, value.value)
    unavailable.value = !saved.value
  }
  return { restored, saved, unavailable, clear, persist }
}
