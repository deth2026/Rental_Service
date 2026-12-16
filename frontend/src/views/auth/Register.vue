<template>
  <AuthShell>
    <div class="auth-progress">
      <p class="auth-progress__label">{{ $t('authStepOf', { current: step, total: 2 }) }}</p>
      <div class="auth-progress__bar" aria-hidden="true">
        <span class="is-done"></span>
        <span :class="{ 'is-done': step === 2 }"></span>
      </div>
    </div>

    <div v-if="finishingBooking" class="auth-alert auth-alert--info">
      <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
      <span>{{ $t('authFinishBooking') }}</span>
    </div>

    <!-- STEP 1: account type -->
    <template v-if="step === 1">
      <header class="auth-head">
        <h1 class="auth-title">{{ $t('authWhoAreYou') }}</h1>
        <p class="auth-subtitle">{{ $t('authWhoAreYouDesc') }}</p>
      </header>

      <RolePicker v-model="selectedRole" name="register-role" />

      <button type="button" class="auth-btn auth-btn--primary auth-btn--block" @click="goToDetails">
        <span>{{ $t('authContinue') }}</span>
        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </button>
    </template>

    <!-- STEP 2: details -->
    <template v-else>
      <header class="auth-head">
        <h1 class="auth-title">{{ $t('authYourDetails') }}</h1>
        <p class="auth-subtitle">
          {{ $t('authSigningUpAs', { role: roleLabel }) }}
          <button type="button" class="auth-link auth-link--button" @click="changeRole">{{ $t('changeRole') }}</button>
        </p>
      </header>

      <div aria-live="assertive">
        <div v-if="successMessage" class="auth-alert auth-alert--success" role="status">
          <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
          <span>{{ successMessage }}</span>
        </div>
        <div v-else-if="Object.keys(errors).length > 0" class="auth-alert auth-alert--error" role="alert">
          <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
          <span>
            {{ $t('pleaseFixErrorsBelowToContinue') }}
            <template v-for="(message, index) in otherErrors" :key="index"><br />{{ message }}</template>
          </span>
        </div>
      </div>

      <form class="auth-form" @submit.prevent="handleRegister" novalidate>
        <div class="auth-field">
          <label class="auth-label" for="reg-name">{{ $t('fullName') }}</label>
          <div class="auth-input" :class="{ 'has-error': errors.fullName }">
            <i class="fa-solid fa-user auth-input__icon" aria-hidden="true"></i>
            <input
              id="reg-name"
              ref="nameInput"
              type="text"
              autocomplete="name"
              :placeholder="$t('authNamePlaceholder')"
              v-model="form.fullName"
              :aria-invalid="errors.fullName ? 'true' : 'false'"
              aria-describedby="reg-name-error"
              required
            />
          </div>
          <div id="reg-name-error" aria-live="polite">
            <p v-if="errors.fullName" class="auth-field__error">{{ errors.fullName }}</p>
          </div>
        </div>

        <div class="auth-field">
          <label class="auth-label" for="reg-email">{{ $t('emailAddress') }}</label>
          <div class="auth-input" :class="{ 'has-error': errors.email }">
            <i class="fa-solid fa-envelope auth-input__icon" aria-hidden="true"></i>
            <input
              id="reg-email"
              type="email"
              inputmode="email"
              autocomplete="email"
              placeholder="name@example.com"
              v-model="form.email"
              :aria-invalid="errors.email ? 'true' : 'false'"
              aria-describedby="reg-email-error"
              required
            />
          </div>
          <div id="reg-email-error" aria-live="polite">
            <p v-if="errors.email" class="auth-field__error">{{ errors.email }}</p>
          </div>
        </div>

        <div class="auth-field">
          <label class="auth-label" for="reg-phone">{{ $t('phoneNumber') }}</label>
          <div class="auth-input" :class="{ 'has-error': errors.phone }">
            <i class="fa-solid fa-phone auth-input__icon" aria-hidden="true"></i>
            <input
              id="reg-phone"
              type="tel"
              inputmode="tel"
              autocomplete="tel"
              placeholder="+855 12 345 678"
              v-model="form.phone"
              :aria-invalid="errors.phone ? 'true' : 'false'"
              aria-describedby="reg-phone-hint reg-phone-error"
              required
            />
          </div>
          <p id="reg-phone-hint" class="auth-field__hint">{{ $t('authPhoneHint') }}</p>
          <div id="reg-phone-error" aria-live="polite">
            <p v-if="errors.phone" class="auth-field__error">{{ errors.phone }}</p>
          </div>
        </div>

        <div class="auth-field">
          <label class="auth-label" for="reg-password">{{ $t('password') }}</label>
          <div class="auth-input" :class="{ 'has-error': errors.password }">
            <i class="fa-solid fa-lock auth-input__icon" aria-hidden="true"></i>
            <input
              id="reg-password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="new-password"
              :placeholder="$t('authPasswordCreatePlaceholder')"
              v-model="form.password"
              :aria-invalid="errors.password ? 'true' : 'false'"
              aria-describedby="reg-password-rules reg-password-error"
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
          <div id="reg-password-rules" class="auth-rules">
            <p class="auth-rules__title">{{ $t('authPwChecklistLabel') }}</p>
            <ul class="auth-rules__list">
              <li v-for="rule in passwordChecks" :key="rule.key" :class="{ 'is-ok': rule.ok }">
                <i :class="['fa-solid', rule.ok ? 'fa-circle-check' : 'fa-circle']" aria-hidden="true"></i>
                <span>{{ rule.label }}</span>
              </li>
            </ul>
          </div>
          <div id="reg-password-error" aria-live="polite">
            <p v-if="errors.password" class="auth-field__error">{{ errors.password }}</p>
          </div>
        </div>

        <div class="auth-field">
          <label class="auth-label" for="reg-confirm">{{ $t('confirmPassword') }}</label>
          <div class="auth-input" :class="{ 'has-error': errors.confirmPassword }">
            <i class="fa-solid fa-lock auth-input__icon" aria-hidden="true"></i>
            <input
              id="reg-confirm"
              :type="showConfirmPassword ? 'text' : 'password'"
              autocomplete="new-password"
              :placeholder="$t('authConfirmPlaceholder')"
              v-model="form.confirmPassword"
              :aria-invalid="errors.confirmPassword ? 'true' : 'false'"
              aria-describedby="reg-confirm-status"
              required
            />
            <button
              type="button"
              class="auth-input__toggle"
              :aria-label="showConfirmPassword ? $t('hidePassword') : $t('showPassword')"
              :aria-pressed="showConfirmPassword ? 'true' : 'false'"
              @click="showConfirmPassword = !showConfirmPassword"
            >
              <i :class="['fa-solid', showConfirmPassword ? 'fa-eye-slash' : 'fa-eye']" aria-hidden="true"></i>
            </button>
          </div>
          <div id="reg-confirm-status" aria-live="polite">
            <p v-if="errors.confirmPassword" class="auth-field__error">{{ errors.confirmPassword }}</p>
            <p v-else-if="passwordsMatch" class="auth-field__ok">
              <i class="fa-solid fa-check" aria-hidden="true"></i> {{ $t('authPasswordsMatch') }}
            </p>
          </div>
        </div>

        <div class="auth-actions">
          <button type="button" class="auth-btn auth-btn--ghost" :disabled="isLoading" @click="changeRole">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>{{ $t('back') }}</span>
          </button>
          <button type="submit" class="auth-btn auth-btn--primary auth-btn--grow" :disabled="isLoading" :aria-busy="isLoading ? 'true' : 'false'">
            <span v-if="isLoading" class="auth-spinner" aria-hidden="true"></span>
            <span>{{ isLoading ? $t('authCreatingAccount') : $t('authCreateAccountBtn') }}</span>
          </button>
        </div>
      </form>
    </template>

    <p class="auth-switch">
      {{ $t('haveAccount') }}
      <RouterLink to="/login" class="auth-link">{{ $t('authSignInAction') }}</RouterLink>
    </p>

    <p class="auth-terms">{{ $t('termsRegister') }}</p>
  </AuthShell>
