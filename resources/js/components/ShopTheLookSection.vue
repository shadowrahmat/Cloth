<template>
  <section
    ref="trackRef"
    aria-label="Shop the Look — The Art of Winter"
    class="stl-track relative w-full bg-[#F7F5F0] text-neutral-900 antialiased pt-16 sm:pt-20 lg:pt-24 lg:h-[340vh]"
  >
    <div
      ref="stageViewportRef"
      :class="[
        'stl-viewport hm-wrap w-full lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] lg:py-5 flex items-stretch',
        isEntered ? 'is-entered' : '',
      ]"
    >
      <div
        class="w-full grid grid-cols-1 lg:grid-cols-12 overflow-hidden rounded-[24px] lg:rounded-[28px] border border-[#E5DED3] bg-white shadow-[0_24px_64px_-32px_rgba(17,17,17,0.14)]"
      >
        <!-- Left Panel: Organized 2x2 Real Store Products -->
        <aside
          class="order-2 lg:order-1 lg:col-span-5 xl:col-span-4 bg-white border-t lg:border-t-0 lg:border-r border-[#EAE4DA] flex flex-col justify-between p-5 sm:p-6 lg:h-full lg:min-h-0"
        >
          <div class="flex flex-col min-h-0 flex-1">
            <!-- Top Look Header & Quick Look Selector -->
            <div class="flex items-start justify-between gap-3 mb-4 pb-3 border-b border-neutral-100 shrink-0">
              <div class="min-w-0">
                <p class="text-[10px] font-semibold tracking-[0.2em] uppercase text-[#8C7F6E]">
                  Look {{ formattedIndex }} &middot; {{ activeLook.tag }}
                </p>
                <p class="text-sm font-semibold text-neutral-950 mt-0.5 truncate">
                  {{ activeLook.name }}
                </p>
              </div>

              <!-- Compact Look Switcher Pills -->
              <div class="flex items-center gap-1 shrink-0 pt-0.5" role="tablist" aria-label="Select look">
                <button
                  v-for="(look, idx) in looks"
                  :key="look.id"
                  type="button"
                  role="tab"
                  :aria-selected="activeIndex === idx"
                  :aria-label="`Look 0${idx + 1}`"
                  @click="selectLook(idx)"
                  :class="[
                    'w-7 h-7 rounded-full text-[10px] font-semibold tracking-wider transition-all duration-300 cursor-pointer',
                    activeIndex === idx
                      ? 'bg-[#111111] text-white shadow-xs'
                      : 'bg-[#F5F3EE] text-neutral-500 hover:bg-[#EAE5DC] hover:text-neutral-900',
                  ]"
                >
                  0{{ idx + 1 }}
                </button>
              </div>
            </div>

            <!-- 2x2 Product Grid with Smooth Look Crossfade -->
            <div class="stl-grid-scroll flex-1 min-h-0 lg:overflow-y-auto lg:pr-0.5">
              <Transition name="stl-grid" mode="out-in">
                <div :key="activeLook.id" class="grid grid-cols-2 gap-3.5 sm:gap-4 content-start">
                  <article
                    v-for="(product, idx) in activeLook.products"
                    :key="`${activeLook.id}-${product.id || product.sku}-${idx}`"
                    class="stl-card group flex flex-col"
                    :style="{ animationDelay: `${idx * 40}ms` }"
                  >
                    <component
                      :is="product.slug ? 'router-link' : 'div'"
                      :to="product.slug ? `/product/${product.slug}` : undefined"
                      class="relative block bg-[#F3F1EC] rounded-xl aspect-[3/4] overflow-hidden mb-2.5 border border-black/[0.04]"
                    >
                      <img
                        :src="product.image"
                        :alt="product.name"
                        loading="lazy"
                        decoding="async"
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                      />
                      <span
                        v-if="product.category"
                        class="absolute top-2 left-2 rounded-full bg-white/90 backdrop-blur-sm text-[9px] font-semibold uppercase tracking-wider text-neutral-700 px-2 py-0.5 shadow-2xs max-w-[85%] truncate"
                      >
                        {{ product.category }}
                      </span>
                    </component>

                    <div class="flex items-start justify-between gap-2 px-0.5">
                      <div class="min-w-0">
                        <component
                          :is="product.slug ? 'router-link' : 'h3'"
                          :to="product.slug ? `/product/${product.slug}` : undefined"
                          class="block font-sans text-[12px] font-medium text-neutral-900 hover:text-black leading-snug line-clamp-1 tracking-normal transition-colors"
                        >
                          {{ product.name }}
                        </component>
                        <p v-if="product.sku" class="text-[10px] text-neutral-400 mt-0.5 truncate">
                          {{ product.sku }}
                        </p>
                        <div class="mt-1 flex flex-wrap items-baseline gap-1.5 text-[11.5px]">
                          <span class="font-semibold text-neutral-950 tabular-nums">{{ formatPrice(product.price) }}</span>
                          <span
                            v-if="product.originalPrice && product.originalPrice > product.price"
                            class="line-through text-neutral-400 text-[10px] tabular-nums"
                          >
                            {{ formatPrice(product.originalPrice) }}
                          </span>
                        </div>
                      </div>

                      <button
                        type="button"
                        :aria-label="`Quick add ${product.name}`"
                        :disabled="busyKey[product.key]"
                        @click="handleQuickAdd(product)"
                        :class="[
                          'shrink-0 w-7 h-7 rounded-full border flex items-center justify-center text-sm leading-none transition-all duration-200 cursor-pointer disabled:opacity-50',
                          addedKey[product.key]
                            ? 'border-[#111111] bg-[#111111] text-white scale-105'
                            : 'border-neutral-300 text-neutral-800 hover:border-[#111111] hover:bg-[#111111] hover:text-white',
                        ]"
                      >
                        <span v-if="addedKey[product.key]" class="text-[11px]" aria-hidden="true">&#10003;</span>
                        <span v-else aria-hidden="true">+</span>
                      </button>
                    </div>
                  </article>
                </div>
              </Transition>
            </div>
          </div>

          <!-- Bottom Sticky Footer inside Left Panel -->
          <div class="pt-4 mt-4 border-t border-neutral-100 shrink-0 bg-white">
            <div class="flex items-center justify-between text-xs text-neutral-500 mb-3">
              <span class="font-medium">Complete Look Total</span>
              <span class="font-semibold text-neutral-950 text-[15px] tabular-nums">{{ formatPrice(activeLookTotal) }}</span>
            </div>
            <button
              type="button"
              :disabled="shoppingLook"
              @click="handleShopLook"
              class="w-full rounded-xl bg-[#111111] hover:bg-[#262626] active:scale-[0.99] disabled:opacity-60 text-white text-[11px] font-semibold tracking-[0.2em] uppercase py-3.5 px-5 flex items-center justify-center gap-2 transition-all duration-200 cursor-pointer"
            >
              <span>{{ shoppingLook ? 'ADDING LOOK...' : sectionMeta.ctaLabel }}</span>
              <span aria-hidden="true">&#8599;</span>
            </button>
          </div>
        </aside>

        <!-- Right Stage: Smooth 3D Receding Perspective Runway -->
        <div
          class="order-1 lg:order-2 lg:col-span-7 xl:col-span-8 relative min-h-[520px] sm:min-h-[560px] lg:min-h-0 lg:h-full flex flex-col justify-between p-6 sm:p-10 lg:p-10 xl:p-12 overflow-hidden select-none"
          :style="{ background: sectionMeta.stageBackground }"
          @touchstart.passive="onTouchStart"
          @touchend.passive="onTouchEnd"
        >
          <!-- Top-Right Editorial Heading -->
          <header class="stl-editorial-header relative z-20 flex flex-col items-end text-right ml-auto max-w-sm">
            <div class="flex items-center gap-3 text-[10px] sm:text-[11px] tracking-[0.22em] text-neutral-500 uppercase mb-2">
              <span class="w-8 h-px bg-neutral-400"></span>
              <span>{{ sectionMeta.eyebrow }}</span>
            </div>
            <h2 class="font-sans text-2xl sm:text-3xl lg:text-[34px] font-bold tracking-[0.06em] uppercase text-neutral-950 leading-tight">
              {{ sectionMeta.title }}
            </h2>
            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-neutral-600 max-w-xs text-balance">
              {{ sectionMeta.subtitle }}
            </p>
          </header>

          <!-- Receding Full-Body Transparent Models -->
          <div class="stl-runway-stage relative flex-1 w-full my-2 sm:my-3 min-h-[360px] sm:min-h-[420px] lg:min-h-0">
            <button
              v-for="(look, idx) in looks"
              :key="look.id"
              type="button"
              :aria-label="`Select ${look.name}`"
              :aria-pressed="activeIndex === idx"
              class="stl-runway-model absolute bottom-2 cursor-pointer flex flex-col items-center justify-end bg-transparent border-0 p-0 max-w-none focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/40 rounded-sm"
              :style="getModelStyle(idx)"
              @click="selectLook(idx)"
            >
              <img
                :src="look.modelImage"
                :alt="look.modelAlt"
                draggable="false"
                decoding="async"
                class="h-full w-full object-contain object-bottom pointer-events-none"
              />
              <div class="stl-floor-shadow w-[46%] h-4 -mt-3 rounded-full pointer-events-none shrink-0"></div>
            </button>
          </div>

          <!-- Bottom Controls Bar -->
          <footer class="relative z-20 flex items-center justify-between gap-4">
            <span class="hidden sm:inline-flex items-center gap-2 text-[10.5px] tracking-[0.16em] uppercase text-neutral-500">
              <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
              Scroll or click model
            </span>

            <div class="flex items-center gap-5 ml-auto">
              <div class="flex items-center gap-3">
                <span class="text-xs font-medium tracking-[0.18em] text-neutral-800 tabular-nums">
                  {{ formattedIndex }} / {{ formattedTotal }}
                </span>
                <div class="w-24 sm:w-32 h-[2px] bg-neutral-300/90 rounded-full overflow-hidden">
                  <div
                    class="h-full bg-neutral-950 transition-[width] duration-300 ease-out"
                    :style="{ width: `${progressPercent}%` }"
                  ></div>
                </div>
              </div>

              <div class="flex items-center gap-2">
                <button
                  type="button"
                  aria-label="Previous look"
                  @click="goPrev"
                  class="w-10 h-10 rounded-full border border-neutral-400/80 hover:border-neutral-950 hover:bg-neutral-950 hover:text-white flex items-center justify-center text-lg leading-none transition-colors duration-200 cursor-pointer"
                >
                  &#8249;
                </button>
                <button
                  type="button"
                  aria-label="Next look"
                  @click="goNext"
                  class="w-10 h-10 rounded-full border border-neutral-400/80 hover:border-neutral-950 hover:bg-neutral-950 hover:text-white flex items-center justify-center text-lg leading-none transition-colors duration-200 cursor-pointer"
                >
                  &#8250;
                </button>
              </div>
            </div>
          </footer>
        </div>
      </div>
    </div>

    <!-- Minimalist Floating Toast Notification -->
    <Transition name="stl-toast">
      <div
        v-if="toastMessage"
        role="status"
        aria-live="polite"
        class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-neutral-950 text-white text-xs tracking-wide px-5 py-2.5 rounded-full shadow-xl pointer-events-none z-50 whitespace-nowrap"
      >
        {{ toastMessage }}
      </div>
    </Transition>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { WINTER_LOOKBOOK } from '../data/winterLookbook';
