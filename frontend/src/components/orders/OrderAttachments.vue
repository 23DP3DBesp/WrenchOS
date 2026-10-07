<script setup>
import { computed, onMounted, onUnmounted, ref, useId, watch } from 'vue'
import { attachmentsApi } from '../../services/attachments'
import { currentUser } from '../../services/auth'
import { localeTag } from '../../services/preferences'
import AttachmentPreview from './AttachmentPreview.vue'
const props = defineProps({ orderId: { type: Number, required: true } })
const emit = defineEmits(['busy'])
const uid = useId(),
  items = ref([]),
  page = ref(1),
  lastPage = ref(1),
  limit = ref(0),
  file = ref(null),
  input = ref(null),
  shared = ref(false),
  loading = ref(false),
  saving = ref(false),
  error = ref(''),
  notice = ref(''),
  progress = ref(0),
  confirming = ref(null)
defineExpose({ choose: () => input.value?.click() })
const busy = computed(() => saving.value || !!file.value || confirming.value !== null)
watch(busy, (value) => emit('busy', value))
const canManage = (item) =>
  currentUser.value?.role === 'Admin' || currentUser.value?.id === item.user_id
const date = (value) => new Date(value).toLocaleString(localeTag())
let controller,
  mounted = true
async function load(target = 1) {
  controller?.abort()
  controller = new AbortController()
  const request = controller
  loading.value = true
  error.value = ''
  try {
    const data = await attachmentsApi.list(props.orderId, target, request.signal)
    if (request.signal.aborted) return
    items.value = data.data
    page.value = data.current_page
    lastPage.value = data.last_page
    limit.value = data.max_upload_bytes
  } catch {
    if (!request.signal.aborted) error.value = 'Could not load attachments.'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}
function changePage(target) {
  confirming.value = null
  load(target)
}
function choose(event) {
  file.value = event.target.files[0] || null
  error.value = ''
  notice.value = ''
}
async function upload() {
  if (saving.value || loading.value || !file.value) return
  if (file.value.size > limit.value) {
    error.value = 'File exceeds the server upload limit.'
    return
  }
  saving.value = true
  error.value = ''
  notice.value = ''
  progress.value = 0
  try {
    await attachmentsApi.upload(props.orderId, file.value, shared.value, (event) => {
      if (event.total) progress.value = Math.round((event.loaded / event.total) * 100)
    })
    if (!mounted) return
    file.value = null
    input.value.value = ''
    shared.value = false
    notice.value = 'Attachment added.'
    await load()
  } catch (e) {
    if (mounted)
      error.value =
        e.response?.status === 422
          ? 'Use JPG, PNG, WebP, MP4 or WebM within the server limit.'
          : 'Upload failed. Check the list before retrying.'
  } finally {
    if (mounted) saving.value = false
  }
}
async function change(item, remove = false) {
  if (saving.value || loading.value) return
  saving.value = true
  error.value = ''
  notice.value = ''
  try {
    if (remove) await attachmentsApi.remove(props.orderId, item.id)
    else await attachmentsApi.share(props.orderId, item.id, !item.shared_with_client)
    if (!mounted) return
    confirming.value = null
    notice.value = 'Changes saved.'
    await load(remove && items.value.length === 1 && page.value > 1 ? page.value - 1 : page.value)
  } catch {
    if (mounted) error.value = 'Could not update attachment. Refresh and check your permissions.'
  } finally {
    if (mounted) saving.value = false
  }
}
onMounted(() => load())
onUnmounted(() => {
  mounted = false
  controller?.abort()
  emit('busy', false)
})
</script>
<template>
  <section class="card attachment-panel" :aria-labelledby="`${uid}-heading`">
    <header>
      <h2 :id="`${uid}-heading`">{{ $t('Photos and videos') }}</h2>
      <p>{{ $t('Files are private unless you share them with the client.') }}</p>
    </header>
    <form @submit.prevent="upload" :aria-busy="saving">
      <label :for="`${uid}-file`">{{ $t('Choose photo or video') }}</label>
      <input
        :id="`${uid}-file`"
        ref="input"
        type="file"
        accept=".jpg,.jpeg,.png,.webp,.mp4,.webm"
        required
        :disabled="saving"
        @change="choose"
      />
      <small
        >JPG, PNG, WebP, MP4, WebM · {{ $t('Maximum') }}
        {{ (limit / 1024 / 1024).toFixed(1) }} MB</small
      >
      <label class="share-choice"
        ><input v-model="shared" type="checkbox" :disabled="saving" />{{
          $t('Show to client')
        }}</label
      >
      <button class="button secondary" :disabled="saving || loading || !file || !limit">
        {{ $t(saving ? 'Saving…' : 'Upload attachment') }}
      </button>
      <progress
        v-if="saving && file"
        :value="progress"
        max="100"
        :aria-label="$t('Upload progress')"
      />
    </form>
    <p v-if="error" role="alert">
      {{ $t(error) }}
      <button class="button secondary" :disabled="saving || loading" @click="load(page)">
        {{ $t('Refresh') }}
      </button>
    </p>
    <p v-if="notice" role="status">{{ $t(notice) }}</p>
    <p v-if="loading" role="status">{{ $t('Loading…') }}</p>
    <p v-else-if="!items.length && !error">{{ $t('No attachments yet.') }}</p>
    <div class="attachments-grid">
      <article v-for="item in items" :key="item.id">
        <AttachmentPreview :attachment="item" :order-id="orderId" />
        <p class="attachment-meta">
          {{ item.author_name }} ·
          <time :datetime="item.created_at">{{ date(item.created_at) }}</time>
        </p>
        <p>{{ $t(item.shared_with_client ? 'Visible to client' : 'Workshop only') }}</p>
        <div v-if="canManage(item)" class="attachment-actions">
          <button class="button secondary" :disabled="saving || loading" @click="change(item)">
            {{ $t(item.shared_with_client ? 'Hide from client' : 'Show to client') }}
          </button>
          <button
            class="button secondary"
            :disabled="saving || loading"
            @click="confirming = item.id"
          >
            {{ $t('Delete') }}
          </button>
        </div>
        <div v-if="confirming === item.id" class="attachment-actions">
          <p>{{ $t('Delete this file permanently?') }}</p>
          <button
            class="button secondary"
            :disabled="saving || loading"
            @click="change(item, true)"
          >
            {{ $t('Delete') }}
          </button>
          <button class="button secondary" :disabled="saving" @click="confirming = null">
            {{ $t('Cancel') }}
          </button>
        </div>
      </article>
    </div>
    <nav v-if="lastPage > 1" class="attachment-actions" :aria-label="$t('Attachment pages')">
      <button
        class="button secondary"
        :disabled="saving || loading || page === 1"
        @click="changePage(page - 1)"
      >
        {{ $t('Previous') }}
      </button>
      <span>{{ page }} / {{ lastPage }}</span>
      <button
        class="button secondary"
        :disabled="saving || loading || page === lastPage"
        @click="changePage(page + 1)"
      >
        {{ $t('Next') }}
      </button>
    </nav>
  </section>
</template>
<style scoped>
.attachment-panel,
form {
  display: grid;
  gap: 12px;
}
.attachment-panel p,
small {
  font-size: 13px;
  color: var(--muted);
}
header p {
  margin-top: 8px;
}
form > input {
  min-width: 0;
  width: 100%;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 6px;
}
form > button {
  justify-self: start;
}
.share-choice,
.attachment-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.attachments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
  gap: 24px;
}
article {
  min-width: 0;
  display: grid;
  gap: 8px;
  align-content: start;
  padding-top: 16px;
  border-top: 0.5px solid var(--border);
}
.attachment-actions p {
  flex-basis: 100%;
}
progress {
  width: 100%;
  accent-color: var(--muted);
}
</style>