</template>

<script setup>
import { API_BASE } from '@/services/apiBase'
import { computed, nextTick, reactive, ref } from "vue";
import { useRouter, useRoute } from "vue-router";
import { useI18n } from "vue-i18n";
import { setSession } from "../../services/auth";
import { useToast } from "../../composables/useToast";
import AuthShell from "./AuthShell.vue";
import RolePicker from "./RolePicker.vue";

const { t } = useI18n();

const router = useRouter();
const route = useRoute();
const toast = useToast();
const isLoading = ref(false);
const errors = ref({});
const successMessage = ref("");
const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Return to where the visitor was (e.g. the booking they started); internal paths only.
const safeRedirect = () => {
  const raw = Array.isArray(route.query.redirect) ? route.query.redirect[0] : route.query.redirect;
  const value = typeof raw === "string" ? raw : "";
  if (!value.startsWith("/") || value.startsWith("//") || value.startsWith("/\\")) return "";
  if (value.startsWith("/login") || value.startsWith("/register")) return "";
  return value;
};

const finishingBooking = computed(() => safeRedirect().startsWith("/booking"));

// Only customers and shop owners can sign up; anything else falls back to customer.
const requestedRole = String(route.query.role || "");
const hasRoleFromLink = requestedRole === "customer" || requestedRole === "shop_owner";
const selectedRole = ref(requestedRole === "shop_owner" ? "shop_owner" : "customer");

// Step 1: choose the account type. Step 2: personal details.
// Links that already carry ?role= (e.g. from /chooserole) open straight on step 2.
const step = ref(hasRoleFromLink ? 2 : 1);
const nameInput = ref(null);

const roleLabel = computed(() =>
  selectedRole.value === "shop_owner" ? t("shopOwner") : t("customer")
);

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

// Live checklist shown under the password field.
const passwordChecks = computed(() => {
  const value = form.password;
  return [
    { key: "length", label: t("authPwRuleLength"), ok: value.length >= 8 },
    { key: "case", label: t("authPwRuleCase"), ok: /[A-Z]/.test(value) && /[a-z]/.test(value) },
    { key: "number", label: t("authPwRuleNumber"), ok: /[0-9]/.test(value) },
    { key: "symbol", label: t("authPwRuleSymbol"), ok: /[^A-Za-z0-9]/.test(value) },
  ];
});

const passwordsMatch = computed(
  () => form.confirmPassword.length > 0 && form.password === form.confirmPassword
);

// Server errors for fields that have no input on this form (e.g. role).
const FIELD_KEYS = ["fullName", "email", "phone", "password", "confirmPassword"];
const otherErrors = computed(() =>
  Object.entries(errors.value)
    .filter(([key]) => !FIELD_KEYS.includes(key))
    .map(([, message]) => message)
);

const goToDetails = async () => {
  form.role = selectedRole.value;
  step.value = 2;
  await nextTick();
  nameInput.value?.focus();
};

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
          router.push(safeRedirect() || '/view_shop');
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
  errors.value = {};
  step.value = 1;
};
</script>