import { useCartStore } from '../stores/cart';
import { scrollTo as smoothScrollTo } from '../utils/smoothScroll';

const props = defineProps({
  catalog: {
    type: Object,
    default: () => WINTER_LOOKBOOK,
  },
  /** CMS section settings from Admin → Homepage Builder (eyebrow, heading, description, cta_label). */
  content: {
    type: Object,
    default: () => ({}),
  },
  /** Admin-configured looks (with resolved real DB products) from HomepageData.lookbook_looks. */
  looksData: {
    type: Array,
    default: () => [],
  },
  /** Real published products from the storefront database (via HomepageData.lookbook_products). */
  products: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['add-to-cart', 'shop-look']);

const cartStore = useCartStore();

const sectionMeta = computed(() => {
  const base = props.catalog?.section || WINTER_LOOKBOOK.section;
  const c = props.content || {};
  return {
    ...base,
    eyebrow: c.eyebrow || base.eyebrow,
    title: c.heading || base.title,
    subtitle: c.description || base.subtitle,
    ctaLabel: c.cta_label || base.ctaLabel,
  };
});

/**
 * Normalize a real storefront DB product into the unified lookbook card shape.
 */
function normalizeStoreProduct(p, fallbackIdx = 0) {
  const variants = Array.isArray(p.variants) ? p.variants : [];
  const firstInStock = variants.find((v) => Number(v.stock || 0) > 0) || null;
  return {
    key: `db-${p.id ?? fallbackIdx}`,
    id: p.id,
    slug: p.slug || '',
    sku: p.sku || '',
    name: p.name,
    category: p.category?.name || '',
    price: Number(p.price || 0),
    originalPrice: p.compare_at_price ? Number(p.compare_at_price) : null,
    image: p.image || p.featured_image || '',
    variants,
    variantId: firstInStock?.id ?? null,
    color: firstInStock?.color || null,
    size: firstInStock?.size || null,
    in_stock: p.in_stock !== false,
  };
}

/**
 * Build the 4 looks: uses the website's real published products (4 per look)
 * whenever available, falling back cleanly to the static catalog only if empty.
 */
const looks = computed(() => {
  const baseLooks = props.catalog?.looks || WINTER_LOOKBOOK.looks;
  const cmsLooks = Array.isArray(props.looksData) ? props.looksData : [];
  const realPool = (props.products || []).filter((p) => p && (p.image || p.featured_image));

  return baseLooks.map((base, lookIdx) => {
    const cms = cmsLooks[lookIdx] || {};
    const cmsProducts = Array.isArray(cms.products) ? cms.products.filter((p) => p && (p.image || p.featured_image)) : [];

    let items = [];
    if (cmsProducts.length > 0) {
      items = cmsProducts.slice(0, 4).map((p, j) => normalizeStoreProduct(p, lookIdx * 4 + j));
    } else if (realPool.length > 0) {
      const count = Math.min(4, realPool.length);
      const step = realPool.length >= 16 ? 4 : Math.max(1, Math.floor(realPool.length / baseLooks.length));
      const start = (lookIdx * step) % realPool.length;
      for (let j = 0; j < count; j++) {
        items.push(normalizeStoreProduct(realPool[(start + j) % realPool.length], lookIdx * 4 + j));
      }
    } else {
      items = (base.products || []).map((p, idx) => ({
        ...p,
        key: `static-${base.id}-${p.sku || idx}`,
      }));
    }

    return {
      ...base,
      name: cms.name || base.name,
      tag: cms.tag || base.tag,
      modelImage: cms.modelImage || base.modelImage,
      products: items,
    };
  });
});

// Interactive state
const activeIndex = ref(0);
const scrollProgress = ref(0);
const isDesktop = ref(typeof window !== 'undefined' ? window.innerWidth >= 1024 : true);
const isMobile = ref(typeof window !== 'undefined' ? window.innerWidth < 640 : false);
const isEntered = ref(false);
const isInViewport = ref(false);

// Cart & toast state
const addedKey = reactive({});
const busyKey = reactive({});
const shoppingLook = ref(false);
const toastMessage = ref('');
let toastTimer = null;

// DOM refs
const trackRef = ref(null);
const stageViewportRef = ref(null);

// Runway perspective depth slots
const DESKTOP_SLOTS = [
  { left: '24%', scale: 1.0, opacity: 1.0, z: 30, y: 0 },
  { left: '57%', scale: 0.72, opacity: 0.9, z: 20, y: -26 },
  { left: '76%', scale: 0.54, opacity: 0.76, z: 10, y: -48 },
  { left: '90%', scale: 0.42, opacity: 0.6, z: 5, y: -64 },
];

const MOBILE_SLOTS = [
  { left: '34%', scale: 1.0, opacity: 1.0, z: 30, y: 0 },
  { left: '72%', scale: 0.68, opacity: 0.86, z: 20, y: -20 },
  { left: '94%', scale: 0.48, opacity: 0.6, z: 10, y: -36 },
  { left: '112%', scale: 0.38, opacity: 0.0, z: 5, y: -44 },
];

const STICKY_TOP_OFFSET = 64;

// Computed display values
const activeLook = computed(() => looks.value[activeIndex.value] || looks.value[0]);

const activeLookTotal = computed(() =>
  (activeLook.value?.products || []).reduce((sum, p) => sum + Number(p.price || 0), 0)
);

const formattedIndex = computed(() => String(activeIndex.value + 1).padStart(2, '0'));
const formattedTotal = computed(() => String(looks.value.length).padStart(2, '0'));

const progressPercent = computed(() => {
  const n = looks.value.length || 1;
  if (isDesktop.value) {
    const base = 100 / n;
    return Math.min(100, Math.max(base, base + scrollProgress.value * (100 - base)));
  }
  return ((activeIndex.value + 1) / n) * 100;
});

function formatPrice(amount) {
  const currency = sectionMeta.value.currency || 'Tk';
  return `${currency} ${Number(amount || 0).toLocaleString('en-US', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  })}`;
}

function getModelStyle(modelIdx) {
  const n = looks.value.length;
  const rel = (modelIdx - activeIndex.value + n) % n;
  const slots = isMobile.value ? MOBILE_SLOTS : DESKTOP_SLOTS;
  const slot = slots[rel] || slots[slots.length - 1];
  const heightExpr = isDesktop.value ? 'min(62vh, 510px)' : 'min(52vh, 400px)';

  return {
    left: slot.left,
    zIndex: slot.z,
    opacity: isEntered.value ? slot.opacity : 0,
    height: heightExpr,
    width: `calc(${heightExpr} * 0.75)`,
    transform: `translateX(-50%) translateY(${isEntered.value ? slot.y : slot.y + 20}px) scale(${slot.scale})`,
  };
}

function showToast(msg) {
  toastMessage.value = msg;
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toastMessage.value = '';
  }, 2400);
}

