<template>
  <div class="auth-shell">
    <!-- Brand panel: full height on desktop, compact header on mobile -->
    <aside class="auth-brand">
      <!-- Real photo (Unsplash, free licence) behind a blue tint -->
      <img
        class="auth-brand__photo"
        src="https://images.unsplash.com/photo-1771171441738-8601b994a89e?auto=format&fit=crop&w=1400&q=75"
        alt=""
        aria-hidden="true"
      />
      <span class="auth-brand__tint" aria-hidden="true"></span>

      <div class="auth-brand__inner">
        <RouterLink to="/" class="auth-logo" :aria-label="$t('appName')">
          <img src="/Images/logo-removebg.png" alt="" class="auth-logo__img" width="500" height="500" />
        </RouterLink>

        <div class="auth-brand__copy">
          <p class="auth-brand__title">{{ $t('authBrandHeadline') }}</p>
          <p class="auth-brand__text">{{ $t('authHeroDesc') }}</p>
          <p class="auth-brand__mobile-line">{{ $t('authMobileTagline') }}</p>
        </div>

        <ul class="auth-benefits">
          <li class="auth-benefit">
            <span class="auth-benefit__icon" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
            <span class="auth-benefit__body">
              <strong>{{ $t('authBenefitVerified') }}</strong>
              <span>{{ $t('authBenefitVerifiedDesc') }}</span>
            </span>
          </li>
          <li class="auth-benefit">
            <span class="auth-benefit__icon" aria-hidden="true"><i class="fa-solid fa-qrcode"></i></span>
            <span class="auth-benefit__body">
              <strong>{{ $t('authBenefitPay') }}</strong>
              <span>{{ $t('authBenefitPayDesc') }}</span>
            </span>
          </li>
          <li class="auth-benefit">
            <span class="auth-benefit__icon" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
            <span class="auth-benefit__body">
              <strong>{{ $t('authBenefitPrice') }}</strong>
              <span>{{ $t('authBenefitPriceDesc') }}</span>
            </span>
          </li>
        </ul>
      </div>
    </aside>

    <!-- Top bar: back link (left) + language switcher (right) -->
    <div class="auth-topbar">
      <button type="button" class="auth-back" @click="goBack">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        <span>{{ $t('back') }}</span>
      </button>
      <LanguageSwitcher />
    </div>

    <main class="auth-main">
      <div class="auth-card">
        <slot />
      </div>
    </main>
  </div>
</template>

<script setup>
import { useRouter } from "vue-router";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";
import "../../css/login.css";

const router = useRouter();

// Go back inside the app when possible, otherwise to the landing page.
const goBack = () => {
  if (window.history.state && window.history.state.back) {
    router.back();
    return;
  }
  router.push("/");
};
</script>
