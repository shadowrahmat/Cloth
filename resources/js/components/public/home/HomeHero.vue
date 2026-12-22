<template>
  <section
    ref="root"
    :class="['hh', paused && 'is-paused']"
    :style="{ '--hh-top': `${headerBottom}px` }"
    aria-roledescription="carousel"
    aria-label="নতুন কালেকশন"
    @mouseenter="paused = true"
    @mouseleave="paused = false"
    @focusin="paused = true"
    @focusout="paused = false"
  >
    <p class="sr-only" aria-live="polite" aria-atomic="true">স্লাইড {{ bnNumber(idx + 1) }} / {{ bnNumber(slides.length) }}: {{ cur.line1 }} {{ cur.line2 }}</p>

    <div class="hh-grid">
      <!-- ------------------------------------------------------ copy -->
      <div ref="copy" class="hh-copy">
        <div>
          <span class="hh-pill"><i></i>নতুন কালেকশন · {{ cur.tag }}</span>
          <h1 class="hh-h1">
            <span class="hh-line"><span :key="`a${idx}`" class="hh-line-in">{{ cur.line1 }}</span></span>
            <span class="hh-line"><span :key="`b${idx}`" class="hh-line-in is-2"><em>{{ cur.line2 }}</em></span></span>
          </h1>
          <p class="hh-sub">{{ cur.subtitle }}</p>
          <div class="hh-actions">
            <router-link :to="cur.link" class="hm-btn">
              {{ cur.cta }}
              <span class="hm-btn-dot"><ArrowRight :size="18" /></span>
            </router-link>
            <router-link to="/collections" class="hm-btn-outline hh-secondary">সব কালেকশন</router-link>
          </div>
        </div>

        <div class="hh-tabs" role="tablist" aria-label="স্লাইড বাছুন">
          <button v-for="(s, i) in slides" :key="i" type="button" role="tab" :aria-selected="i === idx" :class="['hh-tab', i === idx && 'is-on']" @click="go(i)">
            <span class="hh-track"><span v-if="i === idx" :key="`t${cycle}`" class="hh-fill" @animationend="next(false)"></span></span>
            <span class="hh-num">{{ pad2(i + 1) }}</span>
            <span class="hh-tab-label">{{ s.tag }}</span>
          </button>
        </div>
      </div>

      <!-- ------------------------------------------------------ image card -->
      <div ref="card" class="hh-card" :style="{ backgroundColor: cur.tint }" @click="onCardTap" @touchstart.passive="onTouchStart" @touchend="onTouchEnd">
        <!-- story progress (phones) -->
        <div class="hh-story" aria-hidden="true">
          <span v-for="(s, i) in slides" :key="i" :class="['hh-seg', i < idx && 'is-past']">
            <span v-if="i === idx" :key="`m${cycle}`" class="hh-fill" @animationend="next(false)"></span>
          </span>
        </div>

        <span class="hh-word" aria-hidden="true">{{ cur.word }}</span>

        <img
          v-for="(s, i) in slides"
          :key="i"
          :src="s.model_image || s.image"
          :alt="i === idx ? `${s.line1} ${s.line2}` : ''"
          :class="['hh-model', s.model_image ? 'is-cut' : 'is-photo', i === idx && 'is-on']"
          :loading="i === 0 ? 'eager' : 'lazy'"
          :fetchpriority="i === 0 ? 'high' : 'auto'"
          decoding="async"
          draggable="false"
        />

        <router-link to="/collection/new-arrivals" class="hh-badge" aria-label="নতুন কালেকশন দেখুন">
          <svg viewBox="0 0 112 112" aria-hidden="true" class="hh-ring">
            <defs><path id="hh-ring-path" d="M56,56 m-42,0 a42,42 0 1,1 84,0 a42,42 0 1,1 -84,0" /></defs>
            <text><textPath href="#hh-ring-path" textLength="262" lengthAdjust="spacing">DRAWER CLOTHING • NEW SEASON 2026 •</textPath></text>
          </svg>
          <span class="hh-badge-core"><ArrowUpRight :size="18" /></span>
        </router-link>

        <template v-if="cur.product">
          <button type="button" :class="['hm-spot', chipOpen && 'is-on']" :style="{ left: `${cur.x}%`, top: `${cur.y}%` }"
            :aria-expanded="chipOpen" :aria-label="chipOpen ? 'পণ্যের তথ্য লুকান' : `${cur.product.name} দেখুন`" @click.stop="chipOpen = !chipOpen"><i></i></button>

          <Transition name="hh-chip">
            <div v-if="chipOpen" :key="idx" class="hh-chip" @click.stop>
              <router-link :to="`/product/${cur.product.slug}`" class="hh-chip-thumb"><img :src="cur.product.image" :alt="cur.product.name" /></router-link>
              <div class="hh-chip-text">
                <router-link :to="`/product/${cur.product.slug}`" class="hh-chip-name">{{ cur.product.name }}</router-link>
                <p class="hh-chip-meta">{{ productMeta(cur.product) }}</p>
                <p class="hh-chip-price">{{ taka(cur.product.price) }}</p>
              </div>
              <button type="button" class="hh-chip-add" :disabled="busy[cur.product.id]" :aria-label="`${cur.product.name} কার্টে যোগ করুন`" @click="add(cur.product)">
                <Check v-if="added[cur.product.id]" :size="18" /><Plus v-else :size="18" />
              </button>
            </div>
          </Transition>
        </template>

        <div class="hh-nav">
          <button type="button" class="hm-round hh-prev" aria-label="আগের স্লাইড" @click.stop="go(idx - 1)"><ArrowLeft :size="20" /></button>
          <button type="button" class="hm-round hm-round-dark" aria-label="পরের স্লাইড" @click.stop="go(idx + 1)"><ArrowRight :size="20" /></button>
        </div>
      </div>

      <!-- phones: primary button under the copy -->
      <router-link :to="cur.link" class="hm-btn hh-mobile-btn">
        {{ cur.cta }}
        <span class="hm-btn-dot"><ArrowRight :size="18" /></span>
      </router-link>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { ArrowRight, ArrowLeft, ArrowUpRight, Plus, Check } from 'lucide-vue-next';
