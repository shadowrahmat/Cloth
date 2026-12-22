<template>
  <section ref="root" :class="['hpr hm-on-dark', seen && 'is-seen']">
    <div class="hm-wrap">
      <div v-hm-reveal class="hpr-head">
        <span class="hm-eyebrow hpr-eyebrow">{{ content.eyebrow || 'আমাদের প্রতিশ্রুতি' }}</span>
        <h2 class="hm-h2 hpr-h2">{{ content.heading || 'সততা ও মানের প্রতিশ্রুতি' }}</h2>
      </div>
      <dl class="hpr-grid">
        <div v-for="(s, i) in stats" :key="i" v-hm-reveal="{ i }" class="hpr-stat" :style="{ '--d': `${i * 0.12}s` }">
          <span class="hpr-rule" aria-hidden="true"></span>
          <dt class="sr-only">{{ s.label }}</dt>
          <dd>
            <span class="hpr-num" :aria-label="`${bnNumber(s.value)}${s.suffix}`"><span aria-hidden="true">{{ bnNumber(shown[i]) }}</span></span><span class="hpr-suffix" aria-hidden="true">{{ s.suffix }}</span>
            <span class="hpr-label" aria-hidden="true">{{ s.label }}</span>
          </dd>
        </div>
      </dl>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { vHmReveal, bnNumber, parseNum, reduceMotion } from './homeKit';

const props = defineProps({ content: { type: Object, default: () => ({}) } });

const DEFAULTS = [
  { number: '১০০', suffix: '%', label: 'প্রিমিয়াম কটন' },
  { number: '২৬০', suffix: ' GSM', label: 'হেভিওয়েট টি-শার্টের কাপড়' },
  { number: '৪০', suffix: '+ ঘণ্টা', label: 'কারিগরি ও টেইলারিং' },
  { number: '৭', suffix: ' দিন', label: 'সহজ সাইজ এক্সচেঞ্জ' },
];
const stats = computed(() => {
  const list = Array.isArray(props.content.stats) && props.content.stats.some((s) => s?.number) ? props.content.stats : DEFAULTS;
  return list.filter((s) => s?.number).slice(0, 4).map((s) => ({ value: parseNum(s.number), suffix: s.suffix || '', label: s.label || '' }));
});

const root = ref(null);
const seen = ref(false);
// final values unless we get to count up
const counting = ref(null);
const shown = computed(() => stats.value.map((s, i) => (counting.value ? counting.value[i] : s.value)));

let io = null;
let raf = 0;
const countUp = () => {
  const start = performance.now();
  const dur = 1600;
  const tick = (t) => {
    const k = Math.min(1, (t - start) / dur);
    const e = 1 - Math.pow(1 - k, 3);
    counting.value = stats.value.map((s) => Math.round(s.value * e));
    if (k < 1) raf = requestAnimationFrame(tick);
    else counting.value = null;
  };
  raf = requestAnimationFrame(tick);
};

onMounted(() => {
  if (reduceMotion() || typeof IntersectionObserver === 'undefined') { seen.value = true; return; }
  counting.value = stats.value.map(() => 0);
  io = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting) return;
    seen.value = true;
    countUp();
    io.disconnect();
  }, { threshold: 0.35 });
  io.observe(root.value);
});
onBeforeUnmount(() => { io?.disconnect(); cancelAnimationFrame(raf); });
</script>

<style scoped>
.hpr { margin-top: 128px; background: var(--hm-dark); color: #fff; padding: 104px 0; }
.hpr-head { text-align: center; margin-bottom: 64px; }
.hpr-eyebrow { color: var(--hm-sand); }
.hpr-h2 { color: #fff; }
.hpr-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 40px 32px; }
.hpr-stat { position: relative; padding-top: 28px; }
.hpr-rule { position: absolute; top: 0; left: 0; right: 0; height: 1px; background: rgba(255, 255, 255, .28); transform: scaleX(0); transform-origin: left; transition: transform 1.2s var(--hm-ease); transition-delay: var(--d); }
.is-seen .hpr-rule { transform: scaleX(1); }
.hpr-num { font-family: var(--font-serif); font-size: 64px; line-height: 1; font-variant-numeric: tabular-nums; }
.hpr-suffix { font-family: var(--font-serif); font-size: 30px; margin-left: 2px; }
.hpr-label { display: block; margin-top: 14px; font-size: 16px; color: var(--hm-sand); }
@media (max-width: 640px) {
  .hpr { margin-top: 80px; padding: 64px 0; }
  .hpr-head { margin-bottom: 40px; }
  .hpr-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 32px 16px; }
  .hpr-num { font-size: 42px; }
  .hpr-suffix { font-size: 22px; }
  .hpr-label { font-size: 14px; }
}
</style>
