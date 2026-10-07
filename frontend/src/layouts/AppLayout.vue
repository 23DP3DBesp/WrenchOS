<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { RouterView } from 'vue-router'
import AppSidebar from '../components/layout/AppSidebar.vue'
import AppTopbar from '../components/layout/AppTopbar.vue'
import GlobalSearch from '../components/layout/GlobalSearch.vue'
import AppIcon from '../components/common/AppIcon.vue'
const searchOpen = ref(false)
const drawer = ref(null)
function keyboard(event) {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    drawer.value?.close()
    searchOpen.value = !searchOpen.value
  }
}
onMounted(() => window.addEventListener('keydown', keyboard))
onUnmounted(() => window.removeEventListener('keydown', keyboard))
</script>
<template>
  <a class="skip-link" href="#main-content"> {{ $t('Skip to content') }} </a>
  <div class="app-layout">
    <aside class="desktop-sidebar"><AppSidebar /></aside>
    <dialog
      ref="drawer"
      class="navigation-drawer"
      :aria-label="$t('Navigation')"
      @click="
        (event) => {
          if (event.target === drawer) drawer.close()
        }
      "
    >
      <button
        type="button"
        class="drawer-close icon-button"
        :aria-label="$t('Close navigation')"
        @click="drawer.close()"
      >
        <AppIcon name="close" />
      </button>
      <AppSidebar @navigate="drawer.close()" />
    </dialog>
    <div class="app-workspace">
      <AppTopbar @search="searchOpen = true" @menu="drawer.showModal()" />
      <main id="main-content" class="content" tabindex="-1">
        <RouterView :key="$route.name === 'order-new' ? $route.fullPath : $route.name" />
      </main>
    </div>
    <GlobalSearch :open="searchOpen" @close="searchOpen = false" />
  </div>
</template>