import { HERO_DEFAULT_SLIDES } from '../../../utils/homeDefaults';
import { useHomeCart, taka, bnNumber, pad2, reduceMotion, TINTS } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  products: { type: Array, default: () => [] }, // [{ product }] per slide, from the API
});

const { add, added, busy } = useHomeCart();

const splitTitle = (s) => {
  if (s.title_2) return [s.title || '', s.title_2];
  const words = String(s.title || '').trim().split(/\s+/);
  return words.length > 1 ? [words.slice(0, -1).join(' '), words.at(-1)] : [words[0] || '', ''];
};
const slides = computed(() => {
  const saved = Array.isArray(props.content.slides) && props.content.slides.length ? props.content.slides : HERO_DEFAULT_SLIDES;
  return saved.slice(0, 3).map((s, i) => {
    const [line1, line2] = splitTitle(s);
    return {
      ...s,
      tag: s.tag || s.tab || 'নতুন',
      line1, line2,
      word: s.word || line2 || line1,
      cta: s.cta || 'কালেকশন দেখুন',
      link: s.link || '/collections',
      tint: s.tint || TINTS[i % TINTS.length],
      x: Number(s.hotspot_x ?? 52), y: Number(s.hotspot_y ?? 46),
      product: props.products[i]?.product || null,
    };
  });
});

const idx = ref(0);
const cycle = ref(0);
const paused = ref(false);
const chipOpen = ref(true);
const cur = computed(() => slides.value[idx.value] || slides.value[0] || {});

const go = (i) => {
  const n = slides.value.length;
  if (!n) return;
  idx.value = (i + n) % n;
  cycle.value++; // restarts the 6s timer
};
const next = () => go(idx.value + 1);

const productMeta = (p) => [p.category?.name, p.colors?.map((c) => c.name).join(' / ')].filter(Boolean).join(' · ');

// preload the next slide's image
watch(idx, () => {
  const s = slides.value[(idx.value + 1) % slides.value.length];
  const src = s?.model_image || s?.image;
  if (src) { const im = new Image(); im.src = src; }
}, { immediate: true });

// ---------------------------------------------------------------- phones: tap sides / swipe
let touchX = null;
let swiped = false;
const onTouchStart = (e) => { touchX = e.touches[0].clientX; swiped = false; };
const onTouchEnd = (e) => {
  if (touchX === null) return;
  const dx = e.changedTouches[0].clientX - touchX;
  touchX = null;
  if (Math.abs(dx) > 40) { swiped = true; go(idx.value + (dx < 0 ? 1 : -1)); }
};
const onCardTap = (e) => {
  if (swiped) { swiped = false; return; }
  if (!window.matchMedia('(max-width: 960px)').matches || e.target.closest('a,button')) return;
  const r = card.value.getBoundingClientRect();
  const x = (e.clientX - r.left) / r.width;
  if (x < 0.28) go(idx.value - 1);
  else if (x > 0.72) go(idx.value + 1);
};

