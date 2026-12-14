  /* ==========================================================================
     1. APPLICATION STATE
     ========================================================================== */
  export const addressStorageKey = window.LINKSUPPLY_USER?.id
    ? `linksupply_addresses_${window.LINKSUPPLY_USER.id}`
    : null;

  const bodyScrollLocks = new Set();
  const bodyScrollUnlockTimers = new Map();
  let originalBodyScrollStyles = null;

  export const setBodyScrollLock = (owner, shouldLock) => {
    const body = document.body;

    if (shouldLock) {
      const unlockTimer = bodyScrollUnlockTimers.get(owner);
      if (unlockTimer) {
        clearTimeout(unlockTimer);
        bodyScrollUnlockTimers.delete(owner);
      }

      if (bodyScrollLocks.has(owner)) {
        return;
      }

      if (bodyScrollLocks.size === 0) {
        originalBodyScrollStyles = {
          overflow: body.style.overflow,
          paddingRight: body.style.paddingRight,
        };
        const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
        const currentPaddingRight = Number.parseFloat(getComputedStyle(body).paddingRight) || 0;

        body.style.overflow = 'hidden';
        if (scrollbarWidth > 0) {
          body.style.paddingRight = `${currentPaddingRight + scrollbarWidth}px`;
        }
      }

      bodyScrollLocks.add(owner);
      return;
    }

    if (!bodyScrollLocks.has(owner)) {
      return;
    }

    const unlockTimer = bodyScrollUnlockTimers.get(owner);
    if (unlockTimer) {
      clearTimeout(unlockTimer);
    }

    bodyScrollUnlockTimers.set(owner, setTimeout(() => {
      bodyScrollUnlockTimers.delete(owner);
      if (!bodyScrollLocks.delete(owner) || bodyScrollLocks.size > 0) {
        return;
      }

      body.style.overflow = originalBodyScrollStyles?.overflow || '';
      body.style.paddingRight = originalBodyScrollStyles?.paddingRight || '';
      originalBodyScrollStyles = null;
    }, 350));
  };

  export const state = {
    products: [],
    filteredProducts: [],
    productsLoading: true,
    productsError: false,
    productsMessage: '',
    categories: [],
    siteLoading: true,
    siteError: false,
    siteMessage: '',
    notifications: [],
    notificationList: null,
    notificationBadge: null,
    locationDropdown: null,
    currentCategory: 'all',
    currentLocation: 'all',
    searchQuery: '',
    currentSort: 'default',
    isExpanded: false,
    initialVisibleCount: 24,
    cart: JSON.parse(localStorage.getItem('linksupply_cart') || '[]'),
    addresses: addressStorageKey
      ? JSON.parse(localStorage.getItem(addressStorageKey) || '[]')
      : [],
    unreadNotifications: 0
  };

  /* ==========================================================================
     2. UTILITY HELPERS
     ========================================================================== */
  export const formatIDR = (number) => {
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
    }).format(number);
  };

  export const saveCartToStorage = () => {
    localStorage.setItem('linksupply_cart', JSON.stringify(state.cart));
  };

  export const escapeHtml = (unsafe) => {
    return unsafe
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  };
