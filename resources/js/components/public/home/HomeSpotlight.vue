<template>
  <section v-if="product" class="hsp">
    <div class="hm-wrap hsp-grid">
      <!-- stage -->
      <div v-hm-reveal="{ zoom: true }" class="hsp-stage" :style="{ backgroundColor: color.tint }">
        <svg class="hsp-ring" viewBox="0 0 600 600" aria-hidden="true">
          <defs><path id="hsp-ring-path" d="M300,300 m-250,0 a250,250 0 1,1 500,0 a250,250 0 1,1 -500,0" /></defs>
          <text><textPath href="#hsp-ring-path" textLength="1565" lengthAdjust="spacing">{{ ring }}</textPath></text>
        </svg>
        <div class="hsp-img-wrap">
          <img :key="colorIdx" :src="color.image" :alt="`${product.name}${color.name ? ' — ' + color.name : ''}`" class="hsp-img" loading="lazy" decoding="async" />
        </div>
        <span class="hsp-tag hsp-tag-1">{{ content.tag_1 || '২৬০ GSM কটন' }}</span>
        <span class="hsp-tag hsp-tag-2">{{ content.tag_2 || 'ড্রপ-শোল্ডার ব্যাগি ফিট' }}</span>
      </div>

      <!-- details -->
      <div class="hsp-info">
        <span v-hm-reveal class="hsp-pill">{{ content.eyebrow || 'সপ্তাহের স্পটলাইট' }}</span>
        <h2 v-hm-reveal="{ i: 1 }" class="hm-h2 hsp-name"><router-link :to="`/product/${product.slug}`">{{ product.name }}</router-link></h2>
        <p v-hm-reveal="{ i: 1 }" class="hsp-price">{{ taka(product.price) }} <s v-if="product.compare_at_price">{{ taka(product.compare_at_price) }}</s></p>
        <p v-if="product.description" v-hm-reveal="{ i: 2 }" class="hsp-desc">{{ product.description }}</p>

        <div v-if="colors.length > 1 || color.name" v-hm-reveal="{ i: 2 }" class="hsp-block">
          <p class="hsp-label">রং: <strong>{{ color.name || '—' }}</strong></p>
          <div class="hsp-swatches" role="radiogroup" aria-label="রং বাছুন">
            <button v-for="(c, i) in colors" :key="c.name + i" type="button" role="radio" :aria-checked="i === colorIdx" :aria-label="c.name || `রং ${i + 1}`"
              :class="['hsp-swatch', i === colorIdx && 'is-on']" @click="pickColor(i)">
              <i :style="{ background: c.code || c.tint }"></i>
            </button>
          </div>
        </div>

        <div v-if="color.sizes.length" v-hm-reveal="{ i: 3 }" class="hsp-block">
          <div class="flex items-center justify-between gap-3">
            <p class="hsp-label">সাইজ<template v-if="size">: <strong>{{ size }}</strong></template></p>
            <router-link to="/pages/size-guide" class="hm-link hsp-guide">সাইজ গাইড</router-link>
          </div>
          <div class="hsp-sizes" role="radiogroup" aria-label="সাইজ বাছুন">
            <button v-for="s in color.sizes" :key="s.variant_id" type="button" role="radio" :aria-checked="size === s.size" :disabled="s.stock <= 0"
              :aria-label="s.stock <= 0 ? `${s.size} — স্টক শেষ` : s.size" :class="['hsp-size', size === s.size && 'is-on']" @click="size = s.size">{{ s.size }}</button>
          </div>
        </div>

        <div v-hm-reveal="{ i: 3 }" class="hsp-actions">
          <button type="button" class="hm-btn hm-btn-plain hsp-add" :disabled="!canBuy || busy[product.id]" @click="addSpot">
            <template v-if="added[product.id]">কার্টে যোগ হয়েছে ✓</template>
            <template v-else-if="!canBuy">স্টক শেষ</template>
            <template v-else>কার্টে যোগ করুন · {{ taka(product.price) }}</template>
          </button>
          <button type="button" :class="['hm-round hm-round-line hsp-wish', wished(product) && 'is-on']" :aria-pressed="wished(product)"
            :aria-label="wished(product) ? 'উইশলিস্ট থেকে সরান' : 'উইশলিস্টে রাখুন'" @click="toggleWish(product)">
            <Heart :size="20" :fill="wished(product) ? 'currentColor' : 'none'" :stroke-width="1.7" />
          </button>
        </div>

        <ul v-hm-reveal="{ i: 4 }" class="hsp-features">
          <li v-for="f in features" :key="f"><span :style="{ background: color.tint }"><Check :size="14" /></span>{{ f }}</li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { Heart, Check } from 'lucide-vue-next';
import { useHomeCart, vHmReveal, taka, tintOf } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  product: { type: Object, default: null },
});

const { add, added, busy, wished, toggleWish, toast } = useHomeCart();

const ring = computed(() => props.content.ring_text || 'HEAVYWEIGHT COTTON • 260 GSM • DRAWER CLOTHING • BAGGY FIT •');
const features = computed(() => (props.content.features || []).filter(Boolean).slice(0, 3));
const colors = computed(() => (props.product?.spot_colors || []).map((c, i) => ({ ...c, tint: c.tint || tintOf(c.code, i), sizes: c.sizes || [] })));
const colorIdx = ref(0);
const color = computed(() => colors.value[colorIdx.value] || { name: '', image: props.product?.image, tint: tintOf(null), sizes: [] });
const size = ref('');

const firstInStock = () => color.value.sizes.find((s) => s.stock > 0)?.size || '';
const pickColor = (i) => {
  colorIdx.value = i;
  if (!color.value.sizes.some((s) => s.size === size.value && s.stock > 0)) size.value = firstInStock();
};
watch(() => props.product?.id, () => { colorIdx.value = 0; size.value = firstInStock(); }, { immediate: true });

