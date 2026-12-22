<template>
  <section v-if="cards.length" class="hcat">
    <div class="hm-wrap">
      <div v-hm-reveal class="hm-head">
        <div>
          <span class="hm-eyebrow">{{ content.eyebrow || 'ক্যাটাগরি' }}</span>
          <h2 class="hm-h2">{{ content.heading || 'আপনার স্টাইল খুঁজুন' }}</h2>
        </div>
        <router-link to="/collections" class="hm-link">সব প্রোডাক্ট দেখুন →</router-link>
      </div>

      <div class="hcat-grid hm-swipe-mobile">
        <router-link v-for="(c, i) in cards" :key="c.link + i" v-hm-reveal="{ i }" :to="c.link" class="hcat-card" :style="{ background: c.tint }">
          <span class="hcat-media">
            <img :src="c.image" :alt="c.name" :class="c.cut ? 'is-cut' : 'is-photo'" loading="lazy" decoding="async" />
          </span>
          <span class="hcat-foot">
            <span class="min-w-0">
              <span class="hcat-name">{{ c.name }}</span>
              <span class="hcat-sub">{{ c.subline }}</span>
            </span>
            <span class="hcat-arrow" aria-hidden="true"><ArrowRight :size="20" /></span>
          </span>
        </router-link>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { ArrowRight } from 'lucide-vue-next';
import { vHmReveal, bnNumber, TINTS } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  categories: { type: Array, default: () => [] }, // real categories from the API
});

// builder cards (name, subline, tint, cut-out image, link) win; real categories fill the rest
const cards = computed(() => {
  const own = Array.isArray(props.content.cards) ? props.content.cards : [];
  return [0, 1, 2, 3].map((i) => {
    const o = own[i] || {};
    const c = props.categories[i] || {};
    if (!o.name && !c.name) return null;
    return {
      name: o.name || c.name,
      subline: o.subline || (c.count ? `${bnNumber(c.count)}টি ডিজাইন` : ''),
      tint: o.tint || TINTS[i % TINTS.length],
      image: o.image || c.image,
      cut: !!o.image,
      link: o.link || c.link || '/collections',
    };
  }).filter((c) => c && c.image);
});
</script>

<style scoped>
.hcat { padding-top: 112px; }
.hcat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
.hcat-card { position: relative; height: 440px; border-radius: 24px; padding: 24px; display: flex; flex-direction: column; justify-content: flex-end; overflow: hidden; isolation: isolate; }
.hcat-media { position: absolute; inset: 24px 24px 96px; display: flex; align-items: center; justify-content: center; z-index: -1; }
.hcat-media img { transition: transform .7s var(--hm-ease); }
.hcat-media img.is-cut { width: 76%; height: 100%; object-fit: contain; }
.hcat-media img.is-photo { width: 76%; aspect-ratio: 4 / 5; max-height: 100%; object-fit: cover; border-radius: 16px; }
.hcat-card:hover .hcat-media img, .hcat-card:focus-visible .hcat-media img { transform: translate3d(0, -14px, 0) rotate(-4deg) scale(1.04); }
.hcat-foot { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.hcat-name { display: block; font-size: 24px; font-weight: 600; line-height: 1.25; }
.hcat-sub { display: block; font-size: 14px; color: var(--hm-muted); margin-top: 2px; }
.hcat-arrow { width: 48px; height: 48px; border-radius: 999px; border: 1px solid var(--hm-dark); display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: background-color .4s, color .4s, transform .5s var(--hm-ease); }
.hcat-card:hover .hcat-arrow, .hcat-card:focus-visible .hcat-arrow { background: var(--hm-dark); color: #fff; transform: rotate(-45deg); }

@media (max-width: 640px) {
  .hcat { padding-top: 64px; }
  .hcat-grid { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; gap: 12px; margin: 0 calc(var(--hm-pad) * -1); padding: 0 var(--hm-pad); scroll-padding: 0 var(--hm-pad); }
  .hcat-grid::-webkit-scrollbar { display: none; }
  .hcat-card { flex: 0 0 210px; height: 290px; padding: 16px; border-radius: 20px; scroll-snap-align: start; }
  .hcat-media { inset: 14px 14px 72px; }
  .hcat-name { font-size: 18px; }
  .hcat-sub { font-size: 13px; }
  .hcat-arrow { width: 44px; height: 44px; }
}
</style>
