<script setup>
import { API_ORIGIN } from '@/services/apiBase'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { logoutUser } from '@/services/auth'
import api, { vehicleApi } from '@/services/api'
import CommonFooter from '@/components/CommonFooter.vue'
import UserNavbar from '@/components/UserNavbar.vue'
import MobileCustomerLayout from '@/components/MobileCustomerLayout.vue'
import CambodiaMap from '@/components/CambodiaMap.vue'
import { readStoredLocation, saveLocationAccess } from '@/utils/locationAccess'
import '@/css/userDashboard.css'
import '@/css/customer-responsive.css'

const router = useRouter()
const route = useRoute()
const { t, locale } = useI18n()

const CAMBODIA_PROVINCES = [
  'Banteay Meanchey',
  'Battambang',
  'Kampong Cham',
  'Kampong Chhnang',
  'Kampong Speu',
  'Kampong Thom',
  'Kampot',
  'Kandal',
  'Kep',
  'Koh Kong',
  'Kratie',
  'Mondulkiri',
  'Oddar Meanchey',
  'Pailin',
  'Phnom Penh',
  'Preah Sihanouk',
  'Preah Vihear',
  'Prey Veng',
  'Pursat',
  'Ratanakiri',
  'Siem Reap',
  'Stung Treng',
  'Svay Rieng',
  'Takeo',
  'Tboung Khmum',
]

const isLoading = ref(false)
const isLoadingVehicles = ref(false)
const dataError = ref('')
const shops = ref([])
const vehicles = ref([])
const ALL_PROVINCES_KEY = '__all__'

const provinceQuery = ref('')
const showSuggestions = ref(false)
const activeSuggestion = ref(-1)
const selectedProvince = ref(ALL_PROVINCES_KEY)
const searchError = ref('')
const provinceSearchInput = ref(null)

const isAllMode = computed(() => selectedProvince.value === ALL_PROVINCES_KEY)
const userLocation = ref(getStoredLocation())
const locationStatus = ref(userLocation.value ? t('currentLocationDetected') : t('enableLocation'))
const locating = ref(false)

function getStoredLocation() {
  const stored = readStoredLocation()
  if (!stored) return null
  return { lat: stored.lat, lng: stored.lng }
}

const normalizeProvinceName = (value) => {
  const raw = String(value || '')
    .trim()
    .replace(/\s+/g, ' ')
    .toLowerCase()

  if (!raw) return ''

  const aliases = {
    'banteay meanchey': 'Banteay Meanchey',
    battambang: 'Battambang',
    'kampong cham': 'Kampong Cham',
    'kampong chhnang': 'Kampong Chhnang',
    'kampong speu': 'Kampong Speu',
    'kampong thom': 'Kampong Thom',
    kampot: 'Kampot',
    kandal: 'Kandal',
    kep: 'Kep',
    'koh kong': 'Koh Kong',
    kratie: 'Kratie',
    mondulkiri: 'Mondulkiri',
    'oddar meanchey': 'Oddar Meanchey',
    pailin: 'Pailin',
    'phnom penh': 'Phnom Penh',
    'preah sihanouk': 'Preah Sihanouk',
    sihanoukville: 'Preah Sihanouk',
    'preah vihear': 'Preah Vihear',
    'prey veng': 'Prey Veng',
    pursat: 'Pursat',
    ratanakiri: 'Ratanakiri',
    'siem reap': 'Siem Reap',
    'stung treng': 'Stung Treng',
    'svay rieng': 'Svay Rieng',
    takeo: 'Takeo',
    'tbong khmum': 'Tboung Khmum',
    'tboung khmum': 'Tboung Khmum',
  }

  return aliases[raw] || raw.replace(/\b\w/g, (char) => char.toUpperCase())
}

const extractProvinceFromText = (value) => {
  const normalized = String(value || '').toLowerCase()
  if (!normalized) return ''
  if (normalized.includes('phnom') && normalized.includes('penh')) return 'Phnom Penh'
  if (normalized.includes('preah') && normalized.includes('sihanouk')) return 'Preah Sihanouk'
  if (normalized.includes('sihanoukville')) return 'Preah Sihanouk'


  const flexibleMatches = [
    { province: 'Phnom Penh', patterns: [/phnom[\s\S]{0,160}penh/] },
    { province: 'Preah Sihanouk', patterns: [/preah[\s\S]{0,160}sihanouk/, /sihanoukville/] },
    { province: 'Banteay Meanchey', patterns: [/banteay[\s,/-]*meanchey/] },
    { province: 'Kampong Cham', patterns: [/kampong[\s,/-]*cham/] },
    { province: 'Kampong Chhnang', patterns: [/kampong[\s,/-]*chhnang/] },
    { province: 'Kampong Speu', patterns: [/kampong[\s,/-]*speu/] },
    { province: 'Kampong Thom', patterns: [/kampong[\s,/-]*thom/] },
    { province: 'Koh Kong', patterns: [/koh[\s,/-]*kong/] },
    { province: 'Oddar Meanchey', patterns: [/oddar[\s,/-]*meanchey/] },
    { province: 'Preah Vihear', patterns: [/preah[\s,/-]*vihear/] },
    { province: 'Prey Veng', patterns: [/prey[\s,/-]*veng/] },
    { province: 'Siem Reap', patterns: [/siem[\s,/-]*reap/] },
    { province: 'Stung Treng', patterns: [/stung[\s,/-]*treng/] },
    { province: 'Svay Rieng', patterns: [/svay[\s,/-]*rieng/] },
    { province: 'Tboung Khmum', patterns: [/tboung[\s,/-]*khmum/, /tbong[\s\s]*khmum/] },
  ]

  for (const entry of flexibleMatches) {
    if (entry.patterns.some((pattern) => pattern.test(normalized))) {
      return entry.province
    }
  }

  return CAMBODIA_PROVINCES.find((province) => normalized.includes(province.toLowerCase())) || ''
}