const variant = computed(() => color.value.sizes.find((s) => s.size === size.value && s.stock > 0) || null);
const canBuy = computed(() => (color.value.sizes.length ? color.value.sizes.some((s) => s.stock > 0) : props.product?.in_stock !== false));

const addSpot = () => {
  if (color.value.sizes.length && !variant.value) {
    toast.error('আগে একটা সাইজ বাছুন');
    return;
  }
  const v = variant.value ? { id: variant.value.variant_id, size: variant.value.size, color: color.value.name || null } : null;
  add(props.product, v);
};
</script>

<style scoped>
.hsp { padding-top: 128px; }
.hsp-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 72px; align-items: center; }

.hsp-stage { position: relative; aspect-ratio: 1; border-radius: 32px; overflow: hidden; transition: background-color .7s var(--hm-ease); isolation: isolate; }
.hsp-ring { position: absolute; inset: 0; width: 100%; height: 100%; opacity: .35; animation: hsp-spin 40s linear infinite; }
.hsp-ring text { font-family: var(--font-serif); font-size: 30px; fill: var(--hm-dark); }
.hsp-img-wrap { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; perspective: 1200px; }
.hsp-img { width: 58%; aspect-ratio: 4 / 5; object-fit: cover; border-radius: 20px; box-shadow: 0 30px 60px rgba(17, 17, 17, .12); animation: hsp-flip .85s var(--hm-ease) both; }
@keyframes hsp-flip { from { opacity: 0; transform: rotateY(-80deg); } to { opacity: 1; transform: none; } }
@keyframes hsp-spin { to { transform: rotate(360deg); } }
.hsp-tag { position: absolute; z-index: 2; height: 40px; padding: 0 18px; border-radius: 999px; display: inline-flex; align-items: center; font-size: 14px; font-weight: 600; box-shadow: 0 10px 24px rgba(17, 17, 17, .1); animation: hsp-bob 4.5s ease-in-out infinite; }
.hsp-tag-1 { top: 12%; left: 8%; background: #fff; color: var(--hm-dark); }
.hsp-tag-2 { bottom: 12%; right: 8%; background: var(--hm-dark); color: #fff; animation-delay: -2.25s; }
@keyframes hsp-bob { 0%, 100% { transform: translate3d(0, -6px, 0); } 50% { transform: translate3d(0, 6px, 0); } }

.hsp-pill { display: inline-flex; align-items: center; height: 34px; padding: 0 16px; border-radius: 999px; border: 1px solid var(--hm-line); font-size: 13px; font-weight: 600; }
.hsp-name { margin-top: 20px; }
.hsp-price { margin-top: 14px; font-size: 28px; font-weight: 700; display: flex; align-items: baseline; gap: 10px; }
.hsp-price s { font-size: 18px; font-weight: 500; color: var(--hm-muted); }
.hsp-desc { margin-top: 14px; font-size: 17px; line-height: 1.65; color: var(--hm-muted); max-width: 520px; text-wrap: pretty; }
.hsp-block { margin-top: 28px; }
.hsp-label { font-size: 15px; color: var(--hm-muted); margin-bottom: 12px; }
.hsp-guide { font-size: 14px; margin-top: -12px; }
.hsp-label strong { color: var(--hm-dark); font-weight: 600; }
.hsp-swatches { display: flex; flex-wrap: wrap; gap: 8px; }
.hsp-swatch { width: 44px; height: 44px; border-radius: 999px; display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 0 2px transparent; transition: box-shadow .3s; }
.hsp-swatch i { width: 32px; height: 32px; border-radius: 999px; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12); }
.hsp-swatch.is-on { box-shadow: inset 0 0 0 2px var(--hm-dark); }
.hsp-sizes { display: flex; flex-wrap: wrap; gap: 8px; }
.hsp-size { width: 56px; height: 48px; border-radius: 999px; border: 1px solid var(--hm-line); font-size: 14px; font-weight: 600; transition: background-color .3s, color .3s, border-color .3s; }
.hsp-size:hover:not(:disabled) { border-color: var(--hm-dark); }
.hsp-size.is-on { background: var(--hm-dark); border-color: var(--hm-dark); color: #fff; }
.hsp-size:disabled { color: var(--hm-muted); text-decoration: line-through; opacity: .55; cursor: not-allowed; }
.hsp-actions { margin-top: 32px; display: flex; gap: 12px; }
.hsp-add { height: 58px; flex: 1; max-width: 420px; }
.hsp-wish { width: 58px; height: 58px; }
.hsp-wish.is-on { background: var(--hm-dark); color: #fff; }
.hsp-features { margin-top: 32px; display: grid; gap: 12px; }
.hsp-features li { display: flex; align-items: center; gap: 12px; font-size: 15px; }
.hsp-features span { width: 28px; height: 28px; border-radius: 999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: background-color .7s var(--hm-ease); }

@media (max-width: 960px) {
  .hsp { padding-top: 88px; }
  .hsp-grid { grid-template-columns: minmax(0, 1fr); gap: 36px; }
}
@media (max-width: 640px) {
  .hsp { padding-top: 64px; }
  .hsp-stage { border-radius: 24px; }
  .hsp-tag { height: 34px; padding: 0 14px; font-size: 12.5px; }
  .hsp-price { font-size: 24px; }
  .hsp-desc { font-size: 15.5px; }
  .hsp-sizes { display: grid; grid-template-columns: repeat(5, 1fr); }
  .hsp-size { width: auto; }
  .hsp-add { max-width: none; }
}
</style>
