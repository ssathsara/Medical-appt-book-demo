<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api, ApiError } from '../../utils/api';

const clinics = ref([]);
const locations = ref({});
const loading = ref(true);
const error = ref(null);

const showForm = ref(false);
const editingClinic = ref(null);
const form = reactive({ name: '', type: '', location_id: '', address: '', phone: '' });
const formError = ref(null);
const saving = ref(false);

const ownerModalClinic = ref(null);
const ownerForm = reactive({ name: '', email: '' });
const ownerError = ref(null);
const ownerSaving = ref(false);
const ownerCreated = ref(null);

async function loadClinics() {
  loading.value = true;
  error.value = null;
  try {
    clinics.value = await api.get('/admin/clinics');
  } catch {
    error.value = 'Could not load clinics.';
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  loadClinics();
  try {
    locations.value = await api.get('/locations');
  } catch {
    locations.value = {};
  }
});

function openCreateForm() {
  editingClinic.value = null;
  Object.assign(form, { name: '', type: '', location_id: '', address: '', phone: '' });
  formError.value = null;
  showForm.value = true;
}

function openEditForm(clinic) {
  editingClinic.value = clinic;
  Object.assign(form, {
    name: clinic.name,
    type: clinic.type,
    location_id: clinic.location?.id ?? '',
    address: clinic.address,
    phone: clinic.phone,
  });
  formError.value = null;
  showForm.value = true;
}

function closeForm() {
  showForm.value = false;
}

async function submitForm() {
  formError.value = null;
  saving.value = true;

  try {
    if (editingClinic.value) {
      await api.put(`/admin/clinics/${editingClinic.value.id}`, form);
    } else {
      await api.post('/admin/clinics', form);
    }
    showForm.value = false;
    await loadClinics();
  } catch (err) {
    formError.value = err instanceof ApiError
      ? Object.values(err.errors ?? {})[0]?.[0] ?? err.message
      : 'Something went wrong.';
  } finally {
    saving.value = false;
  }
}

async function setStatus(clinic, action) {
  try {
    await api.post(`/admin/clinics/${clinic.id}/${action}`);
    await loadClinics();
  } catch {
    error.value = `Could not ${action} the clinic.`;
  }
}

async function removeClinic(clinic) {
  if (!confirm(`Delete "${clinic.name}"? This cannot be undone.`)) return;

  try {
    await api.delete(`/admin/clinics/${clinic.id}`);
    await loadClinics();
  } catch {
    error.value = 'Could not delete the clinic.';
  }
}

function openOwnerModal(clinic) {
  ownerModalClinic.value = clinic;
  Object.assign(ownerForm, { name: '', email: '' });
  ownerError.value = null;
  ownerCreated.value = null;
}

function closeOwnerModal() {
  ownerModalClinic.value = null;
}

async function submitOwner() {
  ownerError.value = null;
  ownerSaving.value = true;

  try {
    const result = await api.post(`/admin/clinics/${ownerModalClinic.value.id}/owner`, ownerForm);
    ownerCreated.value = result.user;
    await loadClinics();
  } catch (err) {
    ownerError.value = err instanceof ApiError
      ? Object.values(err.errors ?? {})[0]?.[0] ?? err.message
      : 'Something went wrong.';
  } finally {
    ownerSaving.value = false;
  }
}
</script>