const PROVINCE_BOUNDS = {
  'Phnom Penh': { latMin: 11.48, latMax: 11.62, lngMin: 104.82, lngMax: 104.95 },
  'Kandal': { latMin: 11.20, latMax: 11.55, lngMin: 104.85, lngMax: 105.00 },
  'Siem Reap': { latMin: 13.30, latMax: 13.45, lngMin: 103.80, lngMax: 104.00 },
  'Preah Sihanouk': { latMin: 10.55, latMax: 10.70, lngMin: 103.90, lngMax: 104.05 },
  'Battambang': { latMin: 13.05, latMax: 13.20, lngMin: 103.15, lngMax: 103.35 },
  'Kampot': { latMin: 10.55, latMax: 10.70, lngMin: 104.15, lngMax: 104.30 },
  'Kampong Cham': { latMin: 11.90, latMax: 12.10, lngMin: 105.20, lngMax: 105.50 },
  'Takeo': { latMin: 10.80, latMax: 11.00, lngMin: 104.70, lngMax: 104.90 },
}

const inferProvinceFromCoordinates = (lat, lng) => {
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return ''
  for (const [province, bounds] of Object.entries(PROVINCE_BOUNDS)) {
    if (
      lat >= bounds.latMin &&
      lat <= bounds.latMax &&
      lng >= bounds.lngMin &&
      lng <= bounds.lngMax
    ) {
      return province
    }
  }
  return ''
}

const parseArrayPayload = (payload) => {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

const calculateDistanceKm = (lat1, lng1, lat2, lng2) => {
  const toRad = (deg) => (deg * Math.PI) / 180
  const earthRadiusKm = 6371

  const dLat = toRad(lat2 - lat1)
  const dLng = toRad(lng2 - lng1)

  const a =
    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2)

  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
  return earthRadiusKm * c
}

const formatDistance = (km) => {
  if (km === null || km === undefined || !Number.isFinite(km)) return ''
  if (km < 1) return `${Math.round(km * 1000)} m`
  if (km < 10) return `${km.toFixed(1)} km`
  return `${Math.round(km)} km`
}

const normalizeShop = (shop) => {
  const province = normalizeProvinceName(
    shop?.province ||
      shop?.city?.name ||
      extractProvinceFromText(shop?.location) ||
      extractProvinceFromText(shop?.address) ||
      extractProvinceFromText(shop?.map_url) ||
      inferProvinceFromCoordinates(Number(shop?.latitude), Number(shop?.longitude))
  )

  return {
    id: Number(shop.id),
    name: shop.name || `Shop #${shop.id}`,
    address: shop.address || t('address'),
    province,
    latitude: Number(shop.latitude ?? shop.lat),
    longitude: Number(shop.longitude ?? shop.lng),
    location: shop.location || shop.address || t('address'),
    map_url: shop.map_url || shop.location || shop.address || '',
    status: shop.status || 'active',
    img_url: shop.img_url || '',
    img_url_full: shop.img_url_full || '',
    total_reviews: Number(shop.total_reviews || 0),
    rating: (() => {
      const r = Number(shop.average_rating ?? shop.rating ?? 0)
      return r > 0 ? r.toFixed(1) : null
    })(),
    vehicleCount: Number(shop.vehicle_count ?? shop.vehicleCount ?? 0),
    vehicleTypes: Array.isArray(shop.vehicle_types) ? shop.vehicle_types : [],
  }
}

const provinceOptions = computed(() => {
  const dynamic = shops.value.map((shop) => shop.province).filter(Boolean)
  return Array.from(new Set([...CAMBODIA_PROVINCES, ...dynamic])).sort((a, b) => a.localeCompare(b))
})

// Khmer province names so customers can search in either language.
const PROVINCE_KH_NAMES = {
  'Banteay Meanchey': 'បន្ទាយមានជ័យ',
  Battambang: 'បាត់ដំបង',
  'Kampong Cham': 'កំពង់ចាម',
  'Kampong Chhnang': 'កំពង់ឆ្នាំង',
  'Kampong Speu': 'កំពង់ស្ពឺ',
  'Kampong Thom': 'កំពង់ធំ',
  Kampot: 'កំពត',
  Kandal: 'កណ្ដាល',
  Kep: 'កែប',
  'Koh Kong': 'កោះកុង',
  Kratie: 'ក្រចេះ',
  Mondulkiri: 'មណ្ឌលគិរី',
  'Oddar Meanchey': 'ឧត្ដរមានជ័យ',
  Pailin: 'ប៉ៃលិន',
  'Phnom Penh': 'ភ្នំពេញ',
  'Preah Sihanouk': 'ព្រះសីហនុ',
  'Preah Vihear': 'ព្រះវិហារ',
  'Prey Veng': 'ព្រៃវែង',
  Pursat: 'ពោធិ៍សាត់',
  Ratanakiri: 'រតនគិរី',
  'Siem Reap': 'សៀមរាប',
  'Stung Treng': 'ស្ទឹងត្រែង',
  'Svay Rieng': 'ស្វាយរៀង',
  Takeo: 'តាកែវ',
  'Tboung Khmum': 'ត្បូងឃ្មុំ',
}

// Other common spellings people type for a province.
const PROVINCE_ALIASES = {
  'Phnom Penh': ['pp', 'pnhom penh'],
  'Preah Sihanouk': ['sihanoukville', 'kampong som', 'kompong som', 'snooky'],
  'Siem Reap': ['siemreap', 'angkor'],
  Ratanakiri: ['rattanakiri', 'ratanak kiri'],
  Mondulkiri: ['mondolkiri', 'mondul kiri'],
  'Tboung Khmum': ['tbong khmum'],
  Takeo: ['takev'],
  Kratie: ['kracheh'],
  Pursat: ['pouthisat'],
}

const provinceLabel = (province) =>
  locale.value === 'kh' && PROVINCE_KH_NAMES[province] ? PROVINCE_KH_NAMES[province] : province

// Loose key: case/diacritic/space-insensitive and forgiving of common
// romanisation differences (kompot/kampot, tbong/tboung, doubled letters).
const looseKey = (value) =>
  String(value || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\u1780-\u17ff]/g, '')
    .replace(/ou/g, 'o')
    .replace(/[aou]/g, 'a')
    .replace(/(.)\1+/g, '$1')

const provinceShopCounts = computed(() => {
  const counts = {}
  shops.value.forEach((shop) => {
    const key = normalizeProvinceName(shop.province)
    if (key) counts[key] = (counts[key] || 0) + 1
  })
  return counts
})

