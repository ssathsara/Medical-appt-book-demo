import { reactive } from 'vue';

const state = reactive({
  showLogin: false,
  showSignup: false,
});

export function openLogin() {
  state.showLogin = true;
  state.showSignup = false;
}

export function closeLogin() {
  state.showLogin = false;
}

export function openSignup() {
  state.showSignup = true;
  state.showLogin = false;
}

export function closeSignup() {
  state.showSignup = false;
}

export default state;
