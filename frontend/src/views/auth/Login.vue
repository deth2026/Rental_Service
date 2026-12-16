<template>
  <AuthShell>
    <header class="auth-head">
      <h1 class="auth-title">{{ $t('authWelcomeBack') }}</h1>
      <p class="auth-subtitle">{{ $t('authSignInSubtitle') }}</p>
    </header>

    <form class="auth-form" @submit.prevent="handleLogin" novalidate>
      <div v-if="finishingBooking" class="auth-alert auth-alert--info">
        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
        <span>{{ $t('authFinishBooking') }}</span>
      </div>
      <div aria-live="assertive">
        <div v-if="generalError" class="auth-alert auth-alert--error" role="alert">
          <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
          <span>{{ generalError }}</span>
        </div>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="login-email">{{ $t('emailAddress') }}</label>
        <div class="auth-input" :class="{ 'has-error': errors.email }">
          <i class="fa-solid fa-envelope auth-input__icon" aria-hidden="true"></i>
          <input
            id="login-email"
            type="email"
            inputmode="email"
            autocomplete="email"
            placeholder="name@example.com"
            v-model="form.email"
            :aria-invalid="errors.email ? 'true' : 'false'"
            aria-describedby="login-email-error"
            required
          />
        </div>
        <div id="login-email-error" aria-live="polite">
          <p v-if="errors.email" class="auth-field__error">{{ errors.email }}</p>
        </div>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="login-password">{{ $t('password') }}</label>
        <div class="auth-input" :class="{ 'has-error': errors.password }">
          <i class="fa-solid fa-lock auth-input__icon" aria-hidden="true"></i>
          <input
            id="login-password"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="current-password"
            :placeholder="$t('loginPasswordPlaceholder')"
            v-model="form.password"
            :aria-invalid="errors.password ? 'true' : 'false'"
            aria-describedby="login-password-error"
            required
          />
          <button
            type="button"
            class="auth-input__toggle"
            :aria-label="showPassword ? $t('hidePassword') : $t('showPassword')"
            :aria-pressed="showPassword ? 'true' : 'false'"
            @click="showPassword = !showPassword"
          >
            <i :class="['fa-solid', showPassword ? 'fa-eye-slash' : 'fa-eye']" aria-hidden="true"></i>
          </button>
        </div>
        <div id="login-password-error" aria-live="polite">
          <p v-if="errors.password" class="auth-field__error">{{ errors.password }}</p>
        </div>
      </div>

      <label class="auth-check">
        <input type="checkbox" v-model="form.remember" />
        <span>{{ $t('rememberMe') }}</span>
      </label>

      <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" :disabled="isLoading" :aria-busy="isLoading ? 'true' : 'false'">
        <span v-if="isLoading" class="auth-spinner" aria-hidden="true"></span>
        <span>{{ isLoading ? $t('authSigningIn') : $t('authSignInAction') }}</span>
      </button>
    </form>

    <p class="auth-switch">
      {{ $t('authNewHere') }}
      <RouterLink :to="registerLink" class="auth-link">{{ $t('authCreateAccountLink') }}</RouterLink>
    </p>

    <p class="auth-terms">{{ $t('terms') }}</p>
  </AuthShell>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useI18n } from "vue-i18n";
import { loginUser } from "../../services/auth";
import AuthShell from "./AuthShell.vue";

const { t } = useI18n();

const router = useRouter();
const route = useRoute();
const isLoading = ref(false);
const errors = ref({});
const showPassword = ref(false);
const generalError = ref("");

const form = reactive({
  email: "",
  password: "",
  remember: false,
});

// Only follow internal paths ("/x"), never protocol-relative or absolute URLs.
const safeRedirect = () => {
  const raw = Array.isArray(route.query.redirect) ? route.query.redirect[0] : route.query.redirect;
  const value = typeof raw === "string" ? raw : "";
  if (!value.startsWith("/") || value.startsWith("//") || value.startsWith("/\\")) return "";
  if (value.startsWith("/login") || value.startsWith("/register")) return "";
  return value;
};

// A visitor sent here to finish a booking keeps that destination if they sign up instead.
const registerLink = computed(() => {
  const redirect = safeRedirect();
  return redirect ? { path: "/register", query: { role: "customer", redirect } } : "/register";
});

const finishingBooking = computed(() => safeRedirect().startsWith("/booking"));

const homeForRole = (role) => {
  if (role === "admin") return "/admin";
  if (role === "shop_owner") return "/dashboard";
  return "/view_shop";
};

const friendlyLoginError = (error) => {
  const status = error?.response?.status;
  const responseData = error?.response?.data;
  if (!error?.response) {
    return t("errorNetwork");
  }
  if (status === 403) {
    return responseData?.message || t("accountSuspended");
  }
  if (status >= 500) {
    return t("errorServer");
  }
  if (status === 429) {
    return t("errorTooManyAttempts");
  }
  const firstField = responseData?.errors ? Object.keys(responseData.errors)[0] : null;
  const fieldMessage = firstField
    ? Array.isArray(responseData.errors[firstField])
      ? responseData.errors[firstField][0]
      : responseData.errors[firstField]
    : "";
  return fieldMessage || responseData?.message || t("invalidEmailOrPassword");
};

const handleLogin = async () => {
  errors.value = {};
  generalError.value = "";

  const nextErrors = {};
  if (!form.email) nextErrors.email = t("emailRequired");
  if (!form.password) nextErrors.password = t("passwordRequired");
  if (Object.keys(nextErrors).length) {
    errors.value = nextErrors;
    return;
  }

  isLoading.value = true;

  try {
    const data = await loginUser({
      email: form.email.trim(),
      password: form.password,
    });

    const token = data?.token || data?.access_token;
    const user = data?.user || data?.data?.user;

    if (!token) {
      generalError.value = t("errorServer");
      return;
    }

    // Return to the page that asked for login (the router guard still checks the role).
    router.push(safeRedirect() || homeForRole(user?.role));
  } catch (error) {
    generalError.value = friendlyLoginError(error);
  } finally {
    isLoading.value = false;
  }
};
</script>