const shopCountFor = (province) => provinceShopCounts.value[normalizeProvinceName(province)] || 0

const matchRank = (province, query) => {
  const q = looseKey(query)
  if (!q) return -1
  const name = looseKey(province)
  if (name.startsWith(q)) return 0
  const kh = PROVINCE_KH_NAMES[province]
  if (kh && looseKey(kh).startsWith(q)) return 0
  const words = String(province).split(/\s+/).map(looseKey)
  if (words.some((w) => w.startsWith(q))) return 1
  if ((PROVINCE_ALIASES[province] || []).some((a) => looseKey(a).startsWith(q))) return 1
  if (q.length >= 3 && (name.includes(q) || (kh && looseKey(kh).includes(q)))) return 2
  return -1
}

const suggestions = computed(() => {
  const query = provinceQuery.value.trim()
  if (!query) {
    // Empty box: offer the provinces that actually have shops.
    return provinceOptions.value
      .filter((p) => shopCountFor(p) > 0)
      .sort((a, b) => shopCountFor(b) - shopCountFor(a) || a.localeCompare(b))
      .slice(0, 8)
  }
  return provinceOptions.value
    .map((province) => ({ province, rank: matchRank(province, query) }))
    .filter((item) => item.rank >= 0)
    .sort(
      (a, b) =>
        a.rank - b.rank ||
        shopCountFor(b.province) - shopCountFor(a.province) ||
        a.province.localeCompare(b.province)
    )
    .map((item) => item.province)
    .slice(0, 8)
})

const suggestionsOpen = computed(() => showSuggestions.value && suggestions.value.length > 0)

const onSearchInput = () => {
  searchError.value = ''
  showSuggestions.value = true
  activeSuggestion.value = -1
}

const onSearchFocus = () => {
  showSuggestions.value = true
}

const hideSuggestions = () => {
  showSuggestions.value = false
  activeSuggestion.value = -1
}

const moveSuggestion = (step) => {
  if (!showSuggestions.value) {
    showSuggestions.value = true
    return
  }
  const total = suggestions.value.length
  if (!total) return
  activeSuggestion.value = (activeSuggestion.value + step + total) % total
}

const selectSuggestion = (province) => {
  selectProvince(province)
  hideSuggestions()
}

const clearSearch = () => {
  selectProvince(ALL_PROVINCES_KEY)
  hideSuggestions()
  provinceSearchInput.value?.focus()
}

const resultLine = computed(() => {
  const count = selectedProvinceShops.value.length
  if (isAllMode.value) return t('shopFinderResultsAll', { count }, count)
  return t('shopFinderResultsIn', { count, province: provinceLabel(selectedProvince.value) }, count)
})

// Step 1 → Step 2: choosing a shop opens its dedicated vehicle list page
const openShopVehicles = (shop) => {
  router.push({
    name: 'shop-vehicles',
    params: { id: String(shop.id) },
    query: buildShopVehiclesQuery(shop)
  })
}

const buildShopVehiclesQuery = (shop) => {
  const query = {}
  if (shop?.province) query.province = shop.province
  return query
}

const selectedProvinceShops = computed(() => {
  let inProvince

  if (isAllMode.value) {
    inProvince = [...shops.value]
  } else {
    const normalized = normalizeProvinceName(selectedProvince.value)
    inProvince = shops.value.filter((shop) => normalizeProvinceName(shop.province) === normalized)
  }

  const withDistance = inProvince.map((shop) => {
    let distanceKm = null
    if (userLocation.value && Number.isFinite(shop.latitude) && Number.isFinite(shop.longitude)) {
      distanceKm = calculateDistanceKm(userLocation.value.lat, userLocation.value.lng, shop.latitude, shop.longitude)
    }
    return { ...shop, distanceKm }
  })

  // Nearest first when we know the location; otherwise shops that have vehicles,
  // then the best rated, so the useful shops are the ones shown before "Show more".
  withDistance.sort((a, b) => {
    if (a.distanceKm !== null && b.distanceKm !== null) return a.distanceKm - b.distanceKm
    const stocked = (Number(b.vehicleCount) > 0) - (Number(a.vehicleCount) > 0)
    if (stocked) return stocked
    const rated = Number(b.rating || 0) - Number(a.rating || 0)
    if (rated) return rated
    return a.name.localeCompare(b.name)
  })

  return withDistance.map((shop, idx) => ({
    ...shop,
    isNearest: shop.distanceKm !== null && idx === 0,
  }))
})

