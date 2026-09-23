<script setup>
const stats = [
  {
    label: 'Active orders',
    value: 4,
  },
  {
    label: 'Cars today',
    value: 7,
  },
  {
    label: 'Clients',
    value: 128,
  },
]
</script>

<template>
  <section class="dashboard">
    <header class="page-header">
      <div>
        <h1>Dashboard</h1>
        <p>Overview of your workshop</p>
      </div>
    </header>

    <div class="stats">
      <article
        v-for="stat in stats"
        :key="stat.label"
        class="stat-card"
      >
        <span>{{ stat.label }}</span>
        <strong>{{ stat.value }}</strong>
      </article>
    </div>
  </section>
</template>

<style scoped>
.page-header {
  margin-bottom: 32px;
}

.page-header h1 {
  margin: 0;
  font-size: 28px;
}

.page-header p {
  margin: 6px 0 0;
  color: #777;
}

.stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}

.stat-card {
  display: flex;
  flex-direction: column;
  gap: 16px;

  padding: 20px;

  border: 1px solid #e5e5e5;
  border-radius: 12px;
}

.stat-card span {
  color: #777;
}

.stat-card strong {
  font-size: 28px;
}
</style>