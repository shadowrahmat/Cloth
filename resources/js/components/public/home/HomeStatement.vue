<template>
  <section class="hst">
    <div class="hst-wrap">
      <span v-hm-reveal class="hm-eyebrow">{{ content.eyebrow || 'DRAWER-এর কথা' }}</span>
      <p ref="para" class="hst-text">
        <span class="sr-only">{{ text }}</span>
        <span aria-hidden="true"><span v-for="(w, i) in words" :key="i" ref="wordEls" class="hst-w">{{ w + ' ' }}</span></span>
      </p>
      <router-link v-hm-reveal :to="content.link || '/about'" class="hm-link hst-link">{{ content.link_text || 'আমাদের গল্প পড়ুন' }} →</router-link>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { vHmReveal, reduceMotion } from './homeKit';

const props = defineProps({ content: { type: Object, default: () => ({}) } });
const DEFAULT = 'আমরা বানাই প্রতিদিনের পোশাক: ভারী কটন, পরিষ্কার কাট আর এমন ফিট, যা পরে আপনি থাকতে পারেন একদম নিজের মতো।';
const text = computed(() => (props.content.text || DEFAULT).trim());
const words = computed(() => text.value.split(/\s+/));

const para = ref(null);
const wordEls = ref([]);
let raf = 0;
let io = null;

// each word goes from light to full as the paragraph moves up the screen
const paint = () => {
  raf = 0;
  const el = para.value;
  if (!el) return;
  const r = el.getBoundingClientRect();
  const vh = window.innerHeight;
  const p = Math.min(1, Math.max(0, (vh * 0.85 - r.top) / (r.height + vh * 0.4)));
  const n = wordEls.value.length;
  wordEls.value.forEach((w, i) => {
    w.style.opacity = String(0.2 + 0.8 * Math.min(1, Math.max(0, p * n - i)));
  });
};
const onScroll = () => { if (!raf) raf = requestAnimationFrame(paint); };

onMounted(() => {
  if (reduceMotion()) return; // stays fully dark
  paint();
  if (typeof IntersectionObserver === 'undefined') {
    window.addEventListener('scroll', onScroll, { passive: true });
    return;
  }
  io = new IntersectionObserver(([e]) => {
    if (e.isIntersecting) window.addEventListener('scroll', onScroll, { passive: true });
    else window.removeEventListener('scroll', onScroll);
    paint();
  });
  io.observe(para.value);
});
onBeforeUnmount(() => {
  io?.disconnect();
  window.removeEventListener('scroll', onScroll);
  cancelAnimationFrame(raf);
});
</script>

<style scoped>
.hst-wrap { max-width: var(--hm-max); margin: 0 auto; padding: 152px var(--hm-pad) 120px; }
.hst-wrap > * { max-width: 1200px; }
.hst-text { font-family: var(--font-sans); font-size: clamp(30px, 3.8vw, 54px); font-weight: 600; line-height: 1.38; color: var(--hm-dark); text-wrap: pretty; }
.hst-w { transition: opacity .2s linear; }
.hst-link { margin-top: 28px; }
@media (max-width: 640px) {
  .hst-wrap { padding-top: 88px; padding-bottom: 72px; }
  .hst-text { font-size: 29px; }
}
</style>