// Show a handful of shops first; more on request.
const SHOP_PAGE_SIZE = 8
const visibleShopCount = ref(SHOP_PAGE_SIZE)
const visibleShops = computed(() => selectedProvinceShops.value.slice(0, visibleShopCount.value))
const remainingShops = computed(() => Math.max(0, selectedProvinceShops.value.length - visibleShopCount.value))
const showMoreShops = () => {
  visibleShopCount.value += SHOP_PAGE_SIZE
}
const showFewerShops = () => {
  visibleShopCount.value = SHOP_PAGE_SIZE
  document.querySelector('.shop-result-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
// A new search starts from the first page again.
watch(selectedProvince, () => {
  visibleShopCount.value = SHOP_PAGE_SIZE
})

// A steady colour per shop for its letter avatar.
const shopHue = (shop) =>
  [...String(shop?.name || '')].reduce((sum, ch) => sum + ch.charCodeAt(0), 0) % 360

const findProvinceByInput = (input) => {
  const normalizedInput = normalizeProvinceName(input)
  const exact = provinceOptions.value.find(
    (province) => normalizeProvinceName(province) === normalizedInput
  )
  if (exact) return exact
  const khExact = Object.keys(PROVINCE_KH_NAMES).find((p) => PROVINCE_KH_NAMES[p] === String(input).trim())
  if (khExact) return khExact
  return suggestions.value[0] || ''
}

const searchProvince = () => {
  if (activeSuggestion.value >= 0 && suggestions.value[activeSuggestion.value]) {
    selectSuggestion(suggestions.value[activeSuggestion.value])
    return
  }

  const query = provinceQuery.value.trim()
  if (!query) {
    clearSearch()
    return
  }

  const matched = findProvinceByInput(query)
  if (!matched) {
    searchError.value = t('shopFinderNoMatch', { query })
    hideSuggestions()
    return
  }
  selectSuggestion(matched)
}

const selectProvince = (province) => {
  searchError.value = ''
  if (!province || province === ALL_PROVINCES_KEY) {
    selectedProvince.value = ALL_PROVINCES_KEY
    provinceQuery.value = ''
    return
  }
  selectedProvince.value = province
  provinceQuery.value = provinceLabel(province)
}

const normalizeType = (raw) => {
  const t = String(raw || '').trim().toLowerCase()
  if (!t) return ''
  if (t.includes('car') || t.includes('suv')) return 'car'
  if (t.includes('bicy')) return 'bicycle'
  if (['motorbike', 'motorbikes', 'motor', 'moto', 'motorcycle', 'motorcycles', 'scooter', 'scooters', 'bike'].some(k => t.includes(k))) {
    return 'motorbike'
  }
  return t
}

const normalizeVehicle = (vehicle) => {
  const parsedPhotos = (() => {
    try {
      if (Array.isArray(vehicle.photos)) return vehicle.photos
      if (typeof vehicle.photos === 'string') return JSON.parse(vehicle.photos)
      return []
    } catch { return [] }
  })()

  let imageUrl = ''
  if (vehicle.image_url_full) imageUrl = vehicle.image_url_full
  else if (vehicle.photo_urls?.length) imageUrl = vehicle.photo_urls[0]
  else if (vehicle.image_url) imageUrl = vehicle.image_url
  else if (parsedPhotos.length) imageUrl = parsedPhotos[0]

  return {
    id: vehicle.id,
    name: vehicle.name || 'Unnamed',
    brand: vehicle.brand || '',
    model: vehicle.model || '',
    type: normalizeType(vehicle.type || vehicle.category || ''),
    price_per_day: Number(vehicle.price_per_day || vehicle.price || 0),
    fuel_type: vehicle.fuel_type || '',
    transmission: vehicle.transmission || '',
    status: vehicle.status || 'Available',
    imageUrl: resolveImageUrl(imageUrl),
    shop_id: Number(vehicle.shop_id),
    rating: Number(vehicle.rating ?? vehicle.average_rating ?? 0)
  }
}

const getApiOrigin = () => API_ORIGIN

const resolveImageUrl = (value) => {
  if (!value || typeof value !== 'string') return ''
  if (/^(https?:\/\/|data:|blob:)/i.test(value)) return value
  const clean = value.replace(/^\/+/, '')
  const origin = getApiOrigin()
  if (clean.startsWith('storage/')) return `${origin}/${clean}`
  return `${origin}/storage/${clean}`
}

// Map shop_id → shop for quick lookup
const shopMap = computed(() => {
  const map = {}
  shops.value.forEach(s => { map[s.id] = s })
  return map
})

// Vehicles grouped by shop within the selected province
const provinceVehicles = computed(() => {
  let provinceShopIdSet

  if (isAllMode.value) {
    // All shops
    provinceShopIdSet = new Set(shops.value.map(s => s.id))
  } else {
    const normalized = normalizeProvinceName(selectedProvince.value)
    // Get all shop IDs in this province
    const provinceShopIds = shops.value
      .filter(s => normalizeProvinceName(s.province) === normalized)
      .map(s => s.id)
    provinceShopIdSet = new Set(provinceShopIds)
  }

  // Filter vehicles belonging to those shops
  return vehicles.value
    .filter(v => provinceShopIdSet.has(v.shop_id))
    .map(v => ({ ...v, shop: shopMap.value[v.shop_id] || null }))
})

const availableVehiclesCount = computed(() => provinceVehicles.value.filter(v => String(v.status || '').toLowerCase() === 'available').length)

const loadShops = async () => {
  isLoading.value = true
  dataError.value = ''

  try {
    const response = await api.get('/shops', { params: { active_only: true, per_page: 500 } })
    shops.value = parseArrayPayload(response.data)
      .map((shop) => normalizeShop(shop))
      .filter((shop) => shop.status === 'active')

    if (!isAllMode.value && !shops.value.some((shop) => normalizeProvinceName(shop.province) === normalizeProvinceName(selectedProvince.value))) {
      selectedProvince.value = shops.value[0]?.province || ALL_PROVINCES_KEY
      provinceQuery.value = isAllMode.value ? '' : selectedProvince.value
    }
  } catch {
    dataError.value = t('loadShopsFailed')
  } finally {
    isLoading.value = false
  }
}

const loadVehicles = async () => {
  isLoadingVehicles.value = true
  try {
    const response = await vehicleApi.getAll({ per_page: 500 })
    const data = parseArrayPayload(response.data)
    vehicles.value = data.map(normalizeVehicle)
  } catch {
    vehicles.value = []
  } finally {
    isLoadingVehicles.value = false
  }
}

const enableLocation = () => {
  if (locating.value) return
  if (!navigator?.geolocation) {
    locationStatus.value = t('locationNotSupported')
    return
  }

  locating.value = true
  locationStatus.value = t('locationDetecting')


  navigator.geolocation.getCurrentPosition(
    (position) => {
      const nextLocation = {
        lat: Number(position.coords.latitude),
        lng: Number(position.coords.longitude),
      }
      const saved = saveLocationAccess(nextLocation)
      if (!saved) {
        locating.value = false
        locationStatus.value = t('locationCouldNotSave')
        return
      }
      userLocation.value = { lat: saved.lat, lng: saved.lng }
      locationStatus.value = t('locationDetected')
      locating.value = false
    },
    () => {
      locating.value = false
      locationStatus.value = t('locationCouldNotDetect')
    },
    { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
  )
}

const onLogout = async () => {
  await logoutUser()
  router.push('/login')
}

// Province banner images
const provinceBanners = {
  'Phnom Penh': 'https://images.pexels.com/photos/33871002/pexels-photo-33871002.jpeg',
  'Siem Reap': 'https://images.pexels.com/photos/11844578/pexels-photo-11844578.jpeg',
  'Preah Sihanouk': 'https://images.pexels.com/photos/1379944/pexels-photo-1379944.jpeg',
  'Kampot': 'https://images.pexels.com/photos/19525920/pexels-photo-19525920.jpeg',
  'Kep': 'https://images.pexels.com/photos/14774679/pexels-photo-14774679.png',
  'Battambang': 'https://images.pexels.com/photos/33529396/pexels-photo-33529396.jpeg',
  'Mondulkiri': 'https://images.pexels.com/photos/32257927/pexels-photo-32257927.jpeg',
  'Ratanakiri': 'https://images.pexels.com/photos/36416532/pexels-photo-36416532.jpeg',
  'Koh Kong': 'https://images.pexels.com/photos/12001663/pexels-photo-12001663.jpeg',
  'Kratie': 'https://images.pexels.com/photos/19063405/pexels-photo-19063405.jpeg',
  'Kandal': 'https://images.pexels.com/photos/36235065/pexels-photo-36235065.jpeg',
  'Kampong Cham': 'https://images.pexels.com/photos/34809450/pexels-photo-34809450.jpeg',
  'Stung Treng': 'https://images.pexels.com/photos/19063383/pexels-photo-19063383.jpeg',
  'Pursat': 'https://images.pexels.com/photos/34814739/pexels-photo-34814739.png',
  'Prey Veng': 'https://images.pexels.com/photos/34814741/pexels-photo-34814741.png',
  'default': 'https://images.pexels.com/photos/19063354/pexels-photo-19063354.jpeg'
}

const currentBanner = computed(() => isAllMode.value ? provinceBanners['default'] : (provinceBanners[selectedProvince.value] || provinceBanners['default']))

onMounted(async () => {
  await Promise.all([loadShops(), loadVehicles()])
  // The public home page links here with ?province=… from its search bar.
  const fromQuery = String(route.query.province || '').trim()
  const preset = fromQuery ? findProvinceByInput(fromQuery) : ''
  selectProvince(preset || (isAllMode.value ? ALL_PROVINCES_KEY : selectedProvince.value))
})
</script>

<template>
  <MobileCustomerLayout :show-back="false" :show-fab="false">
    <div class="customer-page">
      <UserNavbar
      :show-back-button="false"
      :show-fallback-message="false"
      @logout-request="onLogout"
    />

    <main class="customer-main">
      <!-- Hero Banner -->
      <section class="hero-banner-section" :style="{ backgroundImage: `linear-gradient(135deg, rgba(0,0,0,0.4), rgba(0,0,0,0.6)), url(${currentBanner})` }">
        <div class="hero-banner-content">
          <div class="hero-badge">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>{{ isAllMode ? 'Cambodia' : selectedProvince }}</span>
          </div>
          <h1>{{ isAllMode ? $t('allCambodia') : selectedProvince }}</h1>
          <p>{{ isAllMode ? $t('browseAllBranches') : $t('userDashboardDesc') }}</p>
          <div class="hero-stats">
            <div class="hero-stat">
              <span class="hero-stat-value">{{ selectedProvinceShops.length }}</span>
              <span class="hero-stat-label">{{ $t('branches') }}</span>
            </div>
            <div class="hero-stat-divider"></div>
            <div class="hero-stat">
              <span class="hero-stat-value">{{ provinceVehicles.length }}</span>
              <span class="hero-stat-label">{{ $t('vehicles') }}</span>
            </div>
            <div class="hero-stat-divider"></div>
            <div class="hero-stat">
              <span class="hero-stat-value">{{ availableVehiclesCount }}</span>
              <span class="hero-stat-label">{{ $t('available') }}</span>
            </div>
          </div>
        </div>
        <div class="hero-scroll-hint">
          <i class="fa-solid fa-chevron-down"></i>
        </div>
      </section>

      <!-- Search Explorer Card -->
      <section class="search-explorer-section">
        <div class="search-explorer-card">
          <div class="search-card-header">
            <div class="search-card-title">
              <h3 id="shop-finder-title">{{ $t('shopFinderTitle') }}</h3>
              <p>{{ $t('shopFinderHelp') }}</p>
            </div>
            <button type="button" class="location-btn-sm" :disabled="locating" @click="enableLocation">
              <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
              {{ locating ? $t('detecting') : $t('useMyLocation') }}
            </button>
          </div>

          <div class="search-card-body">
            <form class="search-input-row" role="search" aria-labelledby="shop-finder-title" @submit.prevent="searchProvince">
              <div class="search-input-container">
                <i class="fa-solid fa-location-dot search-icon" aria-hidden="true"></i>
                <input
                  ref="provinceSearchInput"
                  v-model="provinceQuery"
                  type="text"
                  class="search-input"
                  autocomplete="off"
                  spellcheck="false"
                  role="combobox"
                  aria-autocomplete="list"
                  aria-controls="province-suggestions"
                  :aria-expanded="suggestionsOpen ? 'true' : 'false'"
                  :aria-activedescendant="activeSuggestion >= 0 ? `province-option-${activeSuggestion}` : undefined"
                  :aria-label="$t('shopFinderPlaceholder')"
                  :placeholder="$t('shopFinderPlaceholder')"
                  @input="onSearchInput"
                  @focus="onSearchFocus"
                  @blur="hideSuggestions"
                  @keydown.down.prevent="moveSuggestion(1)"
                  @keydown.up.prevent="moveSuggestion(-1)"
                  @keydown.esc="hideSuggestions"
                />
                <button
                  v-if="provinceQuery || !isAllMode"
                  type="button"
                  class="search-clear-btn"
                  :aria-label="$t('shopFinderClear')"
                  :title="$t('shopFinderClear')"
                  @mousedown.prevent
                  @click="clearSearch"
                >
                  <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <transition name="fade">
                  <ul
                    v-if="suggestionsOpen"
                    id="province-suggestions"
                    class="suggestions-dropdown"
                    role="listbox"
                    :aria-label="$t('shopFinderSuggestions')"
                  >
                    <li
                      v-for="(province, idx) in suggestions"
                      :id="`province-option-${idx}`"
                      :key="province"
                      class="suggestion-item"
                      :class="{ active: idx === activeSuggestion, selected: province === selectedProvince }"
                      role="option"
                      :aria-selected="idx === activeSuggestion ? 'true' : 'false'"
                      @mousedown.prevent="selectSuggestion(province)"
                      @mouseenter="activeSuggestion = idx"
                    >
                      <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                      <span class="suggestion-name">{{ provinceLabel(province) }}</span>
                      <span class="suggestion-count">{{ $t('shopCountLabel', shopCountFor(province)) }}</span>
                    </li>
                  </ul>
                </transition>
              </div>
              <button type="submit" class="finder-submit-btn">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="finder-submit-btn-label">{{ $t('shopFinderSearchBtn') }}</span>
              </button>
            </form>

            <div class="search-status" aria-live="polite">
              <p v-if="searchError" class="error-note">{{ searchError }}</p>
              <p v-else-if="!isLoading" class="search-message">{{ resultLine }}</p>
              <p v-if="userLocation || locating || locationStatus !== $t('enableLocation')" class="location-status-box">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span>{{ locationStatus }}</span>
              </p>
            </div>
            <div v-if="dataError" class="error-note">{{ dataError }}</div>
          </div>
        </div>

      </section>

      <!-- Shop & Vehicle Results -->
      <section class="shop-result-section">
        <div class="section-header">
          <div class="section-header-left">
            <h2>{{ isAllMode ? $t('allBranches') : $t('ourBranchesIn', { province: selectedProvince }) }}</h2>
            <span class="vehicle-result-count">{{ selectedProvinceShops.length }} {{ $t('branches') }}</span>
          </div>
        </div>

        <p v-if="isLoading || isLoadingVehicles" class="empty-state">{{ $t('findingBranches') }}</p>
        <p v-else-if="selectedProvinceShops.length === 0" class="empty-state">
          {{ isAllMode ? $t('noBranchesAtAll') : $t('noBranchesYet', { province: selectedProvince }) }}
        </p>

        <template v-else>
          <!-- Shop Cards Grid -->
          <div class="branch-list">
            <article
              v-for="shop in visibleShops"
              :key="shop.id"
              class="branch-row"
              role="button"
              tabindex="0"
              @click="openShopVehicles(shop)"
              @keydown.enter="openShopVehicles(shop)"
            >
              <span class="branch-avatar" :style="{ '--avatar-hue': shopHue(shop) }" aria-hidden="true">
                <span>{{ String(shop.name || '?').trim().charAt(0).toUpperCase() }}</span>
                <img
                  v-if="resolveImageUrl(shop.img_url_full || shop.img_url)"
                  :src="resolveImageUrl(shop.img_url_full || shop.img_url)"
                  alt=""
                  loading="lazy"
                  @error="(e) => e.target.style.display='none'"
                />
              </span>
              <div class="branch-body">
                <h3>{{ shop.name }}</h3>
                <p v-if="shop.address || shop.location" class="branch-place">
                  <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                  <span>{{ shop.address || shop.location }}</span>
                </p>
                <div class="branch-meta">
                  <span v-if="shop.rating" class="branch-chip branch-chip--rating">
                    <i class="fa-solid fa-star" aria-hidden="true"></i> {{ shop.rating }}
                    <small v-if="shop.total_reviews">({{ shop.total_reviews }})</small>
                  </span>
                  <span v-if="shop.vehicleCount > 0" class="branch-chip">
                    <i class="fa-solid fa-motorcycle" aria-hidden="true"></i> {{ $t('vehicleCount', shop.vehicleCount) }}
                  </span>
                  <span v-if="shop.distanceKm !== null && Number.isFinite(shop.distanceKm)" class="branch-chip branch-chip--near">
                    <i class="fa-solid fa-location-arrow" aria-hidden="true"></i> {{ formatDistance(shop.distanceKm) }}
                  </span>
                </div>
              </div>
              <span class="branch-go" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
            </article>
          </div>

          <div v-if="selectedProvinceShops.length > SHOP_PAGE_SIZE" class="shops-more">
            <p class="shops-more__count">
              {{ $t('showingShopsOf', { shown: visibleShops.length, total: selectedProvinceShops.length }) }}
            </p>
            <button v-if="remainingShops > 0" type="button" class="shops-more__btn" @click="showMoreShops">
              {{ $t('showMoreShops', { count: Math.min(remainingShops, SHOP_PAGE_SIZE) }) }}
              <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </button>
            <button v-else type="button" class="shops-more__btn shops-more__btn--quiet" @click="showFewerShops">
              {{ $t('showFewerShops') }}
              <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
            </button>
          </div>
        </template>
      </section>

      <!-- Cambodia map: below the results, so shops come first -->
      <section class="search-explorer-section map-section">
        <!-- Cambodia SVG Map -->
        <div class="map-wrapper">
          <CambodiaMap
            :shops="shops"
            :selectedProvince="selectedProvince"
            @select-province="selectProvince"
          />
        </div>
      </section>
    </main>

    <CommonFooter />
  </div>
  </MobileCustomerLayout>
</template>

<style scoped>
/* Compact shop list (same look as the home page) */
.branch-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
  gap: 14px;
  margin-bottom: 24px;
}

.branch-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  cursor: pointer;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  background: #fff;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.branch-row:hover,
.branch-row:focus-visible {
  border-color: #bfdbfe;
  outline: none;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
  transform: translateY(-2px);
}

.branch-avatar {
  --avatar-hue: 215;
  position: relative;
  display: grid;
  flex: none;
  place-items: center;
  width: 64px;
  height: 64px;
  overflow: hidden;
  font-size: 1.5rem;
  font-weight: 800;
  color: hsl(var(--avatar-hue) 70% 40%);
  border-radius: 14px;
  background: hsl(var(--avatar-hue) 85% 94%);
}

.branch-avatar img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.branch-body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.branch-body h3 {
  margin: 0;
  overflow: hidden;
  font-size: 1.02rem;
  font-weight: 800;
  color: #0f172a;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.branch-place {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  margin: 0;
  font-size: 0.86rem;
  color: #64748b;
}

.branch-place i {
  color: #2563eb;
}

.branch-place span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.branch-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 2px;
}

.branch-meta:empty {
  display: none;
}

.branch-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  font-size: 0.76rem;
  font-weight: 700;
  color: #1e3a8a;
  border-radius: 999px;
  background: #eff6ff;
}

