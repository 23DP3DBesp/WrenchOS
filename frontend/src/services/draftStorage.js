const prefix = 'wrenchos-draft-v1:'
const lifetime = 7 * 24 * 60 * 60 * 1000
const keyFor = (user, key) => `${prefix}${user}:${key}`
export function readDraft(storage, user, key, now = Date.now()) {
  if (!user) return null
  try {
    const raw = storage.getItem(keyFor(user, key))
    if (!raw) return null
    const draft = JSON.parse(raw)
    if (
      typeof draft.savedAt !== 'number' ||
      now - draft.savedAt > lifetime ||
      draft.savedAt > now
    ) {
      storage.removeItem(keyFor(user, key))
      return null
    }
    return draft.value
  } catch {
    return null
  }
}
export function writeDraft(storage, user, key, value, now = Date.now()) {
  if (!user) return false
  try {
    const serialized = JSON.stringify({ savedAt: now, value })
    if (serialized.length > 64000) return false
    storage.setItem(keyFor(user, key), serialized)
    return true
  } catch {
    return false
  }
}
export function removeDraft(storage, user, key) {
  try {
    storage.removeItem(keyFor(user, key))
  } catch {
    /* Form remains usable. */
  }
}
export function clearUserDrafts(storage, user) {
  try {
    const keys = Array.from({ length: storage.length }, (_, index) => storage.key(index))
    for (const key of keys) if (key?.startsWith(`${prefix}${user}:`)) storage.removeItem(key)
  } catch {
    /* Storage may be unavailable. */
  }
}
