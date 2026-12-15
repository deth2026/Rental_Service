<template>
  <main class="home-page">
    <!-- Top Navigation -->
    <header class="top-nav">
      <div class="brand-container">
        <img src="/Images/logo-removebg.png" :alt="$t('appName')" class="brand-logo-img" />
        <div class="brand-text">
          <span class="brand-name">Chong <span>Choul</span></span>
          <span class="brand-tagline">{{ $t('appTagline') }}</span>
        </div>
      </div>

      <div class="nav-auth">
        <!-- Language Toggle -->
        <LanguageSwitcher />
        <RouterLink class="link-login" to="/login">{{ $t('signIn') }}</RouterLink>
        <span class="nav-sep" aria-hidden="true">|</span>
        <RouterLink class="btn-signup" to="/chooserole">{{ $t('signUp') }}</RouterLink>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-bg-image"></div>
      <div class="hero-particles">
        <div class="hero-particle hero-p1"></div>
        <div class="hero-particle hero-p2"></div>
        <div class="hero-particle hero-p3"></div>
        <div class="hero-particle hero-p4"></div>
        <div class="hero-particle hero-p5"></div>
        <div class="hero-particle hero-p6"></div>
        <div class="hero-particle hero-p7"></div>
      </div>

      <div class="hero-content">
        <div class="hero-badge">
          <span class="hero-badge-dot"></span>
          <span class="hero-badge-text">{{ $t('appDescription') }}</span>
        </div>

        <h1>
          <span>{{ $t('heroTitleLine1') }}</span>
          <span class="highlight">{{ $t('heroTitleLine2') }}</span>
        </h1>

        <p class="hero-subtitle">
          {{ $t('heroSubtitle') }}
        </p>

        <div class="hero-actions">
          <RouterLink class="hero-btn primary" to="/chooserole">
            <i class="fa-solid fa-magnifying-glass"></i> {{ $t('exploreVehicles') }}
          </RouterLink>
          <RouterLink class="hero-btn ghost" to="/chooserole?role=shop_owner">
            <i class="fa-solid fa-store"></i> {{ $t('listYourShop') }}
          </RouterLink>
        </div>

        <div class="hero-stats">
          <div class="hero-stat">
            <div class="hero-stat-value">{{ totalVehicles }}</div>
            <div class="hero-stat-label">{{ $t('vehicles') }}</div>
          </div>
          <div class="hero-stat">
            <div class="hero-stat-value">{{ totalShops }}</div>
            <div class="hero-stat-label">{{ $t('totalShops') }}</div>
          </div>
          <div class="hero-stat">
            <div class="hero-stat-value">{{ totalCities }}</div>
            <div class="hero-stat-label">{{ $t('cities') }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Browse by Category -->
    <section class="section">
      <div class="section-head">
        <h2>{{ $t('browseByCategory') }}</h2>
        <p>{{ $t('findRightRide') }}</p>
      </div>

      <div class="category-grid">
        <RouterLink
          v-for="(item, idx) in categories"
          :key="item.key"
          to="/view_shop"
          class="category-card category-card--tile"
          :style="{ animationDelay: `${idx * 0.1}s` }"
        >
          <span class="category-tile-icon" aria-hidden="true"><i :class="item.icon"></i></span>
          <div class="card-text">
            <span class="card-tag">{{ item.tag }}</span>
            <h3>{{ item.title }}</h3>
            <p>{{ item.availability }}</p>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Featured Shops -->
    <section class="section">
      <div class="section-head">
        <h2>{{ $t('viewShops') }}</h2>
        <p>{{ $t('findShopsDesc') }}</p>
      </div>

      <div v-if="isLoading" class="shops-loading">{{ $t('findingBranches') }}</div>
      <div v-else-if="error" class="shops-loading">
        {{ error }}
        <button type="button" class="link-retry" @click="fetchData">{{ $t('retry') }}</button>
      </div>
      <div v-else-if="featuredShops.length === 0" class="shops-loading">{{ $t('noBranches') }}</div>

      <div v-else class="shops-grid">
        <RouterLink
          v-for="(shop, idx) in featuredShops"
          :key="shop.id"
          :to="`/shop/${shop.id}/vehicles`"
          class="shop-card animate-fade-in-up"
          :class="`stagger-${idx + 1}`"
        >
          <div class="shop-card-image">
            <img
              v-if="getShopImage(shop)"
              :src="getShopImage(shop)"
              :alt="shop.name"
              @error="$event.target.style.display='none'"
            />
            <div v-else class="shop-card-placeholder">
              <i class="fa-solid fa-store" aria-hidden="true"></i>
            </div>
          </div>
          <div class="shop-card-body">
            <div class="shop-card-header">
              <h3>{{ shop.name }}</h3>
              <span v-if="shop.status === 'active'" class="shop-badge">{{ $t('active') }}</span>
            </div>
            <p class="shop-address">
              <i class="fa-solid fa-location-dot"></i>
              {{ shop.address || shop.city?.name || '' }}
            </p>
            <div class="shop-meta">
              <span v-if="shopRating(shop)" class="shop-rating">
                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ shopRating(shop) }}
                <small v-if="shop.total_reviews">({{ shop.total_reviews }})</small>
              </span>
              <span v-if="shop.city?.name" class="shop-city">
                <i class="fa-solid fa-map-pin"></i> {{ shop.city.name }}
              </span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- How It Works -->
    <section class="features-section">
      <div class="features-inner">
        <div class="section-head">
          <h2>{{ $t('howItWorks') }}</h2>
          <p>{{ $t('howItWorksDesc') }}</p>
        </div>

        <div class="features-grid">
          <article v-for="(feature, idx) in features" :key="feature.title" class="feature-item animate-fade-in-up" :class="`stagger-${idx + 1}`">
            <div class="feature-icon" aria-hidden="true">{{ feature.icon }}</div>
            <h4>{{ feature.title }}</h4>
            <p>{{ feature.description }}</p>
          </article>
        </div>
      </div>
    </section>

    <!-- Trending Rides -->
    <section class="section">
      <div class="section-head">
        <h2>{{ $t('trendingRides') }}</h2>
        <p>{{ $t('findRightRide') }}</p>
      </div>

      <div v-if="isLoading" class="shops-loading">{{ $t('loadingVehicles') }}</div>
      <div v-else-if="error" class="shops-loading">{{ error }}</div>
      <div v-else-if="trendingRides.length === 0" class="shops-loading">{{ $t('noVehiclesYet') }}</div>

      <div v-else class="ride-grid">
        <RouterLink
          v-for="(vehicle, idx) in trendingRides"
          :key="vehicle.id"
          :to="`/vehicles/${vehicle.id}`"
          class="ride-card animate-fade-in-up"
          :class="`stagger-${idx + 1}`"
        >
          <img :src="getVehicleImage(vehicle) || PLACEHOLDER_IMAGE" :alt="vehicleName(vehicle)" @error="onImageError" />
          <div class="ride-body">
            <h4>{{ vehicleName(vehicle) }}</h4>
            <p>{{ [vehicle.shop?.name || vehicle.type, vehicle.brand].filter(Boolean).join(' · ') }}</p>
            <div class="ride-bottom">
              <span class="rating" v-if="Number(vehicle.rating) > 0">
                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ Number(vehicle.rating).toFixed(1) }}
              </span>
              <span class="price">${{ vehicle.price_per_day }} <small>{{ $t('perDayShort') }}</small></span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
      <div style="width: min(1160px, 100%); margin: 0 auto;">
        <div class="cta-card">
          <div class="cta-text">
            <h2>{{ $t('ctaTitle') }}</h2>
            <p>{{ $t('ctaDesc') }}</p>
            <RouterLink to="/chooserole?role=shop_owner" class="cta-btn">
              {{ $t('registerYourShop') }} <i class="fa-solid fa-arrow-right"></i>
            </RouterLink>
          </div>
          <div class="cta-visual">
            <i class="fa-solid fa-store"></i>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
      <div class="footer-main">
        <div class="footer-brand">
          <img src="/Images/logo-removebg.png" alt="Chong Choul" class="footer-logo" />
          <h4>Chong <span>Choul</span></h4>
          <p class="footer-desc">{{ $t('appDescription') }}</p>
        </div>

        <div class="footer-col">
          <h5>{{ $t('home') }}</h5>
          <div class="footer-list">
            <RouterLink class="footer-link" to="/">{{ $t('home') }}</RouterLink>
            <RouterLink class="footer-link" to="/chooserole">{{ $t('exploreVehicles') }}</RouterLink>
            <RouterLink class="footer-link" to="/chooserole?role=shop_owner">{{ $t('listYourShop') }}</RouterLink>
            <RouterLink class="footer-link" to="/login">{{ $t('signIn') }}</RouterLink>
          </div>
        </div>

        <div class="footer-col">
          <h5>{{ $t('categories') }}</h5>
          <div class="footer-list">
            <span class="footer-link">{{ $t('cars') }}</span>
            <span class="footer-link">{{ $t('motorbikes') }}</span>
            <span class="footer-link">{{ $t('bicycles') }}</span>
          </div>
        </div>

        <div class="footer-col">
          <h5><i class="fa-solid fa-language" aria-hidden="true"></i> {{ $t('language') }}</h5>
          <div class="footer-list">
            <LanguageSwitcher variant="list" />
          </div>
        </div>
      </div>

      <div class="footer-divider">
        <span>{{ $t('footerCopyright') }}</span>
      </div>
    </footer>
  </main>
</template>

<script setup>
import { API_ORIGIN } from '@/services/apiBase'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import api, { vehicleApi, cityApi } from '@/services/api'
import '@/css/HomeView.css'
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

const { t } = useI18n()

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

// Hero stats
const totalVehicles = computed(() => vehicleTotal.value)
const totalShops = computed(() => shopTotal.value)
const totalCities = computed(() => cities.value.length)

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
  { key: 'car', tag: t('tagCity'), title: t('cars'), availability: t('vehicleCount', carCount.value), icon: 'fa-solid fa-car-side' },
  { key: 'motorbike', tag: t('tagPopular'), title: t('motorbikes'), availability: t('vehicleCount', motorbikeCount.value), icon: 'fa-solid fa-motorcycle' },
  { key: 'bicycle', tag: t('tagEco'), title: t('bicycles'), availability: t('vehicleCount', bicycleCount.value), icon: 'fa-solid fa-bicycle' }
])

const features = computed(() => [
  { icon: '1', title: t('step1Title'), description: t('step1Desc') },
  { icon: '2', title: t('step2Title'), description: t('step2Desc') },
  { icon: '3', title: t('step3Title'), description: t('step3Desc') }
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
