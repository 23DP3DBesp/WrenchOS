<script setup>
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <div class="app-layout">
    <aside class="sidebar">
      <div class="logo">
        WrenchOS
      </div>

      <nav class="navigation">
        <RouterLink to="/">Dashboard</RouterLink>
        <RouterLink to="/orders">Orders</RouterLink>
        <RouterLink to="/cars">Cars</RouterLink>
        <RouterLink to="/clients">Clients</RouterLink>
      </nav>
    </aside>

    <main class="content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.app-layout {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  width: 240px;
  padding: 24px;
  border-right: 1px solid #e5e5e5;
}

.logo {
  margin-bottom: 40px;
  font-size: 22px;
  font-weight: 700;
}

.navigation {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.navigation a {
  padding: 10px 12px;
  color: #555;
  text-decoration: none;
  border-radius: 8px;
}

.navigation a:hover {
  background: #f5f5f5;
  color: #111;
}

.navigation a.router-link-active {
  background: #111;
  color: #fff;
}

.content {
  flex: 1;
  padding: 32px;
}
</style>