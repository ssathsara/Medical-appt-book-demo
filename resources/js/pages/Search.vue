<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '../utils/api';
import { useClinicFilters } from '../composables/useClinicFilters';

const route = useRoute();
const router = useRouter();
const { clinicTypes, services, locations, loadFilters } = useClinicFilters();

// --- search state (mirrors the route query, editable in place) ---
const search = ref({
    location_id: route.query.location_id ?? '',
    type: route.query.type ?? '',
    service: route.query.service ?? '',
    date: route.query.date ?? '',
    time: route.query.time ?? '',
});

const clinics = ref([]);
const searching = ref(false);
const searched = ref(false);

// --- AI smart booking (when arriving from the home page's AI tab) ---
const aiQuery = ref(route.query.ai_query ?? '');
const aiNotice = ref(null);
const aiResult = ref(null);
const aiSubmitting = ref(false);

function syncQuery() {
    const query = {};
    if (search.value.location_id) query.location_id = search.value.location_id;
    if (search.value.type) query.type = search.value.type;
    if (search.value.service) query.service = search.value.service;
    if (search.value.date) query.date = search.value.date;
    if (search.value.time) query.time = search.value.time;

    router.replace({ name: 'search', query });
}

async function searchClinics() {
    searching.value = true;
    searched.value = true;
    syncQuery();

    const params = new URLSearchParams();
    if (search.value.location_id) params.set('location_id', search.value.location_id);
    if (search.value.type) params.set('type', search.value.type);
    if (search.value.service) params.set('service', search.value.service);
    if (search.value.date) params.set('date', search.value.date);
    if (search.value.time) params.set('time', search.value.time);

    clinics.value = await api.get(`/clinics?${params.toString()}`);
    searching.value = false;
}

async function runAiQuery() {
    if (!aiQuery.value.trim()) return;

    aiSubmitting.value = true;
    aiNotice.value = null;
    aiResult.value = null;
    clinics.value = [];
    searched.value = false;

    try {
        const data = await api.post('/smart-booking/suggest', { query: aiQuery.value });

        aiResult.value = { type: data.type, reason: data.reason };
        clinics.value = data.clinics;
        searched.value = true;
    } catch (error) {
        aiNotice.value = error instanceof ApiError ? error.message : 'Something went wrong. Please try again.';
    } finally {
        aiSubmitting.value = false;
    }
}

function clearDateTime() {
    search.value.date = '';
    search.value.time = '';
    searchClinics();
}

// --- booking flow state ---
const selectedClinic = ref(null);
const doctors = ref([]);
const selectedDoctorId = ref(null);
const bookingDate = ref(search.value.date || new Date().toISOString().slice(0, 10));
const slots = ref([]);
const loadingSlots = ref(false);
const booking = ref({ name: '', email: '', phone: '', slot: null });
const status = ref(null); // { type: 'success' | 'error', message: string }

const selectedDoctor = computed(() =>
    doctors.value.find((d) => d.id === selectedDoctorId.value) ?? null
);

function formatWorkingHours(doctor) {
    if (!doctor?.works_from || !doctor?.works_until) return null;
    const fmt = (t) => {
        const [h, m] = t.split(':');
        return new Date(2000, 0, 1, h, m).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    };
    return `${fmt(doctor.works_from)} – ${fmt(doctor.works_until)}`;
}

async function selectClinic(clinic) {
    selectedClinic.value = clinic;
    selectedDoctorId.value = null;
    status.value = null;

    doctors.value = await api.get(`/doctors?clinic_id=${clinic.id}`);
    if (doctors.value.length) {
        selectedDoctorId.value = doctors.value[0].id;
    }
}

function backToResults() {
    selectedClinic.value = null;
    doctors.value = [];
    selectedDoctorId.value = null;
    slots.value = [];
    booking.value = { name: '', email: '', phone: '', slot: null };
    status.value = null;
}

async function loadSlots() {
    if (!selectedDoctorId.value) return;
    loadingSlots.value = true;
    booking.value.slot = null;

    const data = await api.get(`/doctors/${selectedDoctorId.value}/availability?date=${bookingDate.value}`);
    slots.value = data.slots;
    loadingSlots.value = false;
}

