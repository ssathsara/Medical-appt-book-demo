<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { api, ApiError } from '../utils/api';
import { updateUser } from '../utils/auth';

const router = useRouter();

const currentPassword = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const submitting = ref(false);
const error = ref(null);

async function submit() {
  error.value = null;
  submitting.value = true;

  try {
    const user = await api.post('/change-password', {
      current_password: currentPassword.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    });

    updateUser(user);
    router.push('/');
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = Object.values(err.errors ?? {})[0]?.[0] ?? err.message;
    } else {
      error.value = 'Something went wrong. Please try again.';
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="wrap">
    <form class="card" @submit.prevent="submit">
      <h1>Set a new password</h1>
      <p class="hint">This is your first login. Please set a new password to continue.</p>

      <label class="field">
        <span>Current (temporary) password</span>
        <input v-model="currentPassword" type="password" required autocomplete="current-password" />
      </label>

      <label class="field">
        <span>New password</span>
        <input v-model="password" type="password" required autocomplete="new-password" minlength="8" />
      </label>

      <label class="field">
        <span>Confirm new password</span>
        <input v-model="passwordConfirmation" type="password" required autocomplete="new-password" minlength="8" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <button type="submit" class="submit-btn" :disabled="submitting">
        {{ submitting ? 'Saving…' : 'Save password' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.wrap {
  min-height: calc(100vh - 70px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
}
.card {
  width: 100%;
  max-width: 420px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  padding: 2rem;
}
h1 { margin: 0 0 0.4rem; font-size: 1.3rem; }
.hint { margin: 0 0 1.5rem; color: #6b7280; font-size: 0.9rem; }
.field { display: block; margin-bottom: 1rem; font-size: 0.85rem; color: #374151; }
.field span { display: block; margin-bottom: 0.3rem; font-weight: 600; }
.field input {
  width: 100%;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 0.65rem 0.85rem;
  font-size: 0.95rem;
  box-sizing: border-box;
}
.error { color: #dc2626; font-size: 0.85rem; margin: -0.4rem 0 1rem; }
.submit-btn {
  width: 100%;
  background: #2563eb;
  color: #fff;
  border: none;
  border-radius: 999px;
  padding: 0.75rem;
  font-weight: 600;
  cursor: pointer;
}
.submit-btn:disabled { opacity: 0.7; cursor: default; }
</style>
