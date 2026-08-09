<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import Login from './Login.vue';
import NavBar from './NavBar.vue';

// --- auth state ---
const authToken = ref(localStorage.getItem('auth_token'));
const currentUser = ref(null);
const showLogin = ref(false);

function onAuthenticated({ token, user }) {
  authToken.value = token;
  currentUser.value = user;
  showLogin.value = false;
  localStorage.setItem('auth_token', token);
}

// --- search state ---
const clinicTypes = ref([]);
const services = ref({}); // { id: name }
const locations = ref({}); // { id: name }
const search = ref({ location_id: '', type: '', service: '' });
const clinics = ref([]);
const searching = ref(false);
const searched = ref(false);
const showAllTypes = ref(false);

const visibleTypes = computed(() =>
    showAllTypes.value ? clinicTypes.value : clinicTypes.value.slice(0, 6)
);

// --- booking flow state ---
const selectedClinic = ref(null);
const doctors = ref([]);
const selectedDoctorId = ref(null);
const date = ref(new Date().toISOString().slice(0, 10));
const slots = ref([]);
const loadingSlots = ref(false);
const booking = ref({ name: '', email: '', phone: '', slot: null });
const status = ref(null); // { type: 'success' | 'error', message: string }

const selectedDoctor = computed(() =>
    doctors.value.find((d) => d.id === selectedDoctorId.value) ?? null
);

const userInitial = computed(() => currentUser.value?.name?.trim()?.[0]?.toUpperCase() ?? '?');

async function loadFilters() {
    const [typesRes, servicesRes, locationsRes] = await Promise.all([
        fetch('/api/clinic-types'),
        fetch('/api/services'),
        fetch('/api/locations'),
    ]);
    clinicTypes.value = await typesRes.json();
    services.value = await servicesRes.json();
    locations.value = await locationsRes.json();
}

async function searchClinics() {
    searching.value = true;
    searched.value = true;

    const params = new URLSearchParams();
    if (search.value.location_id) params.set('location_id', search.value.location_id);
    if (search.value.type) params.set('type', search.value.type);
    if (search.value.service) params.set('service', search.value.service);

    const res = await fetch(`/api/clinics?${params.toString()}`);
    clinics.value = await res.json();
    searching.value = false;
}

function searchByType(type) {
    search.value.type = search.value.type === type ? '' : type;
    searchClinics();
}

async function selectClinic(clinic) {
    selectedClinic.value = clinic;
    selectedDoctorId.value = null;
    status.value = null;

    const res = await fetch(`/api/doctors?clinic_id=${clinic.id}`);
    doctors.value = await res.json();
    if (doctors.value.length) {
        selectedDoctorId.value = doctors.value[0].id;
    }
}

function backToSearch() {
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

    const res = await fetch(
        `/api/doctors/${selectedDoctorId.value}/availability?date=${date.value}`
    );
    const data = await res.json();
    slots.value = data.slots;
    loadingSlots.value = false;
}

async function book() {
    status.value = null;

    const res = await fetch('/api/appointments', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
            doctor_id: selectedDoctorId.value,
            patient_name: booking.value.name,
            patient_email: booking.value.email,
            patient_phone: booking.value.phone,
            starts_at: booking.value.slot,
        }),
    });

    if (res.status === 201) {
        status.value = { type: 'success', message: 'Appointment booked!' };
        booking.value = { name: '', email: '', phone: '', slot: null };
        await loadSlots();
    } else {
        const data = await res.json();
        status.value = { type: 'error', message: data.message ?? 'Could not book that slot.' };
    }
}