// ---------------------------------------------------------------- height + scroll effect
const root = ref(null);
const copy = ref(null);
const card = ref(null);
const headerBottom = ref(120);
let raf = 0;
const onScroll = () => {
  if (raf) return;
  raf = requestAnimationFrame(() => {
    raf = 0;
    if (!card.value || window.innerWidth <= 960) {
      card.value?.style.removeProperty('transform');
      return;
    }
    const p = Math.min(1, Math.max(0, window.scrollY / 700));
    card.value.style.transform = `scale(${1 - 0.06 * p})`;
    card.value.style.borderRadius = `${28 + 16 * p}px`;
    copy.value.style.opacity = String(1 - 0.8 * p);
    copy.value.style.transform = `translate3d(0, ${-40 * p}px, 0)`;
  });
};
const measure = () => {
  const h = document.querySelector('header');
  if (h) headerBottom.value = Math.round(h.getBoundingClientRect().bottom + window.scrollY);
};

onMounted(() => {
  measure();
  if (!reduceMotion()) {
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
  window.addEventListener('resize', measure);
});
onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll);
  window.removeEventListener('resize', measure);
  cancelAnimationFrame(raf);
});
</script>

<style scoped>
.hh { padding: 4px var(--hm-pad) 24px; max-width: var(--hm-max); margin: 0 auto; }
.hh-grid { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 48px; height: clamp(560px, calc(100svh - var(--hh-top)), 760px); }

/* copy */
.hh-copy { display: flex; flex-direction: column; justify-content: space-between; padding-top: 40px; min-width: 0; will-change: transform, opacity; }
.hh-pill { display: inline-flex; align-items: center; gap: 10px; height: 34px; padding: 0 16px; border: 1px solid var(--hm-line); border-radius: 999px; font-size: 13px; font-weight: 500; color: var(--hm-dark); }
.hh-pill i { width: 7px; height: 7px; border-radius: 999px; background: var(--hm-dark); }
.hh-h1 { margin-top: 28px; font-family: var(--font-serif); font-weight: 400; font-size: clamp(54px, 6.4vw, 94px); line-height: .98; letter-spacing: -.025em; color: var(--hm-dark); }
.hh-line { display: block; overflow: hidden; padding-bottom: .08em; margin-bottom: -.08em; }
.hh-line-in { display: block; animation: hh-mask .95s var(--hm-ease) both; }
.hh-line-in.is-2 { animation-delay: .09s; }
.hh-line-in em { font-style: italic; }
@keyframes hh-mask { from { transform: translate3d(0, 105%, 0); } to { transform: none; } }
.hh-sub { margin-top: 24px; max-width: 470px; font-size: 18px; line-height: 1.65; color: var(--hm-muted); text-wrap: pretty; }
.hh-actions { margin-top: 32px; display: flex; flex-wrap: wrap; gap: 12px; }

.hh-tabs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; padding-top: 24px; }
.hh-tab { text-align: left; min-height: 44px; color: var(--hm-muted); }
.hh-track { display: block; position: relative; height: 2px; background: var(--hm-line); overflow: hidden; margin-bottom: 14px; }
.hh-fill { position: absolute; inset: 0; background: var(--hm-dark); transform-origin: left; animation: hh-fill 6s linear forwards; }
.is-paused .hh-fill { animation-play-state: paused; }
@keyframes hh-fill { from { transform: scaleX(0); } to { transform: scaleX(1); } }
.hh-num { display: block; font-size: 12px; font-weight: 600; letter-spacing: .08em; margin-bottom: 4px; }
.hh-tab-label { display: block; font-size: 15px; line-height: 1.35; }
.hh-tab.is-on { color: var(--hm-dark); }
.hh-tab.is-on .hh-tab-label { font-weight: 600; }

/* image card */
.hh-card { position: relative; border-radius: 28px; overflow: hidden; transition: background-color .9s var(--hm-ease); transform-origin: center top; will-change: transform; isolation: isolate; }
.hh-word { position: absolute; top: 2%; left: 4%; z-index: 0; font-family: var(--font-serif); font-style: italic; font-size: clamp(120px, 13vw, 210px); line-height: 1; color: var(--hm-dark); opacity: .05; white-space: nowrap; pointer-events: none; user-select: none; }
.hh-model { position: absolute; z-index: 1; opacity: 0; transition: opacity .8s var(--hm-ease), transform .8s var(--hm-ease); pointer-events: none; user-select: none; }
.hh-model.is-cut { left: 56%; bottom: 4%; height: 86%; width: auto; max-width: none; transform: translate3d(-50%, 18px, 0); }
.hh-model.is-cut.is-on { opacity: 1; transform: translate3d(-50%, 0, 0); }
.hh-model.is-photo { inset: 0; width: 100%; height: 100%; object-fit: cover; transform: translate3d(0, 18px, 0) scale(1.04); }
.hh-model.is-photo.is-on { opacity: 1; transform: scale(1.04); }