.branch-chip--rating {
  color: #92400e;
  background: #fffbeb;
}

.branch-chip--rating i {
  color: #f59e0b;
}

.branch-chip--near {
  color: #166534;
  background: #f0fdf4;
}

.branch-chip small {
  font-weight: 500;
  opacity: 0.75;
}

.branch-go {
  display: grid;
  flex: none;
  place-items: center;
  width: 34px;
  height: 34px;
  font-size: 0.8rem;
  color: #2563eb;
  border-radius: 50%;
  background: #eff6ff;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.branch-row:hover .branch-go {
  color: #fff;
  background: #2563eb;
}

.shops-more {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  margin: 4px 0 12px;
}

.shops-more__count {
  margin: 0;
  font-size: 0.86rem;
  color: #64748b;
}

.shops-more__btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 22px;
  font: inherit;
  font-size: 0.92rem;
  font-weight: 700;
  color: #fff;
  cursor: pointer;
  border: 0;
  border-radius: 999px;
  background: #2563eb;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.shops-more__btn:hover {
  background: #1d4ed8;
  transform: translateY(-1px);
}

.shops-more__btn--quiet {
  color: #2563eb;
  background: #eff6ff;
  box-shadow: none;
}

.shops-more__btn--quiet:hover {
  color: #fff;
}

