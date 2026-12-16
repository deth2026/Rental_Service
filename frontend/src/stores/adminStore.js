import { defineStore } from 'pinia'
import { ref } from 'vue'
import api, { shopApi } from '../services/api.js'

// Single source of truth for which bookings count as revenue across the admin panel.
// Pending and cancelled bookings never count.
export const REVENUE_STATUSES = ['paid', 'confirmed', 'completed']
export const isRevenueBooking = (booking) =>
  REVENUE_STATUSES.includes(String(booking?.status || '').toLowerCase())

export const useAdminStore = defineStore('admin', () => {
  // Stats refs
  const totals = ref({ totalUsers: 0, totalShops: 0, totalVehicles: 0, totalBookings: 0 })
  const trends = ref({ users: 0, shops: 0, vehicles: 0, bookings: 0, revenue: 0 })
  // Raw 7-day window counts, so the UI can hide a trend chip when both windows are empty.
  const trendWindows = ref({})
  const bookingGrossByDay = ref([])
  const paymentTotal = ref(0)
  const vehicleTypeCounts = ref({ motorbike: 0, bicycle: 0, car: 0, other: 0 })
  const recentShops = ref([])
  
  // Loading / error state
  const isLoading = ref(false)
  const loadError = ref('')
  const hasLoaded = ref(false)

  // Data state
  const state = ref({ vehicles: [], shops: [], users: [], bookings: [], source: 'api' })
  
  // Performance: Cache timestamp
  const lastLoad = ref(0)
  const CACHE_TTL = 30000 // 30 seconds cache

  const formatted = {
    fmtNumber: (num) => new Intl.NumberFormat().format(num || 0),
    fmtMoneyCompact: (num) => new Intl.NumberFormat('en-US', {
      style: 'currency', currency: 'USD', notation: 'compact'
    }).format(num || 0)
  }

  const toAmount = (booking) => Number(
    booking?.total_amount ??
    booking?.total_price ??
    booking?.price ??
    booking?.gross_amount ??
    booking?.amount ??
    0
  ) || 0

  const toDate = (value) => {
    if (!value) return null
    const d = new Date(value)
    return Number.isNaN(d.getTime()) ? null : d
  }

  const percentageTrend = (current, previous) => {
    const prev = Number(previous || 0)
    const curr = Number(current || 0)
    if (prev <= 0) return curr > 0 ? 100 : 0
    return Math.round(((curr - prev) / prev) * 100)
  }

  const recalculateTotals = () => {
    totals.value = {
      totalUsers: state.value.users.length,
      totalShops: state.value.shops.length,
      totalVehicles: state.value.vehicles.length,
      totalBookings: state.value.bookings.length
    }
  }

  const refreshRecentShops = () => {
    recentShops.value = [...state.value.shops]
      .sort((a, b) => (b.id || 0) - (a.id || 0))
      .slice(0, 5)
  }

  const upsertById = (items, item) => {
    if (!item || item.id == null) return items
    const id = Number(item.id)
    const idx = items.findIndex((x) => Number(x.id) === id)
    if (idx === -1) return [item, ...items]
    const clone = [...items]
    clone[idx] = { ...clone[idx], ...item }
    return clone
  }

  /**
   * Optimized load function with caching and efficient data processing using api.js
   */
  const load = async (options = {}) => {
    const now = Date.now()
    if (!options.force && now - lastLoad.value < CACHE_TTL && state.value.shops.length > 0) {
      return // Use cached data
    }

    isLoading.value = true
    loadError.value = ''
    try {
      // Parallel fetch for speed using api instance
      const [usersRes, shopsRes, vehiclesRes, bookingsRes] = await Promise.allSettled([
        api.get('/users'),
        // Admin totals need every record, not just the first page.
        api.get('/shops', { params: { per_page: 500 } }),
        api.get('/vehicles', { params: { per_page: 500 } }),
        api.get('/bookings', { params: { per_page: 500 } })
      ])

      const failed = [usersRes, shopsRes, vehiclesRes, bookingsRes].filter((r) => r.status === 'rejected')
      if (failed.length) {
        const first = failed[0].reason
        loadError.value = first?.response?.data?.message || first?.message || 'Failed to load data'
      }
      // Keep previously loaded data for any request that failed instead of blanking it.
      const prev = state.value

      // Batch state updates to minimize reactivity triggers
      const nextState = { users: prev.users, shops: prev.shops, vehicles: prev.vehicles, bookings: prev.bookings, source: 'api' }

      if (usersRes.status === 'fulfilled') {
        const data = usersRes.value.data
        nextState.users = Array.isArray(data) ? data : (data.data || [])
      }
      if (shopsRes.status === 'fulfilled') {
        const data = shopsRes.value.data
        nextState.shops = Array.isArray(data) ? data : (data.data || [])
      }
      if (vehiclesRes.status === 'fulfilled') {
        const data = vehiclesRes.value.data
        nextState.vehicles = Array.isArray(data) ? data : (data.data || [])
      }
      if (bookingsRes.status === 'fulfilled') {
        const data = bookingsRes.value.data
        nextState.bookings = Array.isArray(data) ? data : (data.data || [])
      }

      // Normalize booking fields so all admin pages can read consistent values.
      nextState.bookings = nextState.bookings.map((booking) => {
        const amount = toAmount(booking)
        const totalDays = Number(booking.total_days ?? booking.days ?? 1) || 1
        return {
          ...booking,
          total_amount: amount,
          total_price: Number(booking.total_price ?? amount) || amount,
          price: Number(booking.price ?? amount) || amount,
          gross_amount: Number(booking.gross_amount ?? amount) || amount,
          days: totalDays,
          total_days: totalDays,
        }
      })

      // Single-pass data processing for stats
      const counts = { motorbike: 0, bicycle: 0, car: 0, other: 0 }
      nextState.vehicles.forEach(v => {
        const t = (v.type || v.vehicle_type || '').toLowerCase()
        if (t.includes('bike') && !t.includes('bicycle')) counts.motorbike++
        else if (t.includes('bicycle')) counts.bicycle++
        else if (t.includes('car')) counts.car++
        else counts.other++
      })

      // Revenue Calculation (Last 7 Days) - Only count bookings with paid/completed status
      const today = new Date()
      const grossByDayMap = new Map()
      for (let i = 0; i < 7; i++) {
        const d = new Date(today); d.setDate(d.getDate() - i)
        grossByDayMap.set(d.toISOString().split('T')[0], { val: 0, label: d.toLocaleDateString('en-US', { weekday: 'short' }) })
      }

      nextState.bookings.forEach(b => {
        if (isRevenueBooking(b)) {
          const bDate = String(b.start_date || b.created_at || '').split(' ')[0]
          if (grossByDayMap.has(bDate)) {
            const entry = grossByDayMap.get(bDate)
            entry.val += toAmount(b)
          }
        }
      })

      // Dynamic trend tracking based on latest 7 days vs previous 7 days
      const nowDate = new Date()
      const currentStart = new Date(nowDate); currentStart.setDate(currentStart.getDate() - 6)
      const previousStart = new Date(nowDate); previousStart.setDate(previousStart.getDate() - 13)

      const isCurrentWindow = (d) => d && d >= currentStart
      const isPreviousWindow = (d) => d && d >= previousStart && d < currentStart

      const usersCurrent = nextState.users.filter((u) => isCurrentWindow(toDate(u.created_at))).length
      const usersPrevious = nextState.users.filter((u) => isPreviousWindow(toDate(u.created_at))).length

      const shopsCurrent = nextState.shops.filter((s) => isCurrentWindow(toDate(s.created_at))).length
      const shopsPrevious = nextState.shops.filter((s) => isPreviousWindow(toDate(s.created_at))).length

      const vehiclesCurrent = nextState.vehicles.filter((v) => isCurrentWindow(toDate(v.created_at))).length
      const vehiclesPrevious = nextState.vehicles.filter((v) => isPreviousWindow(toDate(v.created_at))).length

      const bookingsCurrent = nextState.bookings.filter((b) => isCurrentWindow(toDate(b.start_date || b.created_at))).length
      const bookingsPrevious = nextState.bookings.filter((b) => isPreviousWindow(toDate(b.start_date || b.created_at))).length

      const revenueCurrent = nextState.bookings
        .filter((b) => isRevenueBooking(b) && isCurrentWindow(toDate(b.start_date || b.created_at)))
        .reduce((sum, b) => sum + toAmount(b), 0)
      const revenuePrevious = nextState.bookings
        .filter((b) => isRevenueBooking(b) && isPreviousWindow(toDate(b.start_date || b.created_at)))
        .reduce((sum, b) => sum + toAmount(b), 0)

      // Update refs once all processing is done
      state.value = nextState
      recalculateTotals()
      vehicleTypeCounts.value = counts
      bookingGrossByDay.value = Array.from(grossByDayMap.entries())
        .map(([key, entry]) => ({ key, value: entry.val, label: entry.label }))
        .reverse()

      paymentTotal.value = nextState.bookings
        .filter(isRevenueBooking)
        .reduce((sum, b) => sum + toAmount(b), 0)

      trends.value = {
        users: percentageTrend(usersCurrent, usersPrevious),
        shops: percentageTrend(shopsCurrent, shopsPrevious),
        vehicles: percentageTrend(vehiclesCurrent, vehiclesPrevious),
        bookings: percentageTrend(bookingsCurrent, bookingsPrevious),
        revenue: percentageTrend(revenueCurrent, revenuePrevious)
      }
      trendWindows.value = {
        users: { current: usersCurrent, previous: usersPrevious },
        shops: { current: shopsCurrent, previous: shopsPrevious },
        vehicles: { current: vehiclesCurrent, previous: vehiclesPrevious },
        bookings: { current: bookingsCurrent, previous: bookingsPrevious },
        revenue: { current: revenueCurrent, previous: revenuePrevious }
      }

      refreshRecentShops()

      // Only cache a fully successful load so a retry actually refetches.
      if (!failed.length) lastLoad.value = now
      hasLoaded.value = true
    } catch (error) {
      console.error('Admin Store Load Error:', error)
      loadError.value = error?.message || 'Failed to load data'
    } finally {
      isLoading.value = false
    }
  }

  // Whether a trend chip has anything meaningful to show.
  const hasTrend = (key) => {
    if (isLoading.value && !hasLoaded.value) return false
    const w = trendWindows.value[key]
    return !!w && (Number(w.current) > 0 || Number(w.previous) > 0)
  }

  const setShopStatus = async (shopId, status) => {
    try {
      const response = await api.put(`/shops/${shopId}`, { status })
      const updated = response.data?.data || response.data
      if (updated?.id != null) {
        state.value = {
          ...state.value,
          shops: upsertById(state.value.shops, updated)
        }
        refreshRecentShops()
      }
    } catch (error) {
      console.error('Failed to update shop status:', error)
      throw error
    }
  }

  const updateShop = async (shopId, shopData) => {
    try {
      // If the payload is FormData, use shopApi.update which handles multipart + _method shim
      let response
      if (typeof FormData !== 'undefined' && shopData instanceof FormData) {
        response = await shopApi.update(shopId, shopData)
      } else {
        response = await api.put(`/shops/${shopId}`, shopData)
      }
      const updated = response.data?.data || response.data
      if (updated?.id != null) {
        state.value = {
          ...state.value,
          shops: upsertById(state.value.shops, updated)
        }
        refreshRecentShops()
      }
      return updated
    } catch (error) {
      console.error('Update shop failed:', error)
      throw error
    }
  }

  const createShop = async (shopData) => {
    try {
      let response
      if (typeof FormData !== 'undefined' && shopData instanceof FormData) {
        response = await shopApi.create(shopData)
      } else {
        response = await api.post('/shops', shopData)
      }
      const created = response.data?.data || response.data
      if (created?.id != null) {
        state.value = {
          ...state.value,
          shops: [created, ...state.value.shops]
        }
        recalculateTotals()
        refreshRecentShops()
      }
      return created
    } catch (error) {
      console.error('Create shop failed:', error)
      throw error
    }
  }

  const addUser = async (userData) => {
    try {
      const response = await api.post('/users', userData)
      const created = response.data?.data || response.data
      if (created?.id != null) {
        state.value = {
          ...state.value,
          users: [created, ...state.value.users]
        }
        recalculateTotals()
      }
      return created
    } catch (error) {
      console.error('Failed to add user:', error)
      throw error
    }
  }

  const updateUser = async (userId, userData) => {
    try {
      const response = await api.put(`/users/${userId}`, userData)
      const updated = response.data?.data || response.data
      if (updated?.id != null) {
        state.value = {
          ...state.value,
          users: upsertById(state.value.users, updated)
        }
      }
      return updated
    } catch (error) {
      console.error('Failed to update user:', error)
      throw error
    }
  }

  const deleteUser = async (userId) => {
    try {
      await api.delete(`/users/${userId}`)
      const id = Number(userId)
      state.value = {
        ...state.value,
        users: state.value.users.filter((u) => Number(u.id) !== id)
      }
      recalculateTotals()
    } catch (error) {
      console.error('Failed to delete user:', error)
      throw error
    }
  }

  const deleteShop = async (shopId) => {
    try {
      await api.delete(`/shops/${shopId}`)
      const id = Number(shopId)
      state.value = {
        ...state.value,
        shops: state.value.shops.filter((s) => Number(s.id) !== id)
      }
      recalculateTotals()
      refreshRecentShops()
    } catch (error) {
      console.error('Failed to delete shop:', error)
      throw error
    }
  }

  const deleteVehicle = async (vehicleId) => {
    try {
      await api.delete(`/vehicles/${vehicleId}`)
      await load({ force: true })
    } catch (error) {
      console.error('Failed to delete vehicle:', error)
      throw error
    }
  }

  const deleteBooking = async (bookingId) => {
    try {
      await api.delete(`/bookings/${bookingId}`)
      await load({ force: true })
    } catch (error) {
      console.error('Failed to delete booking:', error)
      throw error
    }
  }

  return {
    totals, trends, trendWindows, hasTrend, isLoading, loadError, hasLoaded, toAmount, bookingGrossByDay, vehicleTypeCounts, paymentTotal,
    state, recentShops, formatted, load, setShopStatus, updateShop, addUser, updateUser, deleteUser, deleteShop, deleteVehicle, deleteBooking
  }
})
