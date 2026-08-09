<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../utils/api';

const stats = ref(null);
const loading = ref(true);
const error = ref(null);

onMounted(async () => {
  try {
    stats.value = await api.get('/admin/dashboard');
  } catch {
    error.value = 'Could not load dashboard stats.';
  } finally {
    loading.value = false;
  }
});

const cards = [
  { key: 'clinics_total', label: 'Total clinics' },
  { key: 'clinics_active', label: 'Active' },
  { key: 'clinics_paused', label: 'Paused' },
  { key: 'clinics_stopped', label: 'Stopped' },
  { key: 'clinics_without_owner', label: 'Awaiting a practice owner' },
  { key: 'practice_owners_total', label: 'Practice owners' },
];
</script>

<template>
  <div class="admin-page">
    <header class="page-header">
      <h1>Dashboard</h1>
      <router-link to="/admin/clinics" class="primary-link">Manage clinics</router-link>
    </header>

    <p v-if="loading">Loading…</p>
    <p v-else-if="error" class="error">{{ error }}</p>

    <div v-else class="stat-grid">
      <div v-for="card in cards" :key="card.key" class="stat-card">
        <span class="stat-value">{{ stats[card.key] }}</span>
        <span class="stat-label">{{ card.label }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.admin-page { max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
h1 { margin: 0; font-size: 1.5rem; }
.primary-link {
  background: #2563eb; color: #fff; text-decoration: none;
  padding: 0.6rem 1.1rem; border-radius: 999px; font-weight: 600; font-size: 0.9rem;
}
.stat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
}
.stat-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}
.stat-value { font-size: 1.8rem; font-weight: 700; color: #111827; }
.stat-label { color: #6b7280; font-size: 0.85rem; }
.error { color: #dc2626; }
</style>
