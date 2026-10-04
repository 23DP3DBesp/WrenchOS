<script setup>
import { ref } from 'vue'
import { attachmentUrl } from '../../services/attachments'
defineProps({
  attachment: { type: Object, required: true },
  orderId: { type: Number, required: true },
})
const failed = ref(false)
</script>
<template>
  <figure class="attachment-preview">
    <p v-if="failed" role="status">{{ $t('Preview unavailable. Refresh to try again.') }}</p>
    <video
      v-else-if="attachment.mime_type.startsWith('video/')"
      :src="attachmentUrl(orderId, attachment.id)"
      controls
      preload="none"
      :aria-label="attachment.original_name"
      @error="failed = true"
    />
    <img
      v-else
      :src="attachmentUrl(orderId, attachment.id)"
      :alt="attachment.original_name"
      loading="lazy"
      @error="failed = true"
    />
    <figcaption>
      {{ attachment.original_name }} · {{ (attachment.size / 1024 / 1024).toFixed(2) }} MB
    </figcaption>
  </figure>
</template>
<style scoped>
.attachment-preview {
  margin: 0;
  min-width: 0;
}
img,
video {
  width: 100%;
  max-height: 320px;
  object-fit: contain;
  border-radius: 6px;
  background: var(--elevated);
}
figcaption {
  font-size: 12px;
  color: var(--muted);
  overflow-wrap: anywhere;
  margin-top: 8px;
}
</style>
