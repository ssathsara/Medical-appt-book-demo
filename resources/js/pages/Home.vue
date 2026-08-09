<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { typeIcon } from '../utils/typeIcons';
import { useClinicFilters } from '../composables/useClinicFilters';
import { openLogin } from '../utils/ui';

const router = useRouter();
const { clinicTypes, services, locations, loadFilters } = useClinicFilters();

// --- booking mode tabs ---
const bookingTab = ref('manual'); // 'manual' | 'ai'

// --- search state ---
const search = ref({ location_id: '', type: '', service: '', when: '' });
const showAllTypes = ref(false);

// --- AI smart booking state ---
const aiQuery = ref('');

function submitAiQuery() {
    if (!aiQuery.value.trim()) return;
    router.push({ name: 'search', query: { ai_query: aiQuery.value } });
}

const visibleTypes = computed(() =>
    showAllTypes.value ? clinicTypes.value : clinicTypes.value.slice(0, 6)
);

function goToSearch() {
    const query = {};
    if (search.value.location_id) query.location_id = search.value.location_id;
    if (search.value.type) query.type = search.value.type;
    if (search.value.service) query.service = search.value.service;
    if (search.value.when) query.when = search.value.when;

    router.push({ name: 'search', query });
}

function searchByType(type) {
    router.push({ name: 'search', query: { type } });
}

onMounted(loadFilters);
</script>

<template>
  <main class="wrap">
    <section class="hero">
      <div class="hero-glow" aria-hidden="true"></div>

      <div class="booking-tabs">
        <button
          type="button"
          class="tab-btn"
          :class="{ active: bookingTab === 'manual' }"
          @click="bookingTab = 'manual'"
        >
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M8 3v3M16 3v3" /></svg>
          Manual Booking
        </button>
        <button
          type="button"
          class="tab-btn"
          :class="{ active: bookingTab === 'ai' }"
          @click="bookingTab = 'ai'"
        >
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17l6-6 4 4 8-8" /><path d="M15 7h6v6" /></svg>
          AI Smart Booking
        </button>
      </div>

      <div class="booking-mode-panel">
        <template v-if="bookingTab === 'manual'">
          <h1>What can we help you with today?</h1>
          <p class="subtitle">e.g. Headache, Fever, Flu vaccine, back pain</p>

          <form class="search-card" @submit.prevent="goToSearch">
            <label class="search-field">
              <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 3h6l1 4h4l-1 4-3 1 3 8H5l3-8-3-1-1-4h4l1-4z"/></svg>
              <span class="field-text">
                <span class="field-label">Type of care</span>
                <select v-model="search.type">
                  <option value="">Headache, Fever, Flu vaccine, etc</option>
                  <option v-for="t in clinicTypes" :key="t" :value="t">{{ t }}</option>
                </select>
              </span>
            </label>

            <span class="divider"></span>

            <label class="search-field">
              <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-6.5-7-11.5A7 7 0 0 1 19 9.5C19 14.5 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
              <span class="field-text">
                <span class="field-label">Location</span>
                <select v-model="search.location_id">
                  <option value="">Suburb or postcode</option>
                  <option v-for="(name, id) in locations" :key="id" :value="id">{{ name }}</option>
                </select>
              </span>
            </label>

            <span class="divider"></span>

            <label class="search-field">
              <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 3" /></svg>
              <span class="field-text">
                <span class="field-label">When</span>
                <select v-model="search.when">
                  <option value="">Any time</option>
                  <option value="today">Today</option>
                  <option value="tomorrow">Tomorrow</option>
                  <option value="week">This week</option>
                </select>
              </span>
            </label>

            <button type="submit" class="search-btn" aria-label="Search">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg>
            </button>
          </form>
        </template>

        <template v-else>
          <h1>Tell us what's going on</h1>
          <p class="subtitle">Describe your symptoms in your own words and we'll suggest the right care.</p>

          <form class="ai-card" @submit.prevent="submitAiQuery">
            <textarea
              v-model="aiQuery"
              rows="3"
              placeholder="e.g. I've had a fever and sore throat since yesterday…"
            ></textarea>
            <button type="submit" class="ai-submit-btn">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13" /><path d="M22 2l-7 20-4-9-9-4 20-7z" /></svg>
              Ask
            </button>
          </form>
        </template>
      </div>
    </section>

    <section class="popular" v-if="bookingTab === 'manual'">
      <h2>Popular right now</h2>
      <div class="type-grid">
        <button
          v-for="t in visibleTypes"
          :key="t"
          type="button"
          class="type-card"
          @click="searchByType(t)"
        >
          <span class="type-card-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" v-html="typeIcon(t)"></svg>
          </span>
          <span class="type-card-label">{{ t }}</span>
        </button>
        <button
          v-if="!showAllTypes && clinicTypes.length > visibleTypes.length"
          type="button"
          class="type-card type-card-more"
          @click="showAllTypes = true"
        >
          <span class="type-card-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="5" cy="12" r="1.3" /><circle cx="12" cy="12" r="1.3" /><circle cx="19" cy="12" r="1.3" /></svg>
          </span>
          <span class="type-card-label">Load more</span>
        </button>
      </div>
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
          <p>See real open slots for each doctor, by date and time.</p>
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

    <footer class="staff-footer">
      <p>Doctor or clinic staff? <a href="#" class="staff-login-link" @click.prevent="openLogin">Log in here</a></p>
    </footer>
  </main>
