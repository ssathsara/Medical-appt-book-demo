import { computed, reactive } from 'vue';

const state = reactive({
  token: localStorage.getItem('auth_token'),
  user: JSON.parse(localStorage.getItem('auth_user') || 'null'),
});

export const isAuthenticated = computed(() => !!state.token);
export const currentUser = computed(() => state.user);
export const roles = computed(() => state.user?.roles ?? []);
export const mustChangePassword = computed(() => !!state.user?.must_change_password);

export function hasRole(role) {
  return roles.value.includes(role);
}

export function setSession(token, user) {
  state.token = token;
  state.user = user;
  localStorage.setItem('auth_token', token);
  localStorage.setItem('auth_user', JSON.stringify(user));
}

export function updateUser(user) {
  state.user = user;
  localStorage.setItem('auth_user', JSON.stringify(user));
}

export function clearSession() {
  state.token = null;
  state.user = null;
  localStorage.removeItem('auth_token');
  localStorage.removeItem('auth_user');
}

export function getToken() {
  return state.token;
}

export default state;