.map-section {
  margin-top: 40px;
}

/* ── Hero Banner ── */
.hero-banner-section {
  position: relative;
  min-height: 320px;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  display: flex;
  align-items: flex-end;
  padding: 32px 24px 48px;
  color: #fff;
}
.hero-banner-content {
  position: relative;
  z-index: 2;
  max-width: 720px;
}
.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 16px;
  border-radius: 20px;
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255,255,255,0.25);
  font-size: 0.78rem;
  font-weight: 600;
  margin-bottom: 12px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.hero-banner-content h1 {
  font-size: 2.6rem;
  font-weight: 800;
  margin: 0 0 10px;
  line-height: 1.15;
  letter-spacing: -0.03em;
  text-shadow: 0 2px 12px rgba(0,0,0,0.35);
}
.hero-banner-content p {
  font-size: 1.05rem;
  opacity: 0.92;
  margin: 0 0 24px;
  line-height: 1.5;
  text-shadow: 0 1px 8px rgba(0,0,0,0.3);
  max-width: 560px;
}
.hero-stats {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}
.hero-stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.hero-stat-value {
  font-size: 1.5rem;
  font-weight: 800;
  line-height: 1;
}
.hero-stat-label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  opacity: 0.85;
}
.hero-stat-divider {
  width: 1px;
  height: 36px;
  background: rgba(255,255,255,0.35);
  border-radius: 1px;
}
.hero-scroll-hint {
  position: absolute;
  bottom: 16px;
  left: 50%;
  transform: translateX(-50%);
  animation: bounce-down 2s ease-in-out infinite;
  opacity: 0.8;
  font-size: 0.9rem;
}
@keyframes bounce-down {
  0%, 100% { transform: translateX(-50%) translateY(0); }
  50% { transform: translateX(-50%) translateY(6px); }
}

