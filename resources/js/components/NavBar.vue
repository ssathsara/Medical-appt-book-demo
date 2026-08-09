<script setup>
import { ref } from 'vue';

defineProps({
  userInitial: { type: String, default: 'J' },
  isAuthenticated: { type: Boolean, default: false },
  isGlobalAdmin: { type: Boolean, default: false },
});

defineEmits(['login-click', 'logout-click']);

const navItems = ['Home', 'Appointments', 'Health', 'Messages', 'Records', 'Family', 'Care Team', 'Help'];
const activeItem = ref('Home');
const location = ref('Melbourne');
</script>

<template>
  <header class="navbar">
    <div class="navbar-inner">
      <a class="brand" href="/">
        <span class="brand-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
            <path d="M12 21s-6.7-4.35-9.3-8.2C1 10.1 1.6 6.9 4.2 5.3c2.2-1.4 4.9-.8 6.4 1.1L12 8l1.4-1.6c1.5-1.9 4.2-2.5 6.4-1.1 2.6 1.6 3.2 4.8 1.5 7.5C18.7 16.65 12 21 12 21z"/>
          </svg>
        </span>
        <span class="brand-name">Clinic</span>
      </a>

      <nav class="nav-links" aria-label="Primary" v-if="isAuthenticated">
        <a
          v-for="item in navItems"
          :key="item"
          href="#"
          class="nav-link"
          :class="{ active: activeItem === item }"
          @click.prevent="activeItem = item"
        >
          {{ item }}
        </a>
      </nav>

      <div class="navbar-actions">
        <template v-if="isAuthenticated">
          <router-link v-if="isGlobalAdmin" to="/admin" class="admin-link">Admin</router-link>

          <button type="button" class="location-picker">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 21s-7-6.5-7-11.5A7 7 0 0 1 19 9.5C19 14.5 12 21 12 21z" />
              <circle cx="12" cy="9.5" r="2.5" />
            </svg>
            <span>{{ location }}</span>
            <svg class="chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <button type="button" class="voicebot-btn">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
              <path d="M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z" />
              <path d="M19 11a1 1 0 1 0-2 0 5 5 0 0 1-10 0 1 1 0 1 0-2 0 7 7 0 0 0 6 6.93V20H9a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2h-2v-2.07A7 7 0 0 0 19 11z" />
            </svg>
            <span>AI Voicebot</span>
          </button>

          <button type="button" class="icon-btn" aria-label="Notifications">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
              <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg>
          </button>
        </template>

        <template v-if="isAuthenticated">
          <button type="button" class="avatar-btn" aria-label="Account menu">
            {{ userInitial }}
          </button>
          <button type="button" class="logout-btn" @click="$emit('logout-click')">
            Log out
          </button>
        </template>
        <button type="button" class="login-btn" v-else @click="$emit('login-click')">
          Log in
        </button>
      </div>
    </div>
  </header>
</template>

<style scoped>
.navbar {
  border-bottom: 1px solid #e5e7eb;
  background: #fff;
  font-family: system-ui, sans-serif;
}
.navbar-inner {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0.75rem 1.5rem;
  display: flex;
  align-items: center;
  gap: 2rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  text-decoration: none;
  color: #1f2937;
  flex-shrink: 0;
}
.brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #2563eb;
  color: #fff;
}
.brand-name {
  font-weight: 700;
  font-size: 1.15rem;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  flex: 1;
  flex-wrap: wrap;
}
.nav-link {
  color: #4b5563;
  text-decoration: none;
  font-size: 0.95rem;
}
.nav-link:hover {
  color: #1f2937;
}
.nav-link.active {
  color: #2563eb;
  font-weight: 600;
}

.navbar-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-shrink: 0;
  margin-left: auto;
}

.location-picker,
.voicebot-btn,
.icon-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  border: 1px solid #e5e7eb;
  background: #fff;
  border-radius: 999px;
  padding: 0.4rem 0.8rem;
  font-size: 0.85rem;
  color: #374151;
  cursor: pointer;
}
.location-picker .chevron { margin-left: 0.1rem; opacity: 0.6; }

.voicebot-btn {
  border-color: #dbe8fe;
  background: #eaf1ff;
  color: #2563eb;
  font-weight: 600;
}

.icon-btn {
  padding: 0.5rem;
  border-radius: 999px;
}

.avatar-btn {
  width: 34px;
  height: 34px;
  border-radius: 999px;
  border: none;
  background: #dbe8fe;
  color: #2563eb;
  font-weight: 600;
  cursor: pointer;
}

.login-btn {
  border: none;
  background: #2563eb;
  color: #fff;
  font-weight: 600;
  font-size: 0.9rem;
  border-radius: 999px;
  padding: 0.5rem 1.2rem;
  cursor: pointer;
}
.login-btn:hover {
  background: #1d4ed8;
}

.admin-link {
  border: 1px solid #dbe8fe;
  background: #eaf1ff;
  color: #2563eb;
  font-weight: 600;
  font-size: 0.85rem;
  text-decoration: none;
  border-radius: 999px;
  padding: 0.4rem 0.9rem;
}

.logout-btn {
  border: 1px solid #e5e7eb;
  background: #fff;
  color: #374151;
  font-weight: 600;
  font-size: 0.85rem;
  border-radius: 999px;
  padding: 0.45rem 0.9rem;
  cursor: pointer;
}
.logout-btn:hover {
  background: #f3f4f6;
}
</style>
