<script setup>
import { ref } from 'vue';

const emit = defineEmits(['authenticated', 'back']);

const email = ref('');
const password = ref('');
const remember = ref(false);
const showPassword = ref(false);
const submitting = ref(false);
const error = ref(null);

async function submit() {
  error.value = null;
  submitting.value = true;

  try {
    const res = await fetch('/api/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ email: email.value, password: password.value }),
    });

    const data = await res.json();

    if (!res.ok) {
      error.value = data.errors?.email?.[0] ?? data.message ?? 'Could not sign in.';
      return;
    }

    emit('authenticated', data);
  } catch {
    error.value = 'Something went wrong. Please try again.';
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="login-page">
    <button type="button" class="close-btn" aria-label="Back to search" @click="$emit('back')">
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
          <h1>Your health, understood.<br />Care, simplified.</h1>
          <p>Trusted care, booked in minutes, across clinics near you.</p>
        </div>

        <p class="side-footer">TRUSTED BY CLINICS EVERYWHERE</p>
      </aside>

      <section class="login-form-panel">
        <h2>Sign In</h2>

        <form @submit.prevent="submit">
          <label class="field">
            <svg class="field-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" />
            </svg>
            <input v-model="email" type="email" placeholder="Email address *" required autocomplete="username" />
          </label>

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
              autocomplete="current-password"
            />
            <button type="button" class="toggle-visibility" @click="showPassword = !showPassword" aria-label="Toggle password visibility">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </label>

          <div class="row">
            <label class="remember">
              <input type="checkbox" v-model="remember" />
              Remember me
            </label>
            <a href="#" class="link">Forgot password?</a>
          </div>

          <p v-if="error" class="error">{{ error }}</p>

          <button type="submit" class="submit-btn" :disabled="submitting">
            {{ submitting ? 'Signing in…' : 'Sign In' }}
          </button>
        </form>

        <p class="signup-line">Don't have an account? <a href="#" class="link">Sign up for free</a></p>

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
  padding: 3rem 3rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.login-form-panel h2 { margin: 0 0 1.5rem; font-size: 1.6rem; }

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
.field input {
  border: none;
  outline: none;
  flex: 1;
  font-size: 0.95rem;
  color: #1f2937;
}
.toggle-visibility { background: none; border: none; color: #9ca3af; cursor: pointer; display: flex; }

.row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; font-size: 0.9rem; }
.remember { display: flex; align-items: center; gap: 0.4rem; color: #374151; }
.link { color: #2563eb; text-decoration: none; }
.link:hover { text-decoration: underline; }

.error { color: #dc2626; font-size: 0.88rem; margin: -0.5rem 0 1rem; }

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
}
</style>