</template>

<style scoped>
* { box-sizing: border-box; }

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
.hero h1 { position: relative; z-index: 1; font-size: 2.6rem; line-height: 1.2; margin: 0 0 0.6rem; letter-spacing: -0.01em; }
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

/* ---------- Booking mode tabs ---------- */
.booking-tabs {
  position: relative; z-index: 1;
  display: inline-flex; gap: 0.35rem;
  background: #fff; border: 1px solid #edeff3; border-radius: 0.9rem;
  padding: 0.3rem; margin-bottom: 1.75rem;
}
.tab-btn {
  display: inline-flex; align-items: center; gap: 0.45rem;
  border: none; background: transparent; color: #667085;
  border-radius: 0.65rem; padding: 0.5rem 0.9rem; font-size: 0.9rem; font-weight: 600;
  cursor: pointer; transition: all 0.15s;
}
.tab-btn:hover { color: #2563eb; }
.tab-btn.active { background: #eaf1ff; color: #2563eb; }

.booking-mode-panel { position: relative; z-index: 1; }

.ai-card {
  display: flex; align-items: flex-end; gap: 0.6rem;
  background: #fff; border-radius: 1.25rem; box-shadow: 0 20px 40px rgba(17, 24, 39, 0.08);
  padding: 0.9rem; text-align: left;
}
.ai-card textarea {
  flex: 1; border: none; resize: none; font-family: inherit; font-size: 0.95rem;
  color: #111827; padding: 0.4rem 0.6rem; background: transparent;
}
.ai-card textarea:focus { outline: none; }
.ai-submit-btn {
  flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.4rem;
  border: none; background: #2563eb; color: #fff; border-radius: 0.9rem;
  padding: 0.7rem 1.1rem; font-size: 0.9rem; font-weight: 600; cursor: pointer;
  transition: background 0.15s;
}
.ai-submit-btn:hover { background: #1d4fd1; }

/* ---------- Popular clinic types ---------- */
.popular { margin-bottom: 2.25rem; }
.popular h2 { font-size: 1rem; color: #374151; margin: 0 0 0.85rem; font-weight: 600; }

.type-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 0.75rem;
}
.type-card {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 0.55rem;
  border: 1px solid #e5e9f0; background: #fff; border-radius: 1rem;
  padding: 1.1rem 0.75rem; cursor: pointer;
  font-size: 0.85rem; font-weight: 600; color: #374151;
  transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s, color 0.15s;
}
.type-card:hover {
  border-color: #2563eb; color: #2563eb;
  box-shadow: 0 10px 22px rgba(17, 24, 39, 0.07);
  transform: translateY(-2px);
}
.type-card-icon {
  display: flex; align-items: center; justify-content: center;
  width: 2.5rem; height: 2.5rem; border-radius: 0.75rem;
  background: #eaf1ff; color: #2563eb;
  transition: background 0.15s, color 0.15s;
}
.type-card:hover .type-card-icon { background: #2563eb; color: #fff; }
.type-card-label { text-align: center; line-height: 1.2; }
.type-card-more { border-style: dashed; color: #2563eb; }
.type-card-more .type-card-icon { background: #fff; border: 1px dashed #2563eb; }

/* ---------- Feature strip ---------- */
.features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.feature { display: flex; gap: 0.85rem; align-items: flex-start; background: #fff; border: 1px solid #eceef5; border-radius: 1rem; padding: 1.1rem; }
.feature-icon {
  flex-shrink: 0; width: 2.25rem; height: 2.25rem; border-radius: 0.65rem;
  background: #eaf1ff; color: #2563eb; display: flex; align-items: center; justify-content: center;
}
.feature h4 { margin: 0 0 0.2rem; font-size: 0.95rem; }
.feature p { margin: 0; font-size: 0.82rem; color: #777; }

/* ---------- Staff footer ---------- */
.staff-footer { margin-top: 2.5rem; text-align: center; font-size: 0.85rem; color: #9aa3b2; }
.staff-login-link { color: #2563eb; font-weight: 600; text-decoration: none; }
.staff-login-link:hover { text-decoration: underline; }

@media (max-width: 640px) {
  .search-card { flex-direction: column; }
  .divider { display: none; }
  .features { grid-template-columns: 1fr; }
}
</style>