// Scroll tracking (rAF-throttled)
let rafId = null;

function syncFromScroll() {
  rafId = null;
  if (!isDesktop.value || !trackRef.value) return;

  const rect = trackRef.value.getBoundingClientRect();
  const stickyViewportHeight = window.innerHeight - STICKY_TOP_OFFSET;
  const scrollableDistance = rect.height - stickyViewportHeight;

  if (scrollableDistance <= 0) return;

  const raw = (STICKY_TOP_OFFSET - rect.top) / scrollableDistance;
  const clamped = Math.max(0, Math.min(1, raw));
  scrollProgress.value = clamped;

  const n = looks.value.length;
  const nextIndex = Math.min(n - 1, Math.floor(clamped * n));
  if (nextIndex !== activeIndex.value) {
    activeIndex.value = nextIndex;
  }
}

function onScroll() {
  if (!isDesktop.value) return;
  if (rafId === null) {
    rafId = window.requestAnimationFrame(syncFromScroll);
  }
}

function scrollToLook(targetIndex) {
  const n = looks.value.length;
  const normalized = ((targetIndex % n) + n) % n;

  if (!isDesktop.value || !trackRef.value) {
    activeIndex.value = normalized;
    return;
  }

  const rect = trackRef.value.getBoundingClientRect();
  const trackTopDoc = window.scrollY + rect.top;
  const stickyViewportHeight = window.innerHeight - STICKY_TOP_OFFSET;
  const scrollableDistance = Math.max(0, rect.height - stickyViewportHeight);

  const bandFraction =
    normalized === 0 ? 0.02 : normalized === n - 1 ? 0.96 : (normalized + 0.35) / n;
  const targetScrollY = trackTopDoc - STICKY_TOP_OFFSET + scrollableDistance * bandFraction;

  activeIndex.value = normalized;
  smoothScrollTo(targetScrollY, { duration: 0.9 });
}

