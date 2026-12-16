<template>
  <main class="home-page" @scroll.passive="onScroll">
    <!-- Top navigation: sits on the photo, turns solid once you scroll -->
    <header class="top-nav" :class="{ 'is-solid': navSolid }">
      <RouterLink to="/" class="brand-container" :aria-label="$t('appName')">
        <img src="/Images/logo-removebg.png" alt="" class="brand-logo-img" />
        <span class="brand-text">
          <span class="brand-name">Chong <span>Choul</span></span>
          <span class="brand-tagline">{{ $t('appTagline') }}</span>
        </span>
      </RouterLink>

      <nav class="nav-auth" :aria-label="$t('homeMainNav')">
        <RouterLink class="nav-link-plain" to="/view_shop">{{ $t('homeFindVehicles') }}</RouterLink>
        <LanguageSwitcher />
        <RouterLink class="link-login" to="/login">{{ $t('signIn') }}</RouterLink>
        <RouterLink class="btn-signup" to="/chooserole">{{ $t('signUp') }}</RouterLink>
      </nav>
    </header>

    <!-- Hero: real photo of Angkor Wat -->
    <section class="hero" aria-labelledby="home-hero-title">
      <img class="hero-photo" :src="IMAGES.hero" alt="" fetchpriority="high" />
      <div class="hero-overlay" aria-hidden="true"></div>

      <div class="hero-inner">
        <span class="hero-eyebrow">
          <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
          {{ $t('homeHeroEyebrow') }}
        </span>
        <h1 id="home-hero-title">{{ $t('homeHeroTitleShort') }}</h1>
        <p class="hero-subtitle">{{ $t('homeHeroSubShort') }}</p>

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
            <span>{{ $t('homeFindVehicles') }}</span>
          </button>
        </form>

        <div class="hero-quick">
          <span class="hero-quick-label">{{ $t('homePopularPlaces') }}</span>
          <button
            v-for="place in quickPlaces"
            :key="place"
            type="button"
            class="hero-chip"
            @click="goToProvince(place)"
          >{{ place }}</button>
        </div>

        <p class="hero-note">
          <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
          {{ $t('homeBrowseFree') }}
        </p>
      </div>
    </section>

    <!-- Trust + live numbers, floating over the bottom of the hero -->
    <section class="trust-bar" :aria-label="$t('homeStatsLabel')">
      <ul class="trust-list">
        <li><span class="trust-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>{{ $t('homeTrustVerified') }}</li>
        <li><span class="trust-icon"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span>{{ $t('homeTrustPay') }}</li>
        <li><span class="trust-icon"><i class="fa-solid fa-tag" aria-hidden="true"></i></span>{{ $t('homeTrustPrices') }}</li>
      </ul>
      <ul v-if="heroStats.length" class="stat-list">
        <li v-for="stat in heroStats" :key="stat.key">
          <strong>{{ stat.count }}</strong>
          <span>{{ stat.word }}</span>
        </li>
      </ul>
    </section>

    <!-- Categories with real photos -->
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
          <img :src="item.image" alt="" loading="lazy" />
          <span class="category-shade" aria-hidden="true"></span>
          <span class="category-text">
            <span class="category-icon" aria-hidden="true"><i :class="item.icon"></i></span>
            <span class="category-name">{{ item.title }}</span>
            <span class="category-count">{{ isLoading ? '…' : item.availability }}</span>
          </span>
          <span class="category-cta">
            {{ $t('homeCategoryCta') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </span>
        </RouterLink>
      </div>
    </section>

    <!-- How it works: one tab for renters, one for shop owners -->
    <section class="steps-section" aria-labelledby="home-steps-title">
      <div class="steps-inner">
        <div class="section-head section-head--center">
          <h2 id="home-steps-title">{{ $t('homeStepsTitle') }}</h2>
          <p>{{ stepsTab === 'rent' ? $t('homeStepsSub') : $t('homeOwnerStepsSub') }}</p>
        </div>

        <div class="steps-tabs" role="tablist">
          <button
            type="button"
            role="tab"
            :aria-selected="stepsTab === 'rent'"
            :class="{ active: stepsTab === 'rent' }"
            @click="stepsTab = 'rent'"
          >
            <i class="fa-solid fa-motorcycle" aria-hidden="true"></i> {{ $t('homeStepsTabRent') }}
          </button>
          <button
            type="button"
            role="tab"
            :aria-selected="stepsTab === 'own'"
            :class="{ active: stepsTab === 'own' }"
            @click="stepsTab = 'own'"
          >
            <i class="fa-solid fa-store" aria-hidden="true"></i> {{ $t('homeStepsTabOwn') }}
          </button>
        </div>

        <ol class="steps">
          <li v-for="(step, idx) in activeSteps" :key="step.title" class="step">
            <span class="step-num" aria-hidden="true">{{ idx + 1 }}</span>
            <span class="step-icon" aria-hidden="true"><i :class="step.icon"></i></span>
            <span class="visually-hidden">{{ $t('homeStepLabel', { n: idx + 1 }) }}</span>
            <h3>{{ step.title }}</h3>
            <p>{{ step.description }}</p>
          </li>
        </ol>

        <div class="steps-action">
          <RouterLink v-if="stepsTab === 'rent'" to="/view_shop" class="btn-primary">
            {{ $t('homeStartBrowsing') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </RouterLink>
          <RouterLink v-else :to="ownerRegisterPath" class="btn-primary">
            {{ $t('homeOwnerBtn') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- Destinations -->
    <section class="section" aria-labelledby="home-destinations-title">
      <div class="section-head">
        <h2 id="home-destinations-title">{{ $t('homeDestinationsTitle') }}</h2>
        <p>{{ $t('homeDestinationsSub') }}</p>
      </div>

      <div class="destination-grid">
        <button
          v-for="(place, idx) in destinations"
          :key="place.name"
          type="button"
          class="destination-card"
          :class="{ 'destination-card--wide': idx === 0 }"
          @click="goToProvince(place.name)"
        >
          <img :src="place.image" alt="" loading="lazy" />
          <span class="destination-shade" aria-hidden="true"></span>
          <span class="destination-text">
            <span class="destination-name">{{ place.name }}</span>
            <span class="destination-meta">
              {{ place.shops > 0 ? $t('shopCountLabel', place.shops) : $t('homeExploreProvince') }}
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </span>
          </span>
        </button>
      </div>
    </section>

    <!-- Shops -->
    <section class="section section--tint" aria-labelledby="home-shops-title">
      <div class="section-inner">
        <div class="section-head section-head--row">
          <div>
            <h2 id="home-shops-title">{{ $t('homeShopsTitle') }}</h2>
            <p>{{ $t('homeShopsSub') }}</p>
          </div>
        </div>

        <div v-if="isLoading" class="shop-list" aria-live="polite" :aria-label="$t('findingBranches')">
          <div v-for="n in 4" :key="n" class="shop-row shop-row--skeleton" aria-hidden="true">
            <span class="shop-avatar"></span>
            <span class="shop-row-lines"><span></span><span></span></span>
          </div>
        </div>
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

        <template v-else>
          <div class="shop-list">
            <RouterLink
              v-for="shop in featuredShops"
              :key="shop.id"
              :to="`/shop/${shop.id}/vehicles`"
              class="shop-row"
            >
              <span class="shop-avatar" :style="{ '--avatar-hue': shopHue(shop) }" aria-hidden="true">
                <span>{{ shopInitial(shop) }}</span>
                <img
                  v-if="getShopImage(shop)"
                  :src="getShopImage(shop)"
                  alt=""
                  loading="lazy"
                  @error="$event.target.style.display='none'"
                />
              </span>
              <span class="shop-row-body">
                <span class="shop-row-name">{{ shop.name }}</span>
                <span v-if="shop.city?.name || shop.address" class="shop-row-place">
                  <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                  <span>{{ shop.city?.name || shop.address }}</span>
                </span>
                <span class="shop-row-meta">
                  <span v-if="shopRating(shop)" class="shop-chip shop-chip--rating">
                    <i class="fa-solid fa-star" aria-hidden="true"></i> {{ shopRating(shop) }}
                    <small v-if="shop.total_reviews">({{ shop.total_reviews }})</small>
                  </span>
                  <span v-if="shop.vehicle_count" class="shop-chip">
                    <i class="fa-solid fa-motorcycle" aria-hidden="true"></i> {{ $t('vehicleCount', shop.vehicle_count) }}
                  </span>
                </span>
              </span>
              <span class="shop-row-go" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
            </RouterLink>
          </div>

          <div v-if="shopTotal > featuredShops.length" class="shop-more">
            <RouterLink to="/view_shop" class="btn-outline">
              {{ $t('homeSeeAllShopsCount', { count: shopTotal }) }}
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </RouterLink>
          </div>
        </template>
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
          <div class="ride-image">
            <img :src="getVehicleImage(vehicle) || PLACEHOLDER_IMAGE" :alt="vehicleName(vehicle)" loading="lazy" @error="onImageError" />
            <span class="ride-price">${{ vehicle.price_per_day }}<small>{{ $t('perDayShort') }}</small></span>
          </div>
          <div class="ride-body">
            <h3>{{ vehicleName(vehicle) }}</h3>
            <p>{{ [vehicle.shop?.name || vehicle.type, vehicle.brand].filter(Boolean).join(' · ') }}</p>
            <span v-if="Number(vehicle.rating) > 0" class="rating">
              <i class="fa-solid fa-star" aria-hidden="true"></i> {{ Number(vehicle.rating).toFixed(1) }}
            </span>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Shop owner banner (real street photo) -->
    <section class="owner-cta" aria-labelledby="home-owner-title">
      <img class="owner-cta-photo" :src="IMAGES.owner" alt="" loading="lazy" />
      <div class="owner-cta-overlay" aria-hidden="true"></div>
      <div class="owner-cta-inner">
        <div class="owner-cta-text">
          <span class="owner-cta-eyebrow"><i class="fa-solid fa-store" aria-hidden="true"></i> {{ $t('homeFooterOwners') }}</span>
          <h2 id="home-owner-title">{{ $t('homeOwnerTitle') }}</h2>
          <p>{{ $t('homeOwnerDesc') }}</p>
          <ul class="owner-points">
            <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $t('homeOwnerPoint1') }}</li>
            <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $t('homeOwnerPoint2') }}</li>
            <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $t('homeOwnerPoint3') }}</li>
          </ul>
          <RouterLink :to="ownerRegisterPath" class="owner-cta-btn">
            {{ $t('homeOwnerBtn') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </RouterLink>
        </div>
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
        <span class="footer-credit">Photos: Pexels &amp; Unsplash</span>
      </div>
    </footer>
  </main>
</template>

<script setup>
import { API_ORIGIN } from '@/services/apiBase'
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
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

// Real photographs (Pexels / Unsplash free licences), served from their CDNs
// like the province banners on the customer page.
const pexels = (id, w = 1600) => `https://images.pexels.com/photos/${id}/pexels-photo-${id}.jpeg?auto=compress&cs=tinysrgb&w=${w}`
const unsplash = (id, w = 900) => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=${w}&q=75`
const IMAGES = {
  hero: pexels(11844578, 2000), // Angkor Wat, Siem Reap
  owner: unsplash('photo-1720655258726-b9c639999298', 1800), // street full of motorbikes
  motorbike: unsplash('photo-1795309468691-b1a50d962405'),
  car: unsplash('photo-1552519507-da3b142c6e3d'),
  bicycle: unsplash('photo-1523740856324-f2ce89135981'),
}
const DESTINATIONS = [
  { name: 'Siem Reap', image: pexels(11844578, 1200) },
  { name: 'Phnom Penh', image: pexels(33871002, 900) },
  { name: 'Preah Sihanouk', image: pexels(1379944, 900) },
  { name: 'Kampot', image: pexels(19525920, 900) },
  { name: 'Battambang', image: pexels(33529396, 900) },
]
const quickPlaces = ['Phnom Penh', 'Siem Reap', 'Kampot', 'Preah Sihanouk']
const stepsTab = ref('rent')

// The bar sits on top of the hero photo until the visitor scrolls.
const navSolid = ref(false)
// The page may scroll inside <main> (app shell) or on the window, so check both.
const onScroll = (event) => {
  const inner = event?.target instanceof Element ? event.target.scrollTop : 0
  navSolid.value = Math.max(inner, window.scrollY || 0) > 40
}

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
  onScroll()
  window.addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))

// "12 vehicles" / "យានយន្ត 12" -> just the word, so the number can be styled on its own.
const wordOnly = (text) => String(text).replace(/\s*\d+\s*/g, ' ').trim()

// Hero stats — only real, non-zero numbers are shown.
const heroStats = computed(() => {
  if (isLoading.value || error.value) return []
  return [
    { key: 'vehicles', count: vehicleTotal.value, word: wordOnly(t('vehicleCount', vehicleTotal.value)) },
    { key: 'shops', count: shopTotal.value, word: wordOnly(t('shopCountLabel', shopTotal.value)) },
    { key: 'provinces', count: cities.value.length, word: wordOnly(t('provinceCountLabel', cities.value.length)) }
  ].filter((stat) => stat.count > 0)
})

// Province choices for the hero search: the cities the API knows about,
// falling back to Cambodia's provinces before (or if) they load.
const provinceOptions = computed(() => {
  const fromApi = cities.value.map((c) => String(c?.name || '').trim()).filter(Boolean)
  const list = fromApi.length ? fromApi : CAMBODIA_PROVINCES
  return Array.from(new Set(list)).sort((a, b) => a.localeCompare(b))
})

const goToProvince = (province) => {
  router.push(province ? { path: '/view_shop', query: { province } } : '/view_shop')
}
const findVehicles = () => goToProvince(searchProvince.value)

// Shops per destination, matched on the shop's province or address.
const destinations = computed(() =>
  DESTINATIONS.map((place) => {
    const key = place.name.toLowerCase()
    const shopsHere = shops.value.filter((shop) =>
      String(shop.city?.name || '').toLowerCase() === key ||
      String(shop.address || '').toLowerCase().includes(key)
    ).length
    return { ...place, shops: shopsHere }
  })
)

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
  { key: 'motorbike', title: t('motorbikes'), availability: t('vehicleCount', motorbikeCount.value), icon: 'fa-solid fa-motorcycle', image: IMAGES.motorbike },
  { key: 'car', title: t('cars'), availability: t('vehicleCount', carCount.value), icon: 'fa-solid fa-car-side', image: IMAGES.car },
  { key: 'bicycle', title: t('bicycles'), availability: t('vehicleCount', bicycleCount.value), icon: 'fa-solid fa-bicycle', image: IMAGES.bicycle }
])

const steps = computed(() => [
  { icon: 'fa-solid fa-store', title: t('homeStep1Title'), description: t('homeStep1Desc') },
  { icon: 'fa-solid fa-calendar-check', title: t('homeStep2Title'), description: t('homeStep2Desc') },
  { icon: 'fa-solid fa-qrcode', title: t('homeStep3Title'), description: t('homeStep3Desc') }
])

const ownerSteps = computed(() => [
  { icon: 'fa-solid fa-user-plus', title: t('homeOwnerStep1Title'), description: t('homeOwnerStep1Desc') },
  { icon: 'fa-solid fa-motorcycle', title: t('homeOwnerStep2Title'), description: t('homeOwnerStep2Desc') },
  { icon: 'fa-solid fa-bell', title: t('homeOwnerStep3Title'), description: t('homeOwnerStep3Desc') }
])
const activeSteps = computed(() => (stepsTab.value === 'rent' ? steps.value : ownerSteps.value))

// The home page shows only a few of the best shops; the full list lives on /view_shop.
// Shops with vehicles come first, then by rating, reviews and fleet size.
const FEATURED_SHOP_LIMIT = 4
const featuredShops = computed(() => {
  const score = (shop) => [
    Number(shop.vehicle_count || 0) > 0 ? 1 : 0,
    Number(shop.average_rating ?? shop.rating ?? 0),
    Number(shop.total_reviews || 0),
    Number(shop.vehicle_count || 0)
  ]
  return [...shops.value]
    .sort((a, b) => {
      const sa = score(a), sb = score(b)
      for (let k = 0; k < sa.length; k++) if (sb[k] !== sa[k]) return sb[k] - sa[k]
      return 0
    })
    .slice(0, FEATURED_SHOP_LIMIT)
})

// A steady colour per shop for its letter avatar.
const shopHue = (shop) =>
  [...String(shop?.name || '')].reduce((sum, ch) => sum + ch.charCodeAt(0), 0) % 360

// Trending rides (limit to 8, available vehicles with images)
const trendingRides = computed(() =>
  vehicles.value
    .filter(v => String(v.status || '').toLowerCase() === 'available' && (v.image_url_full || v.image_url))
    .slice(0, 8)
)
</script>
