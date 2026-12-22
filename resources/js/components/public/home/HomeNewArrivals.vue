<template>
  <section v-if="products.length" class="hna">
    <div class="hm-wrap">
      <div v-hm-reveal class="hm-head">
        <div>
          <span class="hm-eyebrow">{{ content.eyebrow || 'নতুন এসেছে' }}</span>
          <h2 class="hm-h2">{{ content.heading || 'এই সপ্তাহের নতুন পোশাক' }}</h2>
        </div>
        <div class="hna-chips" role="group" aria-label="ক্যাটাগরি অনুযায়ী দেখুন">
          <button v-for="c in chips" :key="c.slug" type="button" :class="['hna-chip', active === c.slug && 'is-on']" :aria-pressed="active === c.slug" @click="active = c.slug">{{ c.name }}</button>
        </div>
      </div>

      <div :key="active" class="hna-grid">
        <div v-for="(p, i) in shown" :key="p.id" v-hm-reveal="{ i: i % 4 }" :class="i >= 6 && 'hna-desk'">
          <div class="hna-item" :style="{ '--d': `${i * 0.06}s` }"><HomeProductCard :product="p" :index="i" /></div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import HomeProductCard from './HomeProductCard.vue';
import { vHmReveal } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  products: { type: Array, default: () => [] },
});

const active = ref('all');
const chips = computed(() => {
  const seen = new Map();
  for (const p of props.products) if (p.category && !seen.has(p.category.slug)) seen.set(p.category.slug, p.category.name);
  return [{ slug: 'all', name: 'সব' }, ...[...seen].map(([slug, name]) => ({ slug, name }))];
});
const shown = computed(() => (active.value === 'all' ? props.products : props.products.filter((p) => p.category?.slug === active.value)));
</script>

<style scoped>
.hna { padding-top: 112px; }
.hna-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.hna-chip { height: 44px; padding: 0 20px; border-radius: 999px; border: 1px solid var(--hm-line); font-size: 14px; font-weight: 500; color: var(--hm-dark); white-space: nowrap; transition: background-color .3s, color .3s, border-color .3s; }
.hna-chip:hover { border-color: var(--hm-dark); }
.hna-chip.is-on { background: var(--hm-dark); border-color: var(--hm-dark); color: #fff; }
/* auto-fill, at least 240px, never more than 4 across (8 products = 2 full rows) */
.hna-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(max(240px, calc((100% - 60px) / 4)), 1fr)); gap: 36px 20px; }
.hna-item { animation: hna-in .7s var(--hm-ease) both; animation-delay: var(--d); }
@keyframes hna-in { from { opacity: 0; transform: translate3d(0, 24px, 0); } to { opacity: 1; transform: none; } }

@media (max-width: 640px) {
  .hna { padding-top: 64px; }
  .hm-head { display: block; }
  .hna-chips { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; margin: 20px calc(var(--hm-pad) * -1) 0; padding: 0 var(--hm-pad); }
  .hna-chips::-webkit-scrollbar { display: none; }
  .hna-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px 12px; }
  .hna-desk { display: none; }
}
</style>
