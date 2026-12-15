<template>
  <main class="home-page">
    <!-- Top navigation -->
    <header class="top-nav">
      <RouterLink to="/" class="brand-container" :aria-label="$t('appName')">
        <img src="/Images/logo-removebg.png" alt="" class="brand-logo-img" />
        <span class="brand-text">
          <span class="brand-name">Chong <span>Choul</span></span>
          <span class="brand-tagline">{{ $t('appTagline') }}</span>
        </span>
      </RouterLink>

      <nav class="nav-auth" :aria-label="$t('homeMainNav')">
        <LanguageSwitcher />
        <RouterLink class="link-login" to="/login">{{ $t('signIn') }}</RouterLink>
        <RouterLink class="btn-signup" to="/chooserole">{{ $t('signUp') }}</RouterLink>
      </nav>
    </header>

    <!-- Hero -->
    <section class="hero" aria-labelledby="home-hero-title">
      <div class="hero-shape" aria-hidden="true"></div>
      <div class="hero-inner">
        <h1 id="home-hero-title">{{ $t('homeHeroTitle') }}</h1>
        <p class="hero-subtitle">{{ $t('homeHeroSub') }}</p>

        <form class="hero-search" role="search" @submit.prevent="findVehicles">
          <label class="hero-search-field" for="home-province">
            <span class="hero-search-label">{{ $t('homeSearchLabel') }}</span>
            <span class="hero-search-control">
              <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
              <select id="home-province" v-model="searchProvince">
                <option value="">{{ $t('allProvincesOption') }}</option>
                <option v-for="name in provinceOptions" :key="name" :value="name">{{ name }}</option>
              </select>
              <i class="fa-solid fa-chevron-down hero-search-caret" aria-hidden="true"></i>
            </span>
          </label>
          <button type="submit" class="hero-search-btn">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            {{ $t('homeFindVehicles') }}
          </button>
        </form>

        <div class="hero-secondary">
          <RouterLink class="hero-owner-link" :to="ownerRegisterPath">
            <i class="fa-solid fa-store" aria-hidden="true"></i>
            {{ $t('homeListShopBtn') }}
          </RouterLink>
        </div>

        <ul class="trust-row">
          <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>{{ $t('homeTrustVerified') }}</li>
          <li><i class="fa-solid fa-qrcode" aria-hidden="true"></i>{{ $t('homeTrustPay') }}</li>
          <li><i class="fa-solid fa-tag" aria-hidden="true"></i>{{ $t('homeTrustPrices') }}</li>
        </ul>

        <ul v-if="heroStats.length" class="hero-stats" :aria-label="$t('homeStatsLabel')">
          <li v-for="stat in heroStats" :key="stat.key">
            <i :class="stat.icon" aria-hidden="true"></i>
            {{ stat.label }}
          </li>
        </ul>
      </div>
    </section>

    <!-- Categories -->
    <section class="section" aria-labelledby="home-categories-title">
      <div class="section-head">
        <h2 id="home-categories-title">{{ $t('homeCategoriesTitle') }}</h2>
        <p>{{ $t('homeCategoriesSub') }}</p>
      </div>

      <div class="category-grid">
        <RouterLink
          v-for="item in categories"
          :key="item.key"
          to="/view_shop"
          class="category-card"
        >
          <span class="category-icon" aria-hidden="true"><i :class="item.icon"></i></span>
          <span class="category-text">
            <span class="category-name">{{ item.title }}</span>
            <span class="category-count">{{ isLoading ? '…' : item.availability }}</span>
          </span>
          <i class="fa-solid fa-arrow-right category-arrow" aria-hidden="true"></i>
        </RouterLink>
      </div>
    </section>

    <!-- Shops -->
    <section class="section" aria-labelledby="home-shops-title">
      <div class="section-head section-head--row">
        <div>
          <h2 id="home-shops-title">{{ $t('homeShopsTitle') }}</h2>
          <p>{{ $t('homeShopsSub') }}</p>
        </div>
        <RouterLink v-if="featuredShops.length" to="/view_shop" class="section-link">
          {{ $t('homeSeeAllShops') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </RouterLink>
      </div>

      <div v-if="isLoading" class="state-box" aria-live="polite">{{ $t('findingBranches') }}</div>
      <div v-else-if="error" class="state-box" role="alert">
        {{ error }}
        <button type="button" class="link-retry" @click="fetchData">{{ $t('retry') }}</button>
      </div>
      <div v-else-if="featuredShops.length === 0" class="state-box state-box--empty">
        <span class="state-icon" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
        <h3>{{ $t('homeNoShopsTitle') }}</h3>
        <p>{{ $t('homeNoShopsDesc') }}</p>
        <RouterLink :to="ownerRegisterPath" class="btn-outline">{{ $t('homeListShopBtn') }}</RouterLink>
      </div>

      <div v-else class="shops-grid">
        <RouterLink
          v-for="shop in featuredShops"
          :key="shop.id"
          :to="`/shop/${shop.id}/vehicles`"
          class="shop-card"
        >
          <div class="shop-card-image">
            <span class="shop-initial" aria-hidden="true">{{ shopInitial(shop) }}</span>
            <img
              v-if="getShopImage(shop)"
              :src="getShopImage(shop)"
              alt=""
              loading="lazy"
              @error="$event.target.style.display='none'"
            />
          </div>
          <div class="shop-card-body">
            <h3>{{ shop.name }}</h3>
            <p v-if="shop.address || shop.city?.name" class="shop-address">
              <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
              <span>{{ shop.address || shop.city?.name }}</span>
            </p>
            <div class="shop-card-footer">
              <span v-if="shopRating(shop)" class="shop-rating">
                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ shopRating(shop) }}
                <small v-if="shop.total_reviews">({{ shop.total_reviews }})</small>
              </span>
              <span class="shop-link">
                {{ $t('viewVehicles') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
              </span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Popular vehicles (only when there are some with photos) -->
    <section v-if="!isLoading && !error && trendingRides.length" class="section" aria-labelledby="home-rides-title">
      <div class="section-head">
        <h2 id="home-rides-title">{{ $t('homePopularTitle') }}</h2>
        <p>{{ $t('homePopularSub') }}</p>
      </div>

      <div class="ride-grid">
        <RouterLink
          v-for="vehicle in trendingRides"
          :key="vehicle.id"
          :to="`/vehicles/${vehicle.id}`"
          class="ride-card"
        >
          <img :src="getVehicleImage(vehicle) || PLACEHOLDER_IMAGE" :alt="vehicleName(vehicle)" loading="lazy" @error="onImageError" />
          <div class="ride-body">
            <h3>{{ vehicleName(vehicle) }}</h3>
            <p>{{ [vehicle.shop?.name || vehicle.type, vehicle.brand].filter(Boolean).join(' · ') }}</p>
            <div class="ride-bottom">
              <span class="price">${{ vehicle.price_per_day }} <small>{{ $t('perDayShort') }}</small></span>
              <span v-if="Number(vehicle.rating) > 0" class="rating">
                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ Number(vehicle.rating).toFixed(1) }}
              </span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- How it works -->
    <section class="steps-section" aria-labelledby="home-steps-title">
      <div class="steps-inner">
        <div class="section-head">
          <h2 id="home-steps-title">{{ $t('homeStepsTitle') }}</h2>
          <p>{{ $t('homeStepsSub') }}</p>
        </div>

        <ol class="steps">
          <li v-for="(step, idx) in steps" :key="step.title" class="step">
            <span class="step-icon" aria-hidden="true">
              <i :class="step.icon"></i>
              <span class="step-num">{{ idx + 1 }}</span>
            </span>
            <span class="visually-hidden">{{ $t('homeStepLabel', { n: idx + 1 }) }}</span>
            <h3>{{ step.title }}</h3>
            <p>{{ step.description }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Shop owner CTA -->
    <section class="owner-cta" aria-labelledby="home-owner-title">
      <div class="owner-cta-inner">
        <span class="owner-cta-icon" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
        <div class="owner-cta-text">
          <h2 id="home-owner-title">{{ $t('homeOwnerTitle') }}</h2>
          <p>{{ $t('homeOwnerDesc') }}</p>
        </div>
        <RouterLink :to="ownerRegisterPath" class="owner-cta-btn">
          {{ $t('homeOwnerBtn') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </RouterLink>
      </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
      <div class="footer-main">
        <div class="footer-brand">
          <div class="footer-brand-row">
            <img src="/Images/logo-removebg.png" alt="" class="footer-logo" />
            <span class="footer-name">Chong <span>Choul</span></span>
          </div>
          <p class="footer-desc">{{ $t('appDescription') }}</p>
        </div>

        <div class="footer-col">
          <h2 class="footer-heading">{{ $t('homeFooterExplore') }}</h2>
          <RouterLink class="footer-link" to="/">{{ $t('home') }}</RouterLink>
          <RouterLink class="footer-link" to="/view_shop">{{ $t('homeFindVehicles') }}</RouterLink>
          <RouterLink class="footer-link" to="/login">{{ $t('signIn') }}</RouterLink>
          <RouterLink class="footer-link" to="/chooserole">{{ $t('signUp') }}</RouterLink>
        </div>

        <div class="footer-col">
          <h2 class="footer-heading">{{ $t('homeFooterOwners') }}</h2>
          <RouterLink class="footer-link" :to="ownerRegisterPath">{{ $t('homeListShopBtn') }}</RouterLink>
          <span class="footer-text"><i class="fa-solid fa-car-side" aria-hidden="true"></i> {{ $t('cars') }}</span>
          <span class="footer-text"><i class="fa-solid fa-motorcycle" aria-hidden="true"></i> {{ $t('motorbikes') }}</span>
          <span class="footer-text"><i class="fa-solid fa-bicycle" aria-hidden="true"></i> {{ $t('bicycles') }}</span>
        </div>

        <div class="footer-col">
          <h2 class="footer-heading">{{ $t('language') }}</h2>
          <LanguageSwitcher variant="list" />
        </div>
      </div>

      <div class="footer-bottom">
        <span>{{ $t('footerCopyright') }}</span>
      </div>
    </footer>
  </main>
</template>

<script setup>
import { API_ORIGIN } from '@/services/apiBase'
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api, { vehicleApi, cityApi } from '@/services/api'
import '@/css/HomeView.css'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const { t } = useI18n()
const router = useRouter()

// Shop owners sign up through the role-aware register page.
const ownerRegisterPath = '/register?role=shop_owner'

const CAMBODIA_PROVINCES = [
  'Banteay Meanchey', 'Battambang', 'Kampong Cham', 'Kampong Chhnang', 'Kampong Speu',
  'Kampong Thom', 'Kampot', 'Kandal', 'Kep', 'Koh Kong', 'Kratie', 'Mondulkiri',
  'Oddar Meanchey', 'Pailin', 'Phnom Penh', 'Preah Sihanouk', 'Preah Vihear', 'Prey Veng',
  'Pursat', 'Ratanakiri', 'Siem Reap', 'Stung Treng', 'Svay Rieng', 'Takeo', 'Tboung Khmum'
]
const searchProvince = ref('')

const PLACEHOLDER_IMAGE =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="#f1f5f9"/><g fill="none" stroke="#94a3b8" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"><circle cx="130" cy="190" r="38"/><circle cx="270" cy="190" r="38"/><path d="M130 190l45-70h50l45 70M175 120h-25M225 120l20-25h25"/></g></svg>'
  )
const onImageError = (event) => {
  if (event?.target && event.target.src !== PLACEHOLDER_IMAGE) event.target.src = PLACEHOLDER_IMAGE
}
const vehicleName = (v) => v?.name || [v?.brand, v?.model].filter(Boolean).join(' ') || t('vehicle2')
const shopRating = (shop) => {
  const r = Number(shop?.average_rating ?? shop?.rating ?? 0)
  return r > 0 ? r.toFixed(1) : ''
}
const totalFromResponse = (res, list) => {
  const total = Number(res?.data?.meta?.total ?? res?.data?.total)
  return Number.isFinite(total) && total > 0 ? total : list.length
}
const shopTotal = ref(0)
const vehicleTotal = ref(0)

const shops = ref([])
const vehicles = ref([])
const cities = ref([])
const isLoading = ref(true)
const error = ref('')

// Resolve image URLs
const getPublicOrigin = () => {
  try {
    const origin = window.location.origin
    if (!origin.includes('127.0.0.1') && !origin.includes('localhost')) {
      return origin
    }
  } catch {
    // ignore
  }
  return null
}

// Images live on the backend, not on the frontend's host.
const getApiOrigin = () => API_ORIGIN

const resolveImageUrl = (url) => {
  if (!url) return null
  if (/^(https?:\/\/|data:|blob:)/i.test(url)) {
    const publicOrigin = getPublicOrigin()
    if (publicOrigin && /^https?:\/\/127\.0\.0\.1(:[0-9]+)?\//i.test(url)) {
      return url.replace(/^https?:\/\/[^\/]+/, API_ORIGIN || publicOrigin)
    }
    return url
  }
  const clean = String(url).replace(/^\/+/, '')
  return `${getApiOrigin()}/storage/${clean}`
}

const getShopImage = (shop) => {
  if (!shop) return ''
  return resolveImageUrl(shop.img_url_full || shop.img_url || shop.image || '')
}

const getVehicleImage = (v) => {
  if (!v) return ''
  const fromPhotos = Array.isArray(v.photo_urls) && v.photo_urls.length > 0 ? v.photo_urls[0] : null
  return resolveImageUrl(v.image_url_full || fromPhotos || v.image_url || '')
}

// Fetch real data
const fetchData = async () => {
  isLoading.value = true
  error.value = ''
  try {
    const [shopsRes, vehiclesRes, citiesRes] = await Promise.all([
      api.get('/shops', { params: { per_page: 500 } }),
      vehicleApi.getAll({ per_page: 500 }),
      cityApi.getAll()
    ])

    // Shops
    const shopsData = shopsRes.data?.data || shopsRes.data || []
    shops.value = Array.isArray(shopsData) ? shopsData.filter(s => s.status === 'active' || !s.status) : []
    shopTotal.value = shops.value.length

    // Vehicles
    const vehiclesData = vehiclesRes.data?.data || vehiclesRes.data || []
    vehicles.value = Array.isArray(vehiclesData) ? vehiclesData : []
    vehicleTotal.value = totalFromResponse(vehiclesRes, vehicles.value)

    // Cities
    const citiesData = citiesRes.data?.data || citiesRes.data || []
    cities.value = Array.isArray(citiesData) ? citiesData : []
  } catch (err) {
    error.value = err?.response ? t('homeLoadFailed') : t('errorNetwork')
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  fetchData()
})

// Hero stats — only real, non-zero numbers are shown.
const heroStats = computed(() => {
  if (isLoading.value || error.value) return []
  return [
    { key: 'vehicles', count: vehicleTotal.value, icon: 'fa-solid fa-motorcycle', label: t('vehicleCount', vehicleTotal.value) },
    { key: 'shops', count: shopTotal.value, icon: 'fa-solid fa-store', label: t('shopCountLabel', shopTotal.value) },
    { key: 'provinces', count: cities.value.length, icon: 'fa-solid fa-map-location-dot', label: t('provinceCountLabel', cities.value.length) }
  ].filter((stat) => stat.count > 0)
})

// Province choices for the hero search: the cities the API knows about,
// falling back to Cambodia's provinces before (or if) they load.
const provinceOptions = computed(() => {
  const fromApi = cities.value.map((c) => String(c?.name || '').trim()).filter(Boolean)
  const list = fromApi.length ? fromApi : CAMBODIA_PROVINCES
  return Array.from(new Set(list)).sort((a, b) => a.localeCompare(b))
})

const findVehicles = () => {
  const province = searchProvince.value
  router.push(province ? { path: '/view_shop', query: { province } } : '/view_shop')
}

const shopInitial = (shop) => String(shop?.name || '?').trim().charAt(0).toUpperCase()

// Vehicle counts by type for category cards
const carCount = computed(() =>
  vehicles.value.filter(v => {
    const t = (v.type || v.category || '').toLowerCase()
    return ['car', 'suv', 'sedan', 'truck', 'van'].some(k => t.includes(k))
  }).length
)
const motorbikeCount = computed(() =>
  vehicles.value.filter(v => {
    const t = (v.type || v.category || '').toLowerCase()
    return ['motorbike', 'motorcycle', 'moto', 'scooter', 'bike'].some(k => t.includes(k))
  }).length
)
const bicycleCount = computed(() =>
  vehicles.value.filter(v => {
    const t = (v.type || v.category || '').toLowerCase()
    return ['bicycle', 'bicy', 'cycle'].some(k => t.includes(k))
  }).length
)

const categories = computed(() => [
  { key: 'motorbike', title: t('motorbikes'), availability: t('vehicleCount', motorbikeCount.value), icon: 'fa-solid fa-motorcycle' },
  { key: 'car', title: t('cars'), availability: t('vehicleCount', carCount.value), icon: 'fa-solid fa-car-side' },
  { key: 'bicycle', title: t('bicycles'), availability: t('vehicleCount', bicycleCount.value), icon: 'fa-solid fa-bicycle' }
])

const steps = computed(() => [
  { icon: 'fa-solid fa-store', title: t('homeStep1Title'), description: t('homeStep1Desc') },
  { icon: 'fa-solid fa-calendar-check', title: t('homeStep2Title'), description: t('homeStep2Desc') },
  { icon: 'fa-solid fa-qrcode', title: t('homeStep3Title'), description: t('homeStep3Desc') }
])

// Featured shops (limit to 6, active ones)
const featuredShops = computed(() =>
  shops.value.slice(0, 6)
)

// Trending rides (limit to 8, available vehicles with images)
const trendingRides = computed(() =>
  vehicles.value
    .filter(v => String(v.status || '').toLowerCase() === 'available' && (v.image_url_full || v.image_url))
    .slice(0, 8)
)
</script>