async function book() {
    status.value = null;

    try {
        await api.post('/appointments', {
            doctor_id: selectedDoctorId.value,
            patient_name: booking.value.name,
            patient_email: booking.value.email,
            patient_phone: booking.value.phone,
            starts_at: booking.value.slot,
        });

        status.value = { type: 'success', message: 'Appointment booked!' };
        booking.value = { name: '', email: '', phone: '', slot: null };
        await loadSlots();
    } catch (error) {
        const message = error instanceof ApiError ? error.message : 'Could not book that slot.';
        status.value = { type: 'error', message };
    }
}

function formatTime(iso) {
    return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

const resultsHeading = computed(() => {
    const parts = [];
    if (search.value.type) parts.push(search.value.type);
    if (search.value.location_id && locations.value[search.value.location_id]) {
        parts.push(`near ${locations.value[search.value.location_id]}`);
    }
    return parts.length ? ` for ${parts.join(' ')}` : '';
});

onMounted(async () => {
    await loadFilters();

    if (aiQuery.value) {
        await runAiQuery();
    } else {
        await searchClinics();
    }
});
watch([selectedDoctorId, bookingDate], loadSlots);
</script>

<template>
  <main class="wrap">
    <div v-if="!selectedClinic">
      <h1 class="page-title">Find a clinic</h1>
      <p class="page-subtitle">Choose a service, tell us where you are, and optionally when you'd like to be seen.</p>

      <form class="search-card" @submit.prevent="searchClinics">
        <label class="search-field">
          <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 3h6l1 4h4l-1 4-3 1 3 8H5l3-8-3-1-1-4h4l1-4z"/></svg>
          <span class="field-text">
            <span class="field-label">1. Service</span>
            <select v-model="search.type">
              <option value="">Any type</option>
              <option v-for="t in clinicTypes" :key="t" :value="t">{{ t }}</option>
            </select>
          </span>
        </label>

        <span class="divider"></span>

        <label class="search-field">
          <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-6.5-7-11.5A7 7 0 0 1 19 9.5C19 14.5 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
          <span class="field-text">
            <span class="field-label">2. Location</span>
            <select v-model="search.location_id">
              <option value="">Any location</option>
              <option v-for="(name, id) in locations" :key="id" :value="id">{{ name }}</option>
            </select>
          </span>
        </label>

        <span class="divider"></span>

        <label class="search-field">
          <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" /><path d="M3 10h18M8 2v4M16 2v4" /></svg>
          <span class="field-text">
            <span class="field-label">3. Date <em>(optional)</em></span>
            <input type="date" v-model="search.date" />
          </span>
        </label>

        <span class="divider"></span>

        <label class="search-field">
          <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 3" /></svg>
          <span class="field-text">
            <span class="field-label">4. Time <em>(optional)</em></span>
            <input type="time" v-model="search.time" :disabled="!search.date" />
          </span>
        </label>

        <button type="submit" class="search-btn" aria-label="Search">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
        </button>
      </form>

      <p v-if="search.date" class="active-filter">
        Showing clinics with availability on <strong>{{ search.date }}</strong><span v-if="search.time"> at <strong>{{ search.time }}</strong></span>.
        <button type="button" class="clear-link" @click="clearDateTime">Clear</button>
      </p>

      <p v-if="aiNotice" class="ai-notice">{{ aiNotice }}</p>
      <p v-if="aiResult" class="ai-result">
        Suggested care: <strong>{{ aiResult.type }}</strong>
        <span v-if="aiResult.reason"> — {{ aiResult.reason }}</span>
      </p>

      <section class="results">
        <div class="results-header" v-if="!searching">
          <h2>{{ clinics.length }} clinic{{ clinics.length === 1 ? '' : 's' }} found{{ resultsHeading }}</h2>
        </div>

        <div v-if="searching || aiSubmitting" class="skeleton-list">
          <div class="skeleton-card" v-for="n in 3" :key="n"></div>
        </div>

        <div v-else-if="searched && !clinics.length" class="empty-state">
          <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
          <p>No clinics matched your search. Try a different location or date.</p>
        </div>

        <ul class="clinic-list" v-else>
          <li v-for="clinic in clinics" :key="clinic.id" class="clinic-card">
            <div class="clinic-avatar">{{ clinic.name.charAt(0) }}</div>
            <div class="clinic-info">
              <h3>{{ clinic.name }}</h3>
              <p class="clinic-meta">
                <span class="type-pill">{{ clinic.type }}</span>
                <span class="dot">·</span>
                <span>{{ clinic.location?.name }}</span>
              </p>
              <p class="clinic-address">{{ clinic.address }}</p>
              <p class="clinic-services">
                <span v-for="s in clinic.services" :key="s.id" class="tag">{{ s.name }}</span>
              </p>
              <p class="clinic-doctors">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" /></svg>
                {{ clinic.doctors_count }} doctor{{ clinic.doctors_count === 1 ? '' : 's' }} available
              </p>
            </div>
            <button class="book-btn" @click="selectClinic(clinic)">
              Book here
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
            </button>
          </li>
        </ul>
      </section>
    </div>

    <div v-else class="booking-panel">
      <button class="back-btn" @click="backToResults">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
        Back to results
      </button>

      <div class="booking-header">
        <div class="clinic-avatar large">{{ selectedClinic.name.charAt(0) }}</div>
        <div>
          <h2>{{ selectedClinic.name }}</h2>
          <p class="clinic-meta">
            <span class="type-pill">{{ selectedClinic.type }}</span>
            <span class="dot">·</span>
            <span>{{ selectedClinic.location?.name }}</span>
          </p>
        </div>
      </div>

      <div class="booking-grid">
        <label class="pill-field">
          <span class="field-label">Doctor</span>
          <select v-model="selectedDoctorId">
            <option v-for="d in doctors" :key="d.id" :value="d.id">
              {{ d.name }} — {{ d.specialty }}
            </option>
          </select>
        </label>

        <label class="pill-field">
          <span class="field-label">Date</span>
          <input type="date" v-model="bookingDate" />
        </label>
      </div>

      <div v-if="selectedDoctor" class="practitioner-card">
        <div class="practitioner-avatar">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" /></svg>
        </div>
        <div class="practitioner-info">
          <h3>{{ selectedDoctor.name }}</h3>
          <p class="practitioner-specialty">{{ selectedDoctor.specialty }}</p>
          <div class="practitioner-meta">
            <span v-if="formatWorkingHours(selectedDoctor)" class="meta-item">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 3" /></svg>
              {{ formatWorkingHours(selectedDoctor) }}
            </span>
            <span v-if="selectedDoctor.slot_minutes" class="meta-item">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" /><path d="M3 10h18" /></svg>
              {{ selectedDoctor.slot_minutes }} min visits
            </span>
          </div>
        </div>
      </div>

      <p class="section-title">Available times</p>

      <p v-if="loadingSlots" class="muted">Loading available slots…</p>

      <div class="slots" v-else>
        <button
          v-for="slot in slots"
          :key="slot"
          type="button"
          class="slot-btn"
          :class="{ active: booking.slot === slot }"
          @click="booking.slot = slot"
        >
          {{ formatTime(slot) }}
        </button>
        <p v-if="!slots.length" class="muted">No free slots for this day.</p>
      </div>

      <form v-if="booking.slot" @submit.prevent="book" class="booking-form">
        <p class="section-title">Your details</p>
        <input v-model="booking.name" placeholder="Full name" required />
        <input v-model="booking.email" type="email" placeholder="Email" required />
        <input v-model="booking.phone" placeholder="Phone (optional)" />
        <button type="submit" class="confirm-btn">Confirm booking for {{ formatTime(booking.slot) }}</button>
      </form>

      <p v-if="status" class="status" :class="status.type">{{ status.message }}</p>
    </div>
  </main>
</template>

<style scoped>
* { box-sizing: border-box; }

.wrap { max-width: 900px; margin: 0 auto; padding: 2.5rem 1.5rem 3.5rem; }

.page-title { font-size: 1.9rem; margin: 0 0 0.4rem; }
.page-subtitle { color: #667085; margin: 0 0 1.5rem; font-size: 0.98rem; }

/* ---------- Search card ---------- */
.search-card {
  display: flex; align-items: stretch;
  background: #fff; border-radius: 1.25rem;
  box-shadow: 0 20px 40px rgba(17, 24, 39, 0.08);
  padding: 0.5rem; gap: 0.25rem; text-align: left;
  margin-bottom: 1rem;
}
.search-field { flex: 1; display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 1rem; border-radius: 0.9rem; transition: background 0.15s; min-width: 0; }
.search-field:hover { background: #f7f9fc; }
.field-icon { color: #2563eb; flex-shrink: 0; }
.field-text { display: flex; flex-direction: column; gap: 0.1rem; flex: 1; min-width: 0; }
.field-label { font-size: 0.72rem; color: #9aa3b2; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
.field-label em { font-style: normal; text-transform: none; }
.search-field select, .search-field input {
  border: none; padding: 0; font-size: 0.95rem; background: transparent; color: #111827; width: 100%;
}
.search-field select:focus, .search-field input:focus { outline: none; }
.search-field input:disabled { color: #cbd2dc; }
.divider { width: 1px; background: #edeff3; margin: 0.4rem 0; flex-shrink: 0; }
.search-btn {
  border: none; background: #2563eb; color: #fff; width: 3.1rem; border-radius: 0.9rem;
  cursor: pointer; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
  transition: background 0.15s;
}
.search-btn:hover { background: #1d4fd1; }

.active-filter { font-size: 0.85rem; color: #374151; margin: 0 0 1.5rem; }
.clear-link { border: none; background: none; color: #2563eb; font-weight: 600; cursor: pointer; padding: 0; margin-left: 0.4rem; font-size: 0.85rem; }

.ai-notice, .ai-result { margin: 0 0 1.5rem; font-size: 0.9rem; }
.ai-notice { color: #dc2626; }
.ai-result { color: #15803d; }

/* ---------- Results ---------- */
.results { margin-top: 0.5rem; }
.results-header { margin-bottom: 0.85rem; }
.results-header h2 { font-size: 1rem; color: #374151; margin: 0; font-weight: 600; }

.empty-state {
  display: flex; flex-direction: column; align-items: center; gap: 0.75rem;
  color: #9aa3b2; background: #fff; border: 1px dashed #e5e9f0; border-radius: 1rem;
  padding: 2.5rem 1.5rem; text-align: center;
}
.empty-state p { margin: 0; font-size: 0.95rem; }

.skeleton-list { display: flex; flex-direction: column; gap: 0.75rem; }
.skeleton-card {
  height: 108px; border-radius: 1rem;
  background: linear-gradient(90deg, #eef1f6 25%, #f6f8fb 37%, #eef1f6 63%);
  background-size: 400% 100%;
  animation: shimmer 1.4s ease infinite;
}
@keyframes shimmer {
  0% { background-position: 100% 50%; }
  100% { background-position: 0 50%; }
}

.clinic-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.75rem; }
.clinic-card {
  border: 1px solid #eceef5; background: #fff; border-radius: 1.1rem; padding: 1.1rem 1.3rem;
  display: flex; align-items: flex-start; gap: 1rem;
  transition: box-shadow 0.15s, transform 0.15s;
}
.clinic-card:hover { box-shadow: 0 12px 28px rgba(17, 24, 39, 0.08); transform: translateY(-1px); }

.clinic-avatar {
  flex-shrink: 0; width: 2.75rem; height: 2.75rem; border-radius: 0.85rem;
  background: linear-gradient(160deg, #3b82f6, #2563eb); color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 1.1rem;
}
.clinic-avatar.large { width: 3.25rem; height: 3.25rem; font-size: 1.3rem; }

.clinic-info { flex: 1; min-width: 0; }
.clinic-info h3 { margin: 0 0 0.3rem; font-size: 1.05rem; }
.clinic-meta { color: #555; margin: 0 0 0.35rem; display: flex; align-items: center; gap: 0.4rem; font-size: 0.9rem; }
.type-pill { background: #eaf1ff; color: #2563eb; border-radius: 999px; padding: 0.1rem 0.6rem; font-size: 0.78rem; font-weight: 600; }
.dot { color: #cbd2dc; }
.clinic-address { color: #9aa3b2; font-size: 0.88rem; margin: 0 0 0.6rem; }
.clinic-services { margin: 0 0 0.6rem; }
.tag { display: inline-block; background: #f1f5fb; color: #2563eb; border-radius: 999px; padding: 0.15rem 0.7rem; font-size: 0.8rem; margin: 0 0.25rem 0.25rem 0; }
.clinic-doctors { display: flex; align-items: center; gap: 0.35rem; font-size: 0.85rem; color: #555; margin: 0; }

.book-btn {
  flex-shrink: 0; background: #2563eb; color: #fff; border: none; border-radius: 0.7rem;
  padding: 0.6rem 1.1rem; cursor: pointer; white-space: nowrap;
  display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem; font-weight: 600;
  transition: background 0.15s;
}
.book-btn:hover { background: #1d4fd1; }

/* ---------- Booking panel ---------- */
.booking-panel { background: #fff; border-radius: 1.25rem; box-shadow: 0 20px 40px rgba(17, 24, 39, 0.06); padding: 2rem; }
.back-btn {
  display: inline-flex; align-items: center; gap: 0.4rem;
  background: none; border: none; color: #2563eb; cursor: pointer; padding: 0;
  margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 600;
}

.booking-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.75rem; }
.booking-header h2 { margin: 0 0 0.3rem; font-size: 1.3rem; }

.booking-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1.75rem; }
.pill-field {
  display: flex; flex-direction: column; gap: 0.2rem;
  border: 1px solid #e5e9f0; border-radius: 0.9rem; padding: 0.6rem 1rem;
}
.pill-field select, .pill-field input { border: none; padding: 0; font-size: 0.95rem; background: transparent; color: #111827; }
.pill-field select:focus, .pill-field input:focus { outline: none; }
.pill-field .field-label { font-size: 0.72rem; color: #9aa3b2; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }

.practitioner-card {
  display: flex; align-items: flex-start; gap: 0.85rem;
  background: #f7f9fc; border: 1px solid #edeff3; border-radius: 1rem;
  padding: 1rem 1.1rem; margin-bottom: 1.5rem;
}
.practitioner-avatar {
  flex-shrink: 0; width: 2.75rem; height: 2.75rem; border-radius: 0.85rem;
  background: #eaf1ff; color: #2563eb;
  display: flex; align-items: center; justify-content: center;
}
.practitioner-info h3 { margin: 0 0 0.15rem; font-size: 1rem; }
.practitioner-specialty { margin: 0 0 0.5rem; color: #2563eb; font-size: 0.85rem; font-weight: 600; }
.practitioner-meta { display: flex; flex-wrap: wrap; gap: 0.9rem; }
.meta-item { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; color: #667085; }

.section-title { font-size: 0.85rem; font-weight: 700; color: #374151; margin: 0 0 0.75rem; }
.muted { color: #9aa3b2; font-size: 0.9rem; }

.slots { display: flex; flex-wrap: wrap; gap: 0.6rem; margin: 0 0 1.75rem; }
.slot-btn {
  padding: 0.5rem 1rem; border: 1px solid #e5e9f0; background: #fff; cursor: pointer;
  border-radius: 0.7rem; font-size: 0.9rem; transition: all 0.15s;
}
.slot-btn:hover { border-color: #2563eb; color: #2563eb; }
.slot-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }

.booking-form { display: flex; flex-direction: column; gap: 0.75rem; padding-top: 1.5rem; border-top: 1px solid #eceef5; }
.booking-form input {
  border: 1px solid #e5e9f0; border-radius: 0.9rem; padding: 0.75rem 1rem; font-size: 0.95rem;
}
.booking-form input:focus { outline: none; border-color: #2563eb; }
.confirm-btn {
  background: #2563eb; color: #fff; border: none; padding: 0.8rem; cursor: pointer;
  border-radius: 0.9rem; font-weight: 600; font-size: 0.95rem; margin-top: 0.4rem;
  transition: background 0.15s;
}
.confirm-btn:hover { background: #1d4fd1; }

.status { margin-top: 1rem; font-size: 0.9rem; font-weight: 600; }
.status.success { color: #15803d; }
.status.error { color: #dc2626; }

@media (max-width: 720px) {
  .search-card { flex-direction: column; }
  .divider { display: none; }
  .booking-grid { grid-template-columns: 1fr; }
}
</style>
