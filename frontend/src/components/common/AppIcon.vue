<script setup>
defineProps({ name: { type: String, default: 'car' } })
const paths = {
  moon: 'M21 13a9 9 0 1 1-10-10 7 7 0 0 0 10 10z',
  sun: 'M12 8a4 4 0 1 0 0 8a4 4 0 1 0 0-8 M12 2v2 M12 20v2 M2 12h2 M20 12h2 M5 5l1 1 M18 18l1 1 M5 19l1-1 M18 6l1-1',
  dashboard: 'M3 10h18v11H3z M2 10l3-7h14l3 7 M8 21v-7h8v7',
  orders: 'M9 4H5v17h14V4h-4 M9 2h6v5H9z M8 11h8 M8 15h8',
  car: 'M3 11l2-6h14l2 6 M3 11h18v8H3z M5 19v2 M19 19v2 M6 15h2 M16 15h2',
  clients:
    'M16 21v-3a5 5 0 0 0-10 0v3 M22 21v-3a5 5 0 0 0-4-5 M11 3a4 4 0 1 0 0 8a4 4 0 1 0 0-8 M18 3a4 4 0 0 1 0 8',
  document: 'M5 2h9l5 5v15H5z M14 2v6h5 M9 12h6 M9 16h6',
  calendar: 'M3 5h18v16H3z M7 2v6 M17 2v6 M3 11h18',
  reports: 'M4 3v18h17 M8 17v-5 M13 17V7 M18 17V4',
  settings:
    'M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1z M12 8a4 4 0 1 0 0 8a4 4 0 1 0 0-8',
  search: 'M10.5 3a7.5 7.5 0 1 0 0 15a7.5 7.5 0 1 0 0-15 M16 16l5 5',
  bell: 'M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8 M10 21h4',
  chevron: 'M9 5l7 7-7 7',
  check: 'M5 12l4 4L19 6',
  plus: 'M12 5v14 M5 12h14',
  wrench: 'M14 6a6 6 0 0 0-7 7l-5 5a3 3 0 0 0 4 4l5-5a6 6 0 0 0 7-7l-4 3-3-3z',
  clock: 'M12 2a10 10 0 1 0 0 20a10 10 0 1 0 0-20 M12 6v6l4 2',
  warning: 'M12 3L2 21h20z M12 9v5 M12 17v.1',
  menu: 'M4 6h16 M4 12h16 M4 18h16',
  close: 'M6 6l12 12 M18 6L6 18',
  arrow: 'M4 12h16 M14 6l6 6-6 6',
  user: 'M12 3a4 4 0 1 0 0 8a4 4 0 1 0 0-8 M4 21v-2a8 6 0 0 1 16 0v2z',
}
</script>
<template>
  <svg
    class="app-icon"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.65"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <path :d="paths[name] || paths.car" />
  </svg>
</template>
