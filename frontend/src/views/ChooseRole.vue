<script setup>
import { useRoute, useRouter } from "vue-router";
import { onMounted, ref } from "vue";
import AuthShell from "./auth/AuthShell.vue";
import RolePicker from "./auth/RolePicker.vue";

const router = useRouter();
const route = useRoute();

// Links such as /chooserole?role=shop_owner preselect the matching card.
const selectedRole = ref(route.query.role === "shop_owner" ? "shop_owner" : "customer");

const continueToRegister = () => {
  localStorage.setItem("selectedRole", selectedRole.value);
  router.push(`/register?role=${selectedRole.value}`);
};

onMounted(async () => {
  // Auto-redirect if user is already logged in
  const token = localStorage.getItem('auth_token') || localStorage.getItem('token');
  if (token) {
    try {
      const raw = localStorage.getItem('user');
      const user = raw ? JSON.parse(raw) : null;
      const role = user?.role || '';
      if (role === 'admin') {
        router.push('/admin');
        return;
      } else if (role === 'shop_owner') {
        router.push('/dashboard');
        return;
      } else {
        router.push('/view_shop');
        return;
      }
    } catch {
      // Invalid user data in storage, fall through to role selection
    }
  }

});
</script>

<template>
  <AuthShell>
    <div class="auth-progress">
      <p class="auth-progress__label">{{ $t('authStepOf', { current: 1, total: 2 }) }}</p>
      <div class="auth-progress__bar" aria-hidden="true">
        <span class="is-done"></span>
        <span></span>
      </div>
    </div>

    <header class="auth-head">
      <h1 class="auth-title">{{ $t('authWhoAreYou') }}</h1>
      <p class="auth-subtitle">{{ $t('authWhoAreYouDesc') }}</p>
    </header>

    <RolePicker v-model="selectedRole" name="chooserole-role" />

    <button type="button" class="auth-btn auth-btn--primary auth-btn--block" @click="continueToRegister">
      <span>{{ $t('authContinue') }}</span>
      <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </button>

    <p class="auth-switch">
      {{ $t('haveAccount') }}
      <RouterLink to="/login" class="auth-link">{{ $t('authSignInAction') }}</RouterLink>
    </p>
  </AuthShell>
</template>
