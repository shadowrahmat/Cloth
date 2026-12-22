<template>
  <section v-if="products.length" class="hbs">
    <div class="hm-wrap">
      <div v-hm-reveal class="hm-head">
        <div>
          <span class="hm-eyebrow">{{ content.eyebrow || 'সবচেয়ে জনপ্রিয়' }}</span>
          <h2 class="hm-h2">{{ content.heading || 'সর্বাধিক বিক্রিত' }}</h2>
        </div>
        <div class="hbs-ctrl">
          <span class="hbs-line" aria-hidden="true"><i :style="{ transform: `scaleX(${progress})` }"></i></span>
          <button type="button" class="hm-round hm-round-line" :disabled="pos === 0" aria-label="আগের পণ্য" @click="move(-1)"><ArrowLeft :size="20" /></button>
          <button type="button" class="hm-round hm-round-dark" :disabled="pos >= maxPos" aria-label="পরের পণ্য" @click="move(1)"><ArrowRight :size="20" /></button>
        </div>
      </div>

      <div ref="viewport" class="hbs-view">
        <ul class="hbs-track" :style="{ transform: `translate3d(calc(${-pos} * (var(--w) + 20px)), 0, 0)` }">
          <li v-for="(p, i) in products" :key="p.id" v-hm-reveal="{ i: Math.min(i, 3) }" class="hbs-item">
            <HomeProductCard :product="p" :index="i" :rank="i + 1" />
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { ArrowLeft, ArrowRight } from 'lucide-vue-next';
import HomeProductCard from './HomeProductCard.vue';
import { vHmReveal } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  products: { type: Array, default: () => [] },
});

const visible = ref(4);
const pos = ref(0);
const maxPos = computed(() => Math.max(0, props.products.length - visible.value));
const progress = computed(() => Math.min(1, (pos.value + visible.value) / Math.max(1, props.products.length)));
const move = (d) => { pos.value = Math.min(maxPos.value, Math.max(0, pos.value + d)); };

const fit = () => {
  const w = window.innerWidth;
  visible.value = w > 1100 ? 4 : w > 640 ? 2 : 1;
  pos.value = Math.min(pos.value, maxPos.value);
};
onMounted(() => { fit(); window.addEventListener('resize', fit); });
onBeforeUnmount(() => window.removeEventListener('resize', fit));
</script>

<style scoped>
.hbs { padding-top: 128px; }
.hbs-ctrl { display: flex; align-items: center; gap: 10px; }
.hbs-line { width: 160px; height: 2px; background: var(--hm-line); margin-right: 14px; overflow: hidden; }
.hbs-line i { display: block; height: 100%; background: var(--hm-dark); transform-origin: left; transition: transform .7s var(--hm-ease); }
.hbs-view { overflow: hidden; --n: 4; --w: calc((100% - (var(--n) - 1) * 20px) / var(--n)); }
.hbs-track { display: flex; gap: 20px; transition: transform .7s var(--hm-ease); }
.hbs-item { flex: 0 0 var(--w); min-width: 0; }
@media (max-width: 1100px) { .hbs-view { --n: 2; } }

@media (max-width: 640px) {
  .hbs { padding-top: 72px; }
  .hbs-ctrl { display: none; }
  .hbs-view { overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; margin: 0 calc(var(--hm-pad) * -1); padding: 0 var(--hm-pad); scroll-padding: 0 var(--hm-pad); }
  .hbs-view::-webkit-scrollbar { display: none; }
  .hbs-track { transform: none !important; gap: 12px; }
  .hbs-item { flex: 0 0 230px; scroll-snap-align: start; }
}
</style>