function selectLook(idx) {
  if (idx === activeIndex.value) return;
  scrollToLook(idx);
}

function goPrev() {
  scrollToLook(activeIndex.value - 1);
}

function goNext() {
  scrollToLook(activeIndex.value + 1);
}

// Keyboard controls when section is in viewport
function onKeyDown(e) {
  if (!isInViewport.value) return;
  const tag = e.target?.tagName;
  if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || e.target?.isContentEditable) {
    return;
  }
  if (e.key === 'ArrowLeft') {
    e.preventDefault();
    goPrev();
  } else if (e.key === 'ArrowRight') {
    e.preventDefault();
    goNext();
  }
}

// Touch swipe support (mobile/tablet)
let touchStartX = 0;
let touchStartY = 0;

function onTouchStart(e) {
  const touch = e.changedTouches?.[0];
  if (!touch) return;
  touchStartX = touch.screenX;
  touchStartY = touch.screenY;
}

function onTouchEnd(e) {
  const touch = e.changedTouches?.[0];
  if (!touch) return;
  const dx = touch.screenX - touchStartX;
  const dy = touch.screenY - touchStartY;
  if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
    dx < 0 ? goNext() : goPrev();
  }
}

function onResize() {
  isDesktop.value = window.innerWidth >= 1024;
  isMobile.value = window.innerWidth < 640;
  if (isDesktop.value) {
    syncFromScroll();
  }
}