.hh-badge { position: absolute; top: 24px; right: 24px; z-index: 3; width: 112px; height: 112px; border-radius: 999px; display: flex; align-items: center; justify-content: center; }
.hh-ring { position: absolute; inset: 0; width: 100%; height: 100%; animation: hm-spin 24s linear infinite; }
.hh-ring text { font-family: var(--font-sans); font-size: 9.5px; font-weight: 600; fill: var(--hm-dark); }
.hh-badge-core { width: 44px; height: 44px; border-radius: 999px; background: var(--hm-dark); color: #fff; display: flex; align-items: center; justify-content: center; transition: transform .45s var(--hm-ease); }
.hh-badge:hover .hh-badge-core { transform: rotate(45deg); }

.hh-chip { position: absolute; left: 24px; bottom: 24px; z-index: 4; width: 330px; display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 22px; background: rgba(255, 255, 255, .78); backdrop-filter: blur(14px) saturate(1.2); -webkit-backdrop-filter: blur(14px) saturate(1.2); box-shadow: 0 10px 30px rgba(17, 17, 17, .08); }
.hh-chip-thumb { width: 68px; height: 68px; border-radius: 14px; overflow: hidden; flex-shrink: 0; background: var(--hm-tint); }
.hh-chip-thumb img { width: 100%; height: 100%; object-fit: cover; }
.hh-chip-text { min-width: 0; flex: 1; }
.hh-chip-name { display: block; font-size: 14px; font-weight: 600; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.hh-chip-meta { font-size: 12px; color: var(--hm-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
.hh-chip-price { font-size: 14px; font-weight: 700; margin-top: 3px; }
.hh-chip-add { width: 44px; height: 44px; border-radius: 999px; background: var(--hm-dark); color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform .3s var(--hm-ease); }
.hh-chip-add:hover { transform: rotate(90deg); }
.hh-chip-enter-active, .hh-chip-leave-active { transition: opacity .4s var(--hm-ease), transform .4s var(--hm-ease); }
.hh-chip-enter-from, .hh-chip-leave-to { opacity: 0; transform: translate3d(0, 10px, 0); }

.hh-nav { position: absolute; right: 24px; bottom: 24px; z-index: 4; display: flex; gap: 10px; }
.hh-prev { background: rgba(255, 255, 255, .6); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); color: var(--hm-dark); }
.hh-prev:hover { background: #fff; }

.hh-story, .hh-mobile-btn { display: none; }

@keyframes hm-spin { to { transform: rotate(360deg); } }

/* ---------------------------------------------------------------- stacked (tablet + phone) */
@media (max-width: 960px) {
  .hh { padding: 4px 0 8px; }
  .hh-grid { grid-template-columns: minmax(0, 1fr); height: auto; gap: 0; }
  .hh-card { order: -1; height: 560px; margin: 0 var(--hm-pad); border-radius: 24px; cursor: pointer; }
  .hh-copy { padding: 28px var(--hm-pad) 0; }
  .hh-tabs, .hh-nav, .hh-secondary { display: none; }
  .hh-story { display: flex; gap: 6px; position: absolute; top: 14px; left: 14px; right: 14px; z-index: 5; }
  .hh-seg { position: relative; flex: 1; height: 2.5px; border-radius: 2px; background: rgba(17, 17, 17, .14); overflow: hidden; }
  .hh-seg.is-past { background: var(--hm-dark); }
  .hh-badge { top: 30px; right: 14px; width: 80px; height: 80px; }
  .hh-model.is-cut { left: 54%; height: 84%; }
  .hh-chip { left: 12px; right: 12px; bottom: 12px; width: auto; }
  .hh-mobile-btn { display: flex; margin: 24px var(--hm-pad) 0; }
  .hh-actions { display: none; }
}
@media (max-width: 640px) {
  .hh-card { height: 440px; }
  .hh-h1 { font-size: 44px; margin-top: 20px; }
  .hh-sub { font-size: 15.5px; margin-top: 16px; }
}
</style>
