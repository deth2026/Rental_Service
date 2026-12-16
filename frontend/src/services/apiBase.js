// Single source of truth for where the Laravel backend lives.
// Dev: VITE_API_BASE_URL may be unset → relative '/api' handled by the Vite proxy.
// Prod (Firebase): VITE_API_BASE_URL=https://rental-service-f77n.onrender.com/api
export const API_BASE = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '')

// Origin of the backend (no /api suffix). Empty string means "same origin".
export const API_ORIGIN = API_BASE.replace(/\/api$/, '')
