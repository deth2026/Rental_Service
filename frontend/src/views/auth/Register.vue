<template>
  <div class="auth-container" style="min-height: 100vh">
    <!-- LEFT SIDE -->
    <div class="left">
      <div class="overlay">
         <div class="logo">
           <Logo src="/Images/logo-removebg.png" size="lg" :showTagline="false" />
         </div>

        <div class="left-content">
          <div class="hero-badge">              <span class="hero-badge-dot"></span>
            {{ $t('appTagline') }}
          </div>
          <h1>{{ $t('startYourJourney') }}<br /><span class="journey-highlight">{{ $t('inMinutes') }}</span></h1>
          <p>{{ $t('authHeroDesc') }}</p>
        </div>

        <div class="review-card">
          <p class="review-text">
            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
            {{ $t('authValueTitle') }}
          </p>
          <div class="review-user">
            <span>{{ $t('authValueDesc') }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT SIDE --> 
  <div class="right">

      <!-- Floating decorative elements for right side -->
      <div class="right-decor">
        <div class="decor-circle circle-1"></div>
        <div class="decor-circle circle-2"></div>
        <div class="decor-circle circle-3"></div>
        <div class="decor-dot dot-1"></div>
        <div class="decor-dot dot-2"></div>
        <div class="decor-dot dot-3"></div>
        <div class="decor-dot dot-4"></div>
      </div>
      <div class="form-box">
        <div class="form-header">
          <h2>{{ $t('createAccount') }}</h2>
          <p class="subtitle">{{ $t('registerDescription') }}</p>
        </div>

        <!-- Selected Role Display -->
        <div class="selected-role" v-if="selectedRole">
          <span class="role-label">{{ $t('selectedRole') }}:</span>
          <span class="role-badge" :data-role="selectedRole">{{
            selectedRole === "shop_owner" ? $t('shopOwner') : $t('customer')
          }}</span>
          <button type="button" @click="changeRole" class="change-role-btn">{{ $t('changeRole') }}</button>
        </div>

        <!-- Success Message -->
        <div class="message-block success" v-if="successMessage">
          <span class="message-icon">✓</span>
          <span class="message-text">{{ successMessage }}</span>
        </div>

        <!-- Error Message -->
        <div
          class="message-block error"
          v-if="Object.keys(errors).length > 0 && !successMessage"
        >
          <span class="message-icon">✗</span>
          <span class="message-text">{{ $t('pleaseFixErrorsBelowToContinue') }}</span>
        </div>

        <form @submit.prevent="handleRegister" novalidate>
          <div class="form-group">
            <label><span class="required-star">*</span> {{ $t('fullName') }}</label>
            <input
              type="text"
              :placeholder="$t('fullName')"
              v-model="form.fullName"
              :class="{ error: errors.fullName }"
              required
            />
            <span class="error-text" v-if="errors.fullName">{{
              errors.fullName
            }}</span>
          </div>

          <div class="form-group">
            <label><span class="required-star">*</span> {{ $t('emailAddress') }}</label>
            <input
              type="email"
              placeholder="name@example.com"
              v-model="form.email"
              :class="{ error: errors.email }"
              required
            />
            <span class="error-text" v-if="errors.email">{{
              errors.email
            }}</span>
          </div>

          <div class="form-group">
            <label><span class="required-star">*</span> {{ $t('phoneNumber') }}</label>
            <input
              type="tel"
              placeholder="+855 12 345 678"
              v-model="form.phone"
              :class="{ error: errors.phone }"
              required
            />
            <span class="error-text" v-if="errors.phone">{{
              errors.phone
            }}</span>
          </div>

          <div class="row">
            <div class="form-group">
              <label><span class="required-star">*</span> {{ $t('password') }}</label>
              <div class="password-input-wrapper">
                <input
                  :type="showPassword ? 'text' : 'password'"
                  placeholder="••••••••"
                  v-model="form.password"
                  :class="{ error: errors.password }"
                  autocomplete="new-password"
                  required
                />
                <button
                  type="button"
                  class="toggle-password"
                  :aria-label="showPassword ? $t('hidePassword') : $t('showPassword')"
                  @click="showPassword = !showPassword"
                >
                  <svg
                    v-if="showPassword"
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path
                      d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                    ></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg
                    v-else
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path
                      d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                    ></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                </button>
              </div>
              <span class="error-text" v-if="errors.password">{{
                errors.password
              }}</span>
              <span v-else class="password-hint">{{ $t('min8CharsUppercaseLowercaseNumberSpecialCharacter') }}</span>
            </div>
            <div class="form-group">
              <label><span class="required-star">*</span> {{ $t('confirmPassword') }}</label>
              <div class="password-input-wrapper">
                <input
                  :type="showConfirmPassword ? 'text' : 'password'"
                  placeholder="••••••••"
                  v-model="form.confirmPassword"
                  :class="{ error: errors.confirmPassword }"
                  required
                />
                <button
                  type="button"
                  class="toggle-password"
                  :aria-label="showConfirmPassword ? $t('hidePassword') : $t('showPassword')"
                  @click="showConfirmPassword = !showConfirmPassword"
                >
                  <svg
                    v-if="showConfirmPassword"
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path
                      d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                    ></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg
                    v-else
                    xmlns="http://www.w3.org/2000/svg"
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path
                      d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                    ></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                </button>
              </div>
              <span class="error-text" v-if="errors.confirmPassword">{{
                errors.confirmPassword
              }}</span>
            </div>
          </div>

          <button type="submit" class="login-btn" :disabled="isLoading">
            <span v-if="!isLoading">{{ $t('register') }}</span>
            <span v-else>{{ $t('register') }}...</span>
          </button>
        </form>

        <div class="register-prompt">
          <span>{{ $t('haveAccount') }}</span>
          <router-link to="/login" class="register-link">{{ $t('loginLink') }}</router-link>
        </div>

        <p class="terms">
          {{ $t('termsRegister') }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { API_BASE } from '@/services/apiBase'
import { reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { useI18n } from "vue-i18n";
import { setSession } from "../../services/auth";
import { useToast } from "../../composables/useToast";
import "../../css/login.css";
import Logo from '@/components/Logo.vue'

const { t } = useI18n();

const router = useRouter();
const route = useRoute();
const toast = useToast();
const isLoading = ref(false);
const errors = ref({});
const successMessage = ref("");
const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Only customers and shop owners can sign up; anything else falls back to customer.
const requestedRole = String(route.query.role || "customer");
const selectedRole = ref(requestedRole === "shop_owner" ? "shop_owner" : "customer");

const form = reactive({
  fullName: "",
  email: "",
  phone: "",
  password: "",
  confirmPassword: "",
  role: selectedRole.value,
});

// Same rule as Settings → Change password: 8+ chars, upper & lower case, number, symbol.
const isStrongPassword = (value) =>
  value.length >= 8 &&
  /[A-Z]/.test(value) &&
  /[a-z]/.test(value) &&
  /[0-9]/.test(value) &&
  /[^A-Za-z0-9]/.test(value);

const validateForm = () => {
  const newErrors = {};

  if (!form.fullName.trim()) {
    newErrors.fullName = t("fullNameRequired");
  } else if (form.fullName.trim().length < 2) {
    newErrors.fullName = t("nameTooShort");
  }

  if (!form.email.trim()) {
    newErrors.email = t("emailRequired");
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
    newErrors.email = t("emailInvalid");
  }

  if (!form.phone.trim()) {
    newErrors.phone = t("phoneRequired");
  } else if (!/^\+?[\d\-()]{7,15}$/.test(form.phone.replace(/\s/g, ""))) {
    newErrors.phone = t("phoneInvalid");
  }

  if (!form.password) {
    newErrors.password = t("passwordRequired");
  } else if (!isStrongPassword(form.password)) {
    newErrors.password = t("passwordRuleError");
  }

  if (!form.confirmPassword) {
    newErrors.confirmPassword = t("confirmPasswordRequired");
  } else if (form.password !== form.confirmPassword) {
    newErrors.confirmPassword = t("passwordsDoNotMatch");
  }

  errors.value = newErrors;
  return Object.keys(newErrors).length === 0;
};

const handleRegister = async () => {
  if (!validateForm()) {
    return;
  }

  isLoading.value = true;
  successMessage.value = "";
  errors.value = {};

  try {
    const payload = {
      name: form.fullName.trim(),
      email: form.email.trim().toLowerCase(),
      phone: form.phone.trim(),
      password: form.password,
      password_confirmation: form.confirmPassword,
      role: selectedRole.value || 'customer',
    };

    const requestInit = {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(payload),
    };

    // Try /api/register first (points to AuthController)
    let response = await fetch(`${API_BASE}/register`, requestInit);

    // If 404, try /api/users/register as fallback
    if (response.status === 404) {
      response = await fetch(`${API_BASE}/users/register`, requestInit);
    }

    const data = await response.json().catch(() => ({}));

    if (response.ok) {
      // Store token & user from response so they're auto-logged in
      if (data.token) {
        setSession({ token: data.token, user: data.user });
      }

      form.fullName = "";
      form.email = "";
      form.phone = "";
      form.password = "";
      form.confirmPassword = "";

      toast.success(t("welcomeSignedIn"));

      const userRole = data.user?.role || selectedRole.value || 'customer';
      successMessage.value = t("registrationSuccessRedirecting");
      setTimeout(() => {
        if (userRole === 'admin') {
          router.push('/admin');
        } else if (userRole === 'shop_owner') {
          router.push('/dashboard');
        } else {
          router.push('/view_shop');
        }
      }, 1200);
    } else if (data.errors) {
      const newErrors = {};
      Object.keys(data.errors).forEach((field) => {
        newErrors[field === "name" ? "fullName" : field] =
          Array.isArray(data.errors[field])
            ? data.errors[field][0]
            : data.errors[field];
      });
      errors.value = newErrors;
    } else if (response.status >= 500) {
      errors.value = { email: t("errorServer") };
    } else {
      errors.value = { email: data.message || t("registrationFailed") };
    }
  } catch {
    errors.value = { email: t("errorNetwork") };
  } finally {
    isLoading.value = false;
  }
};

const changeRole = () => {
  router.push("/chooserole");
};
</script>

<style>
@import "../../css/register.css";
</style>
