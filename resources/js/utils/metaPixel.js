function configuredPixelId() {
  return typeof window !== 'undefined' ? window.toriMetaPixelId : null;
}

export function initMetaPixel() {
  const pixelId = configuredPixelId();
  if (!pixelId || typeof window === 'undefined' || window.fbq) return;

  const fbq = function () {
    if (fbq.callMethod) {
      fbq.callMethod.apply(fbq, arguments);
    } else {
      fbq.queue.push(arguments);
    }
  };

  fbq.queue = [];
  fbq.loaded = true;
  fbq.version = '2.0';
  window.fbq = fbq;
  window._fbq = fbq;

  const script = document.createElement('script');
  script.async = true;
  script.src = 'https://connect.facebook.net/en_US/fbevents.js';
  document.head.appendChild(script);

  fbq('init', pixelId);
}

export function trackMetaEvent(eventName, parameters = {}, options = {}) {
  if (!configuredPixelId()) return;
  initMetaPixel();
  if (typeof window.fbq === 'function') {
    window.fbq('track', eventName, parameters, options);
  }
}

export function trackMetaPageView() {
  trackMetaEvent('PageView');
}

function productDetails(item) {
  const product = item?.product || item || {};
  const id = item?.product_id ?? product.id ?? product.product_id;
  if (id === undefined || id === null) return null;

  const quantity = Math.max(1, Number(item?.quantity ?? 1) || 1);
  const price = Number(
    item?.price ?? product.price ?? product.selling_price ?? product.sale_price ?? product.final_price ?? 0,
  ) || 0;

  return {
    id: String(id),
    quantity,
    item_price: price,
  };
}

function contentParameters(items, value) {
  const contents = (items || []).map(productDetails).filter(Boolean);
  return {
    content_type: 'product',
    content_ids: contents.map((item) => item.id),
    contents,
    num_items: contents.reduce((total, item) => total + item.quantity, 0),
    currency: 'BDT',
    value: Number(value) || 0,
  };
}

export function trackMetaViewContent(product) {
  const content = productDetails(product);
  if (!content) return;

  trackMetaEvent('ViewContent', {
    ...contentParameters([product], content.item_price),
    content_name: product.name || product.product_name || '',
  });
}

export function trackMetaAddToCart(product) {
  const content = productDetails(product);
  if (!content) return;
  trackMetaEvent('AddToCart', contentParameters([product], content.item_price * content.quantity));
}

export function trackMetaInitiateCheckout(items, value) {
  if (!items?.length) return;
  trackMetaEvent('InitiateCheckout', contentParameters(items, value));
}

export function trackMetaPurchase(order) {
  const orderId = order?.order_no ?? order?.id;
  if (!orderId || !configuredPixelId()) return;

  const storageKey = `tori_meta_purchase_${orderId}`;
  try {
    if (window.localStorage.getItem(storageKey)) return;
  } catch (_) {
    // Continue tracking if browser storage is unavailable.
  }

  const items = order.products || order.items || [];
  const value = Number(order.total ?? order.grand_total ?? 0) || 0;
  trackMetaEvent('Purchase', contentParameters(items, value), { eventID: String(orderId) });

  try {
    window.localStorage.setItem(storageKey, '1');
  } catch (_) {
    // Purchase tracking still works when browser storage is unavailable.
  }
}