// Real Cart & Look actions
async function handleQuickAdd(product) {
  emit('add-to-cart', { product, look: activeLook.value });

  if (product.id) {
    if (!product.in_stock) {
      showToast(`${product.name} — Out of stock`);
      return;
    }
    busyKey[product.key] = true;
    try {
      await cartStore.addToCart(
        product.id,
        product.variantId ?? null,
        1,
        product.color || null,
        product.size || null,
        { openDrawer: false }
      );
    } catch (err) {
      showToast(err?.response?.data?.message || `Could not add ${product.name}`);
      busyKey[product.key] = false;
      return;
    } finally {
      busyKey[product.key] = false;
    }
  }

  addedKey[product.key] = true;
  setTimeout(() => {
    addedKey[product.key] = false;
  }, 1800);

  showToast(`Added to bag: ${product.name}`);
}

async function handleShopLook() {
  const current = activeLook.value;
  if (!current) return;

  emit('shop-look', {
    look: current,
    products: current.products,
    total: activeLookTotal.value,
  });

  const backendProducts = current.products.filter((p) => p.id && p.in_stock);
  if (backendProducts.length > 0) {
    shoppingLook.value = true;
    let addedCount = 0;
    try {
      for (const product of backendProducts) {
        await cartStore.addToCart(
          product.id,
          product.variantId ?? null,
          1,
          product.color || null,
          product.size || null,
          { openDrawer: false }
        );
        addedCount++;
      }
      if (addedCount > 0) {
        cartStore.openDrawer();
      }
    } catch (err) {
      showToast(err?.response?.data?.message || 'Could not add complete look');
      shoppingLook.value = false;
      return;
    } finally {
      shoppingLook.value = false;
    }
  }

  showToast(`Added complete look: ${current.name}`);
}

