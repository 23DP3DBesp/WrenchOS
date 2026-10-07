<script setup>
defineProps({ restored: Boolean, saved: Boolean, unavailable: Boolean })
</script>
<template>
  <p class="card-footnote" role="status">
    {{
      $t(
        unavailable
          ? 'Draft storage is unavailable. Keep this page open until you save.'
          : restored
            ? 'Draft restored. It is only on this device until you save.'
            : saved
              ? 'Draft saved on this device.'
              : 'Drafts are saved on this device while you type.',
      )
    }}
  </p>
</template>
