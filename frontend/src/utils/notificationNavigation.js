const currentRole = () => {
  try {
    const raw = localStorage.getItem('user');
    return raw ? JSON.parse(raw)?.role || 'customer' : 'customer';
  } catch {
    return 'customer';
  }
};

const isType = (value, type) => String(value || '').toLowerCase().endsWith(type);

/**
 * Navigate to the page a notification is about.
 * Only pushes routes that exist in router/index.js. Returns false when the
 * notification has no destination so the caller can decide what to do.
 */
export function navigateFromNotification(router, item) {
  if (!item || !router) return false;

  const role = currentRole();

  if (item.type === 'coupon') {
    if (role === 'shop_owner') {
      router.push({ name: 'dashboard' });
      return true;
    }
    if (role === 'admin') {
      router.push({ name: 'admin-coupons' });
      return true;
    }
    const shopId =
      item.shopId ||
      item.relatedModel?.shop_id ||
      item.data?.shop_id ||
      null;
    if (shopId) {
      router.push({ name: 'shop-vehicles', params: { id: String(shopId) } });
    } else {
      router.push({ name: 'view_shop' });
    }
    return true;
  }

  const bookingId =
    (item.related && isType(item.related.type, 'booking') && item.related.id) ||
    (item.relatedModel && isType(item.relatedModel.type, 'booking') && item.relatedModel.id) ||
    item.bookingId ||
    item.data?.bookingId;

  if (bookingId) {
    if (role === 'shop_owner') {
      router.push({ name: 'dashboard' });
    } else if (role === 'admin') {
      router.push({ name: 'admin-bookings' });
    } else {
      router.push({ name: 'my-bookings', query: { booking: String(bookingId) } });
    }
    return true;
  }

  return false;
}