/* ── Search Explorer Card ── */
.search-explorer-section {
  margin-top: -28px;
  position: relative;
  z-index: 10;
  padding: 0 20px 28px;
}
.search-explorer-card {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 10px 40px rgba(0,0,0,0.08), 0 1px 3px rgba(0,0,0,0.04);
  border: 1px solid #e2e8f0;
  overflow: visible; /* let the province suggestions drop below the card */
  position: relative;
  z-index: 5;
}
.search-card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 20px 24px 0;
  gap: 16px;
}
.search-card-title {
  min-width: 0;
}
.search-card-title h3 {
  margin: 0 0 4px;
  font-size: 1.1rem;
  font-weight: 700;
  color: #0f172a;
}
.search-card-title p {
  margin: 0;
  font-size: 0.86rem;
  color: #64748b;
  line-height: 1.5;
}
.search-status {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px 16px;
  flex-wrap: wrap;
  min-height: 20px;
}
.location-status-box {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  font-size: 0.8rem;
  color: #64748b;
}
.location-status-box i {
  color: #2563eb;
}
.location-btn-sm {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background: #fff;
  color: #334155;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}
.location-btn-sm:hover:not(:disabled) {
  border-color: var(--ud-primary, #2563eb);
  color: var(--ud-primary, #2563eb);
  background: var(--ud-primary-bg, #eff6ff);
}
.location-btn-sm:focus-visible,
.search-clear-btn:focus-visible,
.finder-submit-btn:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 2px;
}
.location-btn-sm:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}
.search-card-body {
  padding: 18px 24px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.search-input-row {
  display: flex;
  gap: 10px;
}
.search-input-container {
  flex: 1;
  position: relative;
  display: flex;
  align-items: center;
}
.search-icon {
  position: absolute;
  left: 16px;
  color: #94a3b8;
  font-size: 0.95rem;
  pointer-events: none;
  z-index: 2;
}
.search-input {
  width: 100%;
  padding: 14px 44px 14px 44px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  font-size: 0.95rem;
  font-family: inherit;
  outline: none;
  transition: all 0.2s ease;
  background: #f8fafc;
  color: #0f172a;
}
.search-input:focus {
  border-color: var(--ud-primary, #2563eb);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
}
.search-clear-btn {
  position: absolute;
  right: 10px;
  width: 28px;
  height: 28px;
  border-radius: 8px;
  border: none;
  background: #e2e8f0;
  color: #475569;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  transition: all 0.15s ease;
}
.search-clear-btn:hover {
  background: #cbd5e1;
  color: #1e293b;
}
.suggestions-dropdown {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0,0,0,0.12), 0 2px 6px rgba(0,0,0,0.06);
  z-index: 50;
  margin: 0;
  padding: 6px;
  list-style: none;
  max-height: 320px;
  overflow-y: auto;
}
.suggestion-item {
  width: 100%;
  border-radius: 8px;
  padding: 12px 16px;
  border: none;
  background: #fff;
  color: #334155;
  font-family: inherit;
  font-size: 0.9rem;
  font-weight: 500;
  cursor: pointer;
  text-align: left;
  display: flex;
  align-items: center;
  gap: 10px;
  transition: background 0.15s ease;
}
.suggestion-item.active {
  background: var(--ud-primary-bg, #eff6ff);
  color: var(--ud-primary, #2563eb);
  outline: none;
}
.suggestion-item i {
  color: #94a3b8;
  font-size: 0.85rem;
}
.suggestion-item.active i,
.suggestion-item.selected i {
  color: var(--ud-primary, #2563eb);
}
.suggestion-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.suggestion-count {
  flex-shrink: 0;
  font-size: 0.75rem;
  font-weight: 600;
  color: #64748b;
  background: #f1f5f9;
  border-radius: 999px;
  padding: 2px 10px;
}
.suggestion-item.active .suggestion-count {
  background: #dbeafe;
  color: #1d4ed8;
}
.suggestion-item.selected .suggestion-name {
  font-weight: 700;
}
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
.finder-submit-btn {
  gap: 8px;
  padding: 0 20px;
  height: 50px;
  font-family: inherit;
  font-weight: 600;
  font-size: 0.95rem;
  border-radius: 12px;
  border: none;
  background: var(--ud-primary, #2563eb);
  color: #fff;
  cursor: pointer;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.finder-submit-btn:hover {
  background: #1d4ed8;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(37,99,235,0.3);
}
.search-message {
  margin: 0;
  font-size: 0.85rem;
  color: #475569;
  font-weight: 500;
}
.error-note {
  margin: 0;
  font-size: 0.85rem;
  color: #dc2626;
}

/* ── Map Wrapper ── */
.map-wrapper {
  margin-top: 16px;
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

/* ── Section Header ── */
.section-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.section-header-left {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.section-header-left h2 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #0f172a;
}
.vehicle-result-count {
  font-size: 0.88rem;
  color: #64748b;
  font-weight: 500;
}

/* ── Shop Cards Grid ── */
.shops-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
  margin-bottom: 28px;
}

.shop-card {
  background: #fff;
  border-radius: 18px;
  border: 1px solid #e2e8f0;
  cursor: pointer;
  transition: all 0.25s ease;
  display: flex;
  flex-direction: column;
  box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  overflow: hidden;
}

.shop-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(0,0,0,0.1);
  border-color: var(--ud-primary, #2563eb);
}

.shop-card.active {
  border-color: var(--ud-primary, #2563eb);
  box-shadow: 0 8px 28px rgba(37,99,235,0.18);
}

.shop-card-img {
  position: relative;
  height: 160px;
  background: #f1f5f9;
  overflow: hidden;
}

.shop-card-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}

.shop-card:hover .shop-card-img img {
  transform: scale(1.05);
}

.shop-card-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  color: #cbd5e1;
  background: linear-gradient(135deg, #f8fafc, #f1f5f9);
}

.shop-card-badges {
  position: absolute;
  top: 10px;
  left: 10px;
  right: 10px;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  z-index: 2;
}

.shop-distance-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border-radius: 8px;
  background: rgba(255,255,255,0.95);
  backdrop-filter: blur(6px);
  color: #16a34a;
  font-size: 0.75rem;
  font-weight: 700;
  border: 1px solid rgba(255,255,255,0.3);
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.shop-distance-badge i {
  font-size: 0.65rem;
}

.shop-vehicle-count-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border-radius: 8px;
  background: rgba(255,255,255,0.95);
  backdrop-filter: blur(6px);
  color: #2563eb;
  font-size: 0.75rem;
  font-weight: 700;
  border: 1px solid rgba(255,255,255,0.3);
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.shop-vehicle-count-badge i {
  font-size: 0.65rem;
}

.shop-card-body {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
}

.shop-card-body h3 {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.35;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-line-orient: vertical;
  overflow: hidden;
}

.shop-address {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  font-size: 0.82rem;
  color: #64748b;
  font-weight: 500;
  margin: 0;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-line-orient: vertical;
  overflow: hidden;
}

.shop-address i {
  color: #94a3b8;
  font-size: 0.75rem;
  margin-top: 2px;
  flex-shrink: 0;
}

.shop-card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: 4px;
}

.shop-rating {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.82rem;
  color: #f59e0b;
  font-weight: 600;
}

.shop-rating i {
  font-size: 0.72rem;
}

.shop-rating small {
  color: #94a3b8;
  font-weight: 500;
}

.shop-view-vehicles {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.78rem;
  color: var(--ud-primary, #2563eb);
  font-weight: 600;
}

.shop-view-vehicles i {
  font-size: 0.65rem;
  transition: transform 0.2s ease;
}

.shop-card:hover .shop-view-vehicles i {
  transform: translateX(3px);
}

/* ── Selected Shop Vehicles ── */


/* ── Responsive ── */
@media (max-width: 768px) {
  .hero-banner-section {
    min-height: 260px;
    padding: 24px 18px 36px;
  }
  .hero-banner-content h1 {
    font-size: 2rem;
  }
  .hero-stats {
    gap: 12px;
  }
  .hero-stat-value {
    font-size: 1.25rem;
  }
  .search-explorer-section {
    margin-top: -20px;
    padding: 0 14px 20px;
  }
  .search-card-header {
    padding: 14px 18px 12px;
  }
  .search-card-body {
    padding: 14px 18px 16px;
  }
  .search-card-header {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }
  .location-btn-sm {
    align-self: flex-start;
  }
  .shops-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  .shop-card-img {
    height: 140px;
  }
  .shop-card-body {
    padding: 14px 16px;
  }
  .section-header {
    flex-direction: column;
    gap: 12px;
  }
}
@media (max-width: 480px) {
  .finder-submit-btn {
    width: 50px;
    padding: 0;
  }
  .finder-submit-btn-label {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
  }
  .hero-banner-section {
    min-height: 220px;
    padding: 20px 16px 28px;
  }
  .hero-banner-content h1 {
    font-size: 1.7rem;
  }
  .hero-banner-content p {
    font-size: 0.9rem;
  }
  .shop-card-body h3 {
    font-size: 0.95rem;
  }
  .shop-card-badges {
    top: 8px;
    left: 8px;
    right: 8px;
    gap: 6px;
  }
  .shop-distance-badge,
  .shop-vehicle-count-badge {
    font-size: 0.7rem;
    padding: 3px 8px;
  }
}
</style>