// IntersectionObserver for entrance reveal + active viewport tracking
let entranceObserver = null;
let visibilityObserver = null;

onMounted(() => {
  onResize();

  if (typeof IntersectionObserver !== 'undefined') {
    if (stageViewportRef.value) {
      entranceObserver = new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            if (entry.isIntersecting) {
              isEntered.value = true;
              entranceObserver?.disconnect();
              break;
            }
          }
        },
        { threshold: 0.1 }
      );
      entranceObserver.observe(stageViewportRef.value);
    }

    if (trackRef.value) {
      visibilityObserver = new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            isInViewport.value = entry.isIntersecting;
          }
        },
        { threshold: 0.05 }
      );
      visibilityObserver.observe(trackRef.value);
    }
  } else {
    isEntered.value = true;
    isInViewport.value = true;
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onResize, { passive: true });
  window.addEventListener('keydown', onKeyDown);
});

onUnmounted(() => {
  window.removeEventListener('scroll', onScroll);
  window.removeEventListener('resize', onResize);
  window.removeEventListener('keydown', onKeyDown);

  if (rafId !== null) {
    window.cancelAnimationFrame(rafId);
    rafId = null;
  }
  if (toastTimer) {
    clearTimeout(toastTimer);
    toastTimer = null;
  }
  entranceObserver?.disconnect();
  visibilityObserver?.disconnect();
});
</script>

<style scoped>
.stl-runway-model {
  transition:
    left 750ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 750ms cubic-bezier(0.22, 1, 0.36, 1),
    opacity 600ms cubic-bezier(0.22, 1, 0.36, 1);
  transform-origin: bottom center;
  will-change: left, transform, opacity;
}

.stl-floor-shadow {
  background: radial-gradient(
    ellipse at center,
    rgba(0, 0, 0, 0.22) 0%,
    rgba(0, 0, 0, 0.07) 42%,
    rgba(0, 0, 0, 0) 72%
  );
}

.stl-editorial-header {
  opacity: 0;
  transform: translateY(14px);
  transition:
    opacity 700ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 700ms cubic-bezier(0.22, 1, 0.36, 1);
}

.stl-viewport.is-entered .stl-editorial-header {
  opacity: 1;
  transform: translateY(0);
}

@keyframes stlFadeSlideUp {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.stl-card {
  animation: stlFadeSlideUp 420ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.stl-grid-enter-active,
.stl-grid-leave-active {
  transition: opacity 220ms ease, transform 240ms cubic-bezier(0.22, 1, 0.36, 1);
}
.stl-grid-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.stl-grid-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.stl-grid-scroll {
  scrollbar-width: none;
}
.stl-grid-scroll::-webkit-scrollbar {
  display: none;
}

.stl-toast-enter-active,
.stl-toast-leave-active {
  transition: opacity 250ms ease, transform 250ms cubic-bezier(0.22, 1, 0.36, 1);
}
.stl-toast-enter-from,
.stl-toast-leave-to {
  opacity: 0;
  transform: translate(-50%, 10px);
}

@media (prefers-reduced-motion: reduce) {
  .stl-runway-model,
  .stl-editorial-header,
  .stl-card {
    transition: none !important;
    animation: none !important;
  }
}
</style>
