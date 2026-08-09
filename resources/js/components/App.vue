<script setup>
import { computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import Login from './Login.vue';
import Signup from './Signup.vue';
import NavBar from './NavBar.vue';
import { api } from '../utils/api';
import authState, { clearSession, currentUser, hasRole, isAuthenticated, setSession, updateUser } from '../utils/auth';
import uiState, { closeLogin, closeSignup, openLogin, openSignup } from '../utils/ui';

const router = useRouter();

function onAuthenticated({ token, user }) {
  setSession(token, user);
  closeLogin();
  closeSignup();

  if (user.must_change_password) {
    router.push('/change-password');
  } else if (hasRole('global_admin')) {
    router.push('/admin');
  }
}

async function logout() {
  try {
    await api.post('/logout');
  } catch {
    // token already invalid, fall through to local cleanup
  }
  clearSession();
  router.push('/');
}

onMounted(async () => {
  if (!authState.token) return;

  try {
    const user = await api.get('/me');
    updateUser(user);
  } catch {
    clearSession();
  }
});

const userInitial = computed(() => currentUser.value?.name?.trim()?.[0]?.toUpperCase() ?? '?');
</script>

<template>
  <Login v-if="uiState.showLogin" @authenticated="onAuthenticated" @back="closeLogin" @signup="openSignup" />

  <Signup v-else-if="uiState.showSignup" @registered="onAuthenticated" @back="closeSignup" @login="openLogin" />

  <div v-else class="page">
    <NavBar
      :user-initial="userInitial"
      :is-authenticated="isAuthenticated"
      :is-global-admin="hasRole('global_admin')"
      @login-click="openLogin"
      @logout-click="logout"
    />

    <router-view />
  </div>
</template>

<style scoped>
.page {
  min-height: 100vh;
  background: #f4f7fc;
  font-family: system-ui, sans-serif;
  color: #111827;
}
</style>