<template>
  <div class="admin-page">
    <header class="page-header">
      <h1>Clinics</h1>
      <button type="button" class="primary-btn" @click="openCreateForm">+ New clinic</button>
    </header>

    <p v-if="loading">Loading…</p>
    <p v-else-if="error" class="error">{{ error }}</p>

    <table v-else class="clinics-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Type</th>
          <th>Location</th>
          <th>Status</th>
          <th>Owner</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="clinic in clinics" :key="clinic.id">
          <td>{{ clinic.name }}</td>
          <td>{{ clinic.type }}</td>
          <td>{{ clinic.location?.name ?? '—' }}</td>
          <td><span class="status-pill" :class="clinic.status">{{ clinic.status }}</span></td>
          <td>{{ clinic.owner?.name ?? '—' }}</td>
          <td class="actions">
            <button type="button" @click="openEditForm(clinic)">Edit</button>
            <button v-if="clinic.status !== 'paused'" type="button" @click="setStatus(clinic, 'pause')">Pause</button>
            <button v-if="clinic.status !== 'stopped'" type="button" @click="setStatus(clinic, 'stop')">Stop</button>
            <button v-if="clinic.status !== 'active'" type="button" @click="setStatus(clinic, 'enable')">Enable</button>
            <button v-if="!clinic.owner" type="button" @click="openOwnerModal(clinic)">Add owner</button>
            <button type="button" class="danger" @click="removeClinic(clinic)">Delete</button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Create / edit clinic modal -->
    <div v-if="showForm" class="modal-backdrop" @click.self="closeForm">
      <form class="modal-card" @submit.prevent="submitForm">
        <h2>{{ editingClinic ? 'Edit clinic' : 'New clinic' }}</h2>

        <label class="field">
          <span>Name</span>
          <input v-model="form.name" required />
        </label>
        <label class="field">
          <span>Type</span>
          <input v-model="form.type" required />
        </label>
        <label class="field">
          <span>Location</span>
          <select v-model="form.location_id" required>
            <option value="" disabled>Select a location</option>
            <option v-for="(name, id) in locations" :key="id" :value="Number(id)">{{ name }}</option>
          </select>
        </label>
        <label class="field">
          <span>Address</span>
          <input v-model="form.address" required />
        </label>
        <label class="field">
          <span>Phone</span>
          <input v-model="form.phone" required />
        </label>

        <p v-if="formError" class="error">{{ formError }}</p>

        <div class="modal-actions">
          <button type="button" class="ghost-btn" @click="closeForm">Cancel</button>
          <button type="submit" class="primary-btn" :disabled="saving">
            {{ saving ? 'Saving…' : 'Save' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Create practice owner modal -->
    <div v-if="ownerModalClinic" class="modal-backdrop" @click.self="closeOwnerModal">
      <div class="modal-card">
        <h2>Practice owner for {{ ownerModalClinic.name }}</h2>

        <template v-if="ownerCreated">
          <p class="success">
            {{ ownerCreated.name }} was created and emailed a one-time password for
            {{ ownerCreated.email }}.
          </p>
          <div class="modal-actions">
            <button type="button" class="primary-btn" @click="closeOwnerModal">Done</button>
          </div>
        </template>

        <form v-else @submit.prevent="submitOwner">
          <label class="field">
            <span>Full name</span>
            <input v-model="ownerForm.name" required />
          </label>
          <label class="field">
            <span>Email</span>
            <input v-model="ownerForm.email" type="email" required />
          </label>

          <p v-if="ownerError" class="error">{{ ownerError }}</p>

          <div class="modal-actions">
            <button type="button" class="ghost-btn" @click="closeOwnerModal">Cancel</button>
            <button type="submit" class="primary-btn" :disabled="ownerSaving">
              {{ ownerSaving ? 'Creating…' : 'Create & email credentials' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.admin-page { max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
h1 { margin: 0; font-size: 1.5rem; }

.primary-btn {
  background: #2563eb; color: #fff; border: none;
  padding: 0.6rem 1.1rem; border-radius: 999px; font-weight: 600; font-size: 0.9rem; cursor: pointer;
}
.primary-btn:disabled { opacity: 0.7; cursor: default; }
.ghost-btn {
  background: none; border: 1px solid #e5e7eb; color: #374151;
  padding: 0.6rem 1.1rem; border-radius: 999px; font-weight: 600; font-size: 0.9rem; cursor: pointer;
}

.clinics-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
.clinics-table th, .clinics-table td { text-align: left; padding: 0.75rem 1rem; border-bottom: 1px solid #f0f2f5; font-size: 0.9rem; }
.clinics-table th { background: #f9fafb; color: #6b7280; font-weight: 600; }

.status-pill { padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; text-transform: capitalize; }
.status-pill.active { background: #dcfce7; color: #16a34a; }
.status-pill.paused { background: #fef3c7; color: #b45309; }
.status-pill.stopped { background: #fee2e2; color: #dc2626; }

.actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
.actions button { border: 1px solid #e5e7eb; background: #fff; border-radius: 8px; padding: 0.35rem 0.6rem; font-size: 0.8rem; cursor: pointer; }
.actions button.danger { color: #dc2626; border-color: #fecaca; }

.modal-backdrop {
  position: fixed; inset: 0; background: rgba(17, 24, 39, 0.45);
  display: flex; align-items: center; justify-content: center; padding: 1rem; z-index: 50;
}
.modal-card { background: #fff; border-radius: 16px; padding: 1.75rem; width: 100%; max-width: 420px; }
.modal-card h2 { margin: 0 0 1.25rem; font-size: 1.15rem; }
.field { display: block; margin-bottom: 1rem; font-size: 0.85rem; color: #374151; }
.field span { display: block; margin-bottom: 0.3rem; font-weight: 600; }
.field input, .field select {
  width: 100%; border: 1px solid #e5e7eb; border-radius: 10px; padding: 0.6rem 0.8rem; font-size: 0.9rem; box-sizing: border-box;
}
.modal-actions { display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1.25rem; }
.error { color: #dc2626; font-size: 0.85rem; }
.success { color: #16a34a; font-size: 0.9rem; }
</style>