function formatTime(iso) {
    return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

onMounted(() => {
    loadFilters();
    searchClinics();
});
watch([selectedDoctorId, date], loadSlots);
</script>

<template>
  <Login v-if="showLogin" @authenticated="onAuthenticated" @back="showLogin = false" />

  <div v-else class="page">
    <NavBar
      :user-initial="userInitial"
      :is-authenticated="!!authToken"
      @login-click="showLogin = true"
    />

    <main v-if="!selectedClinic" class="wrap">
      <section class="hero">
        <div class="hero-glow" aria-hidden="true"></div>
        <span class="eyebrow">AI-assisted bookings · Trusted clinics</span>
        <h1>Your health, <span class="accent">understood.</span><br />Care, simplified.</h1>
        <p class="subtitle">Search clinics by service, location or type — and book in minutes.</p>

        <form class="search-card" @submit.prevent="searchClinics">
          <label class="search-field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M8 3v3M16 3v3" /></svg>
            <span class="field-text">
              <span class="field-label">Clinic type</span>
              <select v-model="search.type">
                <option value="">Any type</option>
                <option v-for="t in clinicTypes" :key="t" :value="t">{{ t }}</option>
              </select>
            </span>
          </label>

          <span class="divider"></span>

          <label class="search-field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 3h6l1 4h4l-1 4-3 1 3 8H5l3-8-3-1-1-4h4l1-4z"/></svg>
            <span class="field-text">
              <span class="field-label">Service</span>
              <select v-model="search.service">
                <option value="">Any service</option>
                <option v-for="(name, id) in services" :key="id" :value="name">{{ name }}</option>
              </select>
            </span>
          </label>

          <span class="divider"></span>

          <label class="search-field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-6.5-7-11.5A7 7 0 0 1 19 9.5C19 14.5 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
            <span class="field-text">
              <span class="field-label">Location</span>
              <select v-model="search.location_id">
                <option value="">Any location</option>
                <option v-for="(name, id) in locations" :key="id" :value="id">{{ name }}</option>
              </select>
            </span>
          </label>

          <button type="submit" class="search-btn" aria-label="Search">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
          </button>
        </form>
      </section>

      <section class="popular">
        <h2>Popular clinic types</h2>
        <div class="chip-row">
          <button
            v-for="t in visibleTypes"
            :key="t"
            class="chip"
            :class="{ active: search.type === t }"
            @click="searchByType(t)"
          >
            {{ t }}
          </button>
          <button
            v-if="!showAllTypes && clinicTypes.length > visibleTypes.length"
            class="chip chip-more"
            @click="showAllTypes = true"
          >
            Load more
          </button>
        </div>
      </section>

      <section class="results">
        <div class="results-header" v-if="!searching && clinics.length">
          <h2>{{ clinics.length }} clinic{{ clinics.length === 1 ? '' : 's' }} found</h2>
        </div>

        <div v-if="searching" class="skeleton-list">
          <div class="skeleton-card" v-for="n in 3" :key="n"></div>
        </div>

        <div v-else-if="searched && !clinics.length" class="empty-state">
          <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
          <p>No clinics match your search. Try a different location or type.</p>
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

      <section class="features">
        <div class="feature">
          <span class="feature-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
          </span>
          <div>
            <h4>Search by need</h4>
            <p>Filter by service, location or clinic type.</p>
          </div>
        </div>
        <div class="feature">
          <span class="feature-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 3" /></svg>
          </span>
          <div>
            <h4>Live availability</h4>
            <p>See real open slots for each doctor.</p>
          </div>
        </div>
        <div class="feature">
          <span class="feature-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="10" rx="2" /><path d="M8 10V7a4 4 0 1 1 8 0v3" /></svg>
          </span>
          <div>
            <h4>Secure booking</h4>
            <p>Your details are only used to confirm your visit.</p>
          </div>
        </div>
      </section>
    </main>

    <main v-else class="wrap">
      <div class="booking-panel">
        <button class="back-btn" @click="backToSearch">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
          Back to search
        </button>

        <div class="booking-header">
          <div class="clinic-avatar large">{{ selectedClinic.name.charAt(0) }}</div>
          <div>
            <h2>{{ selectedClinic.name }}</h2>
            <p class="clinic-meta">
              <span class="type-pill">{{ selectedClinic.type }}</span>
              <span class="dot">·</span>
              <span>{{ selectedClinic.location }}</span>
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
            <input type="date" v-model="date" />
          </label>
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
  </div>
</template>

<style scoped>
* { box-sizing: border-box; }

.page {
  min-height: 100vh;
  background: #f4f7fc;
  font-family: system-ui, sans-serif;
  color: #111827;
}

.wrap { max-width: 900px; margin: 0 auto; padding: 3rem 1.5rem 3.5rem; }

/* ---------- Hero ---------- */
.hero { position: relative; text-align: center; margin-bottom: 2.5rem; }
.hero-glow {
  position: absolute;
  top: -140px; left: 50%; transform: translateX(-50%);
  width: 480px; height: 320px;
  background: radial-gradient(closest-side, rgba(37, 99, 235, 0.16), rgba(37, 99, 235, 0));
  pointer-events: none; z-index: 0;
}
.eyebrow {
  position: relative; z-index: 1;
  display: inline-block; background: #eaf1ff; color: #2563eb;
  border-radius: 999px; padding: 0.35rem 0.9rem; font-size: 0.8rem; font-weight: 600;
  margin-bottom: 1rem;
}
.hero h1 { position: relative; z-index: 1; font-size: 2.6rem; line-height: 1.2; margin: 0 0 0.6rem; letter-spacing: -0.01em; }
.accent { color: #2563eb; }
.subtitle { position: relative; z-index: 1; color: #667085; margin: 0 0 2rem; font-size: 1.05rem; }

.search-card {
  position: relative; z-index: 1;
  display: flex;
  align-items: stretch;
  background: #fff;
  border-radius: 1.25rem;
  box-shadow: 0 20px 40px rgba(17, 24, 39, 0.08);
  padding: 0.5rem;
  gap: 0.25rem;
  text-align: left;
}
.search-field { flex: 1; display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 1rem; border-radius: 0.9rem; transition: background 0.15s; }
.search-field:hover { background: #f7f9fc; }
.field-icon { color: #2563eb; flex-shrink: 0; }
.field-text { display: flex; flex-direction: column; gap: 0.1rem; flex: 1; min-width: 0; }
.field-label { font-size: 0.72rem; color: #9aa3b2; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
.search-field select, .search-field input {
  border: none; padding: 0; font-size: 0.95rem; background: transparent; color: #111827; width: 100%;
}
.search-field select:focus, .search-field input:focus { outline: none; }
.divider { width: 1px; background: #edeff3; margin: 0.4rem 0; flex-shrink: 0; }
.search-btn {
  border: none; background: #2563eb; color: #fff; width: 3.1rem; border-radius: 0.9rem;
  cursor: pointer; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
  transition: background 0.15s;
}
.search-btn:hover { background: #1d4fd1; }

/* ---------- Popular chips ---------- */
.popular { margin-bottom: 2.25rem; }
.popular h2 { font-size: 1rem; color: #374151; margin: 0 0 0.85rem; font-weight: 600; }
.chip-row { display: flex; flex-wrap: wrap; gap: 0.6rem; }
.chip {
  border: 1px solid #e5e9f0; background: #fff; border-radius: 0.85rem;
  padding: 0.6rem 1.1rem; cursor: pointer; font-size: 0.9rem; color: #374151;
  transition: all 0.15s;
}
.chip:hover { border-color: #2563eb; color: #2563eb; }
.chip.active { background: #2563eb; color: #fff; border-color: #2563eb; }
.chip-more { color: #2563eb; border-style: dashed; }

/* ---------- Results ---------- */
.results { margin-bottom: 2.75rem; }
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

/* ---------- Feature strip ---------- */
.features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.feature { display: flex; gap: 0.85rem; align-items: flex-start; background: #fff; border: 1px solid #eceef5; border-radius: 1rem; padding: 1.1rem; }
.feature-icon {
  flex-shrink: 0; width: 2.25rem; height: 2.25rem; border-radius: 0.65rem;
  background: #eaf1ff; color: #2563eb; display: flex; align-items: center; justify-content: center;
}
.feature h4 { margin: 0 0 0.2rem; font-size: 0.95rem; }
.feature p { margin: 0; font-size: 0.82rem; color: #777; }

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

@media (max-width: 640px) {
  .search-card { flex-direction: column; }
  .divider { display: none; }
  .features { grid-template-columns: 1fr; }
  .booking-grid { grid-template-columns: 1fr; }
}
</style>
