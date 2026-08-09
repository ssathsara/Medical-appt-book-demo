<script setup>
import { onMounted, ref } from 'vue';
import { api, ApiError } from '../utils/api';

const emit = defineEmits(['registered', 'login', 'back']);

const firstName = ref('');
const lastName = ref('');
const dateOfBirth = ref('');
const locationId = ref('');
const phone = ref('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const showPassword = ref(false);
const submitting = ref(false);
const error = ref(null);
const fieldErrors = ref({});
const locations = ref([]);

onMounted(async () => {
  try {
    const data = await api.get('/locations');
    locations.value = Object.entries(data ?? {}).map(([id, name]) => ({ id, name }));
  } catch {
    locations.value = [];
  }
});

async function submit() {
  error.value = null;
  fieldErrors.value = {};
  submitting.value = true;

  try {
    const data = await api.post('/register', {
      first_name: firstName.value,
      last_name: lastName.value,
      date_of_birth: dateOfBirth.value,
      location_id: locationId.value,
      phone: phone.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    });
    emit('registered', data);
  } catch (err) {
    if (err instanceof ApiError) {
      fieldErrors.value = err.errors ?? {};
      error.value = err.errors ? null : err.message;
    } else {
      error.value = 'Something went wrong. Please try again.';
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="login-page">
    <button type="button" class="close-btn" aria-label="Back" @click="$emit('back')">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M18 6L6 18M6 6l12 12" />
      </svg>
    </button>

    <div class="login-card">
      <aside class="login-side">
        <div class="brand">
          <span class="brand-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
              <path d="M12 21s-6.7-4.35-9.3-8.2C1 10.1 1.6 6.9 4.2 5.3c2.2-1.4 4.9-.8 6.4 1.1L12 8l1.4-1.6c1.5-1.9 4.2-2.5 6.4-1.1 2.6 1.6 3.2 4.8 1.5 7.5C18.7 16.65 12 21 12 21z"/>
            </svg>
          </span>
          <span class="brand-name">Clinic</span>
        </div>

        <div class="side-copy">
          <h1>Create your account.<br />Book care in minutes.</h1>
          <p>Join thousands of patients booking trusted care near them.</p>
        </div>

        <p class="side-footer">TRUSTED BY CLINICS EVERYWHERE</p>
      </aside>

      <section class="login-form-panel">
        <h2>Sign Up</h2>

        <form @submit.prevent="submit">
          <div class="field-row">
            <label class="field">
              <input v-model="firstName" type="text" placeholder="First name *" required autocomplete="given-name" />
            </label>
            <label class="field">
              <input v-model="lastName" type="text" placeholder="Last name *" required autocomplete="family-name" />
            </label>
          </div>
          <p v-if="fieldErrors.first_name" class="field-error">{{ fieldErrors.first_name[0] }}</p>
          <p v-if="fieldErrors.last_name" class="field-error">{{ fieldErrors.last_name[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="4" width="18" height="18" rx="2" />
              <path d="M16 2v4M8 2v4M3 10h18" />
            </svg>
            <input v-model="dateOfBirth" type="date" placeholder="Date of birth *" required autocomplete="bday" />
          </label>
          <p v-if="fieldErrors.date_of_birth" class="field-error">{{ fieldErrors.date_of_birth[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 21s-7-6.5-7-11a7 7 0 1 1 14 0c0 4.5-7 11-7 11z" />
              <circle cx="12" cy="10" r="2.5" />
            </svg>
            <select v-model="locationId" required>
              <option value="" disabled>Location *</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
            </select>
          </label>
          <p v-if="fieldErrors.location_id" class="field-error">{{ fieldErrors.location_id[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.68 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.32 1.85.55 2.81.68A2 2 0 0 1 22 16.92z" />
            </svg>
            <input v-model="phone" type="tel" placeholder="Contact number *" required autocomplete="tel" />
          </label>
          <p v-if="fieldErrors.phone" class="field-error">{{ fieldErrors.phone[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" />
            </svg>
            <input v-model="email" type="email" placeholder="Email address *" required autocomplete="email" />
          </label>
          <p v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="4" y="10" width="16" height="10" rx="2" />
              <path d="M8 10V7a4 4 0 1 1 8 0v3" />
            </svg>
            <input
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Password *"
              required
              autocomplete="new-password"
            />
            <button type="button" class="toggle-visibility" @click="showPassword = !showPassword" aria-label="Toggle password visibility">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </label>
          <p v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password[0] }}</p>

          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="4" y="10" width="16" height="10" rx="2" />
              <path d="M8 10V7a4 4 0 1 1 8 0v3" />
            </svg>
            <input
              v-model="passwordConfirmation"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Confirm password *"
              required
              autocomplete="new-password"
            />
          </label>

          <p v-if="error" class="error">{{ error }}</p>

          <button type="submit" class="submit-btn" :disabled="submitting">
            {{ submitting ? 'Creating account…' : 'Sign Up' }}
          </button>
        </form>

        <p class="signup-line">Already have an account? <a href="#" class="link" @click.prevent="$emit('login')">Sign in</a></p>

        <p class="legal">
          By continuing, you agree to the <a href="#" class="link">Terms of Use</a>,
          <a href="#" class="link">Privacy Policy</a> and <a href="#" class="link">Collection Notice</a>.
        </p>
      </section>
    </div>
  </div>
</template>

<style scoped>
* { box-sizing: border-box; }
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #eaf1ff;
  font-family: system-ui, sans-serif;
  padding: 2rem 1rem;
  position: relative;
}

.close-btn {
  position: absolute;
  top: 1.5rem;
  right: 1.5rem;
  width: 38px;
  height: 38px;
  border-radius: 999px;
  border: 1px solid #d7e2fb;
  background: #fff;
  color: #4b5563;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.close-btn:hover {
  background: #f3f6fd;
}

.login-card {
  display: flex;
  width: 100%;
  max-width: 960px;
  min-height: 560px;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 20px 50px rgba(76, 55, 150, 0.15);
}

.login-side {
  flex: 1 1 45%;
  background: linear-gradient(160deg, #3b82f6, #2563eb);
  color: #fff;
  padding: 2.5rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  position: relative;
}
.brand { display: flex; align-items: center; gap: 0.5rem; }
.brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.18);
}
.brand-name { font-weight: 700; font-size: 1.1rem; }

.side-copy h1 { font-size: 1.6rem; line-height: 1.3; margin: 0 0 0.75rem; }
.side-copy p { margin: 0; opacity: 0.9; font-size: 0.95rem; }

.side-footer { font-size: 0.75rem; letter-spacing: 0.05em; opacity: 0.75; margin: 0; }

.login-form-panel {
  flex: 1 1 55%;
  background: #fff;
  padding: 2.5rem 3rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
  overflow-y: auto;
  max-height: 90vh;
}
.login-form-panel h2 { margin: 0 0 1.5rem; font-size: 1.6rem; }

.field-row {
  display: flex;
  gap: 0.75rem;
}
.field-row .field { flex: 1; }

.field {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  border: 1px solid #e5e7eb;
  border-radius: 999px;
  padding: 0.75rem 1.1rem;
  margin-bottom: 1rem;
  color: #6b7280;
}
.field-icon { flex-shrink: 0; }
.field input,
.field select {
  border: none;
  outline: none;
  flex: 1;
  font-size: 0.95rem;
  color: #1f2937;
  background: transparent;
  width: 100%;
}
.toggle-visibility { background: none; border: none; color: #9ca3af; cursor: pointer; display: flex; }

.link { color: #2563eb; text-decoration: none; }
.link:hover { text-decoration: underline; }

.error { color: #dc2626; font-size: 0.88rem; margin: -0.5rem 0 1rem; }
.field-error { color: #dc2626; font-size: 0.8rem; margin: -0.75rem 0 0.75rem; padding-left: 1.1rem; }

.submit-btn {
  width: 100%;
  background: #2563eb;
  color: #fff;
  border: none;
  border-radius: 999px;
  padding: 0.85rem;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
}
.submit-btn:disabled { opacity: 0.7; cursor: default; }

.signup-line { text-align: center; margin: 1.25rem 0 0; font-size: 0.9rem; color: #4b5563; }
.legal { text-align: center; font-size: 0.78rem; color: #9ca3af; margin: 1.5rem 0 0; line-height: 1.5; }

@media (max-width: 720px) {
  .login-card { flex-direction: column; }
  .login-side { padding: 2rem; }
  .field-row { flex-direction: column; gap: 0; }
}
</style>
