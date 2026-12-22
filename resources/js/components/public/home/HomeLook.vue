<template>
  <section v-if="items.length" class="hlk">
    <div class="hm-wrap hlk-grid">
      <div v-hm-reveal="{ zoom: true }" class="hlk-card">
        <span class="hlk-mark" aria-hidden="true">The Look</span>
        <img :src="image" alt="পুরো লুক" :class="['hlk-model', cut ? 'is-cut' : 'is-photo']" loading="lazy" decoding="async" />
        <div v-for="(it, i) in items" :key="it.product.id" class="hlk-spot-wrap" :style="{ left: `${it.x}%`, top: `${it.y}%` }">
          <button type="button" :class="['hm-spot', active === i && 'is-on']" :aria-label="`${it.product.name} — ${taka(it.product.price)}`" :aria-pressed="active === i"
            @mouseenter="active = i" @focus="active = i" @click="active = active === i ? -1 : i"><i></i></button>
          <span :class="['hlk-label', active === i && 'is-on', it.x > 60 && 'is-left']" aria-hidden="true">{{ it.product.name }} · {{ taka(it.product.price) }}</span>
        </div>
      </div>

      <div class="hlk-info">
        <div v-hm-reveal>
          <span class="hm-eyebrow">{{ content.eyebrow || 'SHOP THE LOOK' }}</span>
          <h2 class="hm-h2">{{ content.heading || 'পুরো লুকটা এক ক্লিকে' }}</h2>
          <p class="hlk-help">{{ content.description || 'ছবির বিন্দুতে বা নিচের তালিকায় হাত রাখুন — কোন পোশাক কোনটা, দেখে নিন।' }}</p>
        </div>

        <ul class="hlk-rows">
          <li v-for="(it, i) in items" :key="it.product.id" v-hm-reveal="{ i: i + 1 }" :class="['hlk-row', active === i && 'is-on']" @mouseenter="active = i">
            <router-link :to="`/product/${it.product.slug}`" class="hlk-thumb" :style="{ background: tintOf(it.product.colors?.[0]?.code, i) }" @focus="active = i">
              <img :src="it.product.image" :alt="it.product.name" loading="lazy" />
            </router-link>
            <div class="min-w-0 flex-1">
              <router-link :to="`/product/${it.product.slug}`" class="hlk-name" @focus="active = i">{{ it.product.name }}</router-link>
              <p class="hlk-meta">{{ meta(it.product) }}</p>
              <p class="hlk-price">{{ taka(it.product.price) }}</p>
            </div>
            <button type="button" class="hm-round hm-round-dark hlk-add" :disabled="busy[it.product.id]" :aria-label="`${it.product.name} কার্টে যোগ করুন`" @click="add(it.product)" @focus="active = i">
              <Check v-if="added[it.product.id] || inCart(it.product.id)" :size="18" /><Plus v-else :size="18" />
            </button>
          </li>
        </ul>

        <div v-hm-reveal="{ i: 4 }" class="hlk-total">
          <span>পুরো লুকের মোট দাম</span>
          <strong>{{ taka(total) }}</strong>
        </div>
        <button v-hm-reveal="{ i: 4 }" type="button" class="hm-btn hm-btn-plain hlk-all" :disabled="addingAll" @click="addAll">
          {{ addingAll ? 'যোগ হচ্ছে…' : 'পুরো লুক কার্টে যোগ করুন' }}
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Plus, Check } from 'lucide-vue-next';
import { useHomeCart, vHmReveal, taka, tintOf, bnNumber } from './homeKit';

const props = defineProps({
  content: { type: Object, default: () => ({}) },
  look: { type: Object, default: () => ({ image: '', items: [] }) },
  fallbackImage: { type: String, default: '' },
});

const { add, added, busy, inCart, toast } = useHomeCart();
const items = computed(() => (props.look?.items || []).filter((i) => i.product).slice(0, 3));
const cut = computed(() => !!props.look?.image);
const image = computed(() => props.look?.image || props.fallbackImage || items.value[0]?.product.image);
const active = ref(0);
const total = computed(() => items.value.reduce((s, i) => s + Number(i.product.price || 0), 0));
const meta = (p) => [p.category?.name, p.colors?.map((c) => c.name).join(' / ')].filter(Boolean).join(' · ');

const addingAll = ref(false);
const addAll = async () => {
  addingAll.value = true;
  let n = 0;
  let skipped = 0;
  for (const it of items.value) {
    if (inCart(it.product.id)) { skipped++; continue; }
    if (await add(it.product, undefined, { silent: true })) n++;
  }
  addingAll.value = false;
  if (n) toast.success(`${bnNumber(n)}টি পোশাক কার্টে যোগ হয়েছে${skipped ? ` (${bnNumber(skipped)}টি আগেই ছিল)` : ''}`);
  else if (skipped) toast.info('পুরো লুকটা আগেই আপনার কার্টে আছে');
  else toast.error('কার্টে যোগ করা যায়নি — স্টক দেখে নিন');
};
</script>

<style scoped>
.hlk { padding-top: 128px; }
.hlk-grid { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 64px; align-items: center; }
.hlk-card { position: relative; height: 700px; border-radius: 28px; background: var(--hm-tint); overflow: hidden; isolation: isolate; }
.hlk-mark { position: absolute; top: 4%; left: 5%; font-family: var(--font-serif); font-style: italic; font-size: clamp(90px, 10vw, 170px); line-height: 1; opacity: .06; white-space: nowrap; pointer-events: none; }
.hlk-model { position: absolute; pointer-events: none; }
.hlk-model.is-cut { left: 50%; bottom: 0; height: 88%; transform: translateX(-50%); }
.hlk-model.is-photo { inset: 0; width: 100%; height: 100%; object-fit: cover; }
.hlk-spot-wrap { position: absolute; z-index: 3; width: 0; height: 0; }
.hlk-spot-wrap .hm-spot { left: 0; top: 0; }
.hlk-label { position: absolute; left: 30px; top: 0; transform: translate3d(-6px, -50%, 0); white-space: nowrap; height: 40px; padding: 0 16px; border-radius: 999px; background: #fff; color: var(--hm-dark); font-size: 13.5px; font-weight: 600; display: flex; align-items: center; box-shadow: 0 10px 24px rgba(17, 17, 17, .12); opacity: 0; pointer-events: none; transition: opacity .35s var(--hm-ease), transform .35s var(--hm-ease); }
.hlk-label.is-left { left: auto; right: 30px; transform: translate3d(6px, -50%, 0); }
.hlk-label.is-on { opacity: 1; transform: translate3d(0, -50%, 0); }

.hlk-help { margin-top: 14px; font-size: 16px; line-height: 1.6; color: var(--hm-muted); }
.hlk-rows { margin-top: 32px; display: grid; gap: 10px; }
.hlk-row { display: flex; align-items: center; gap: 14px; padding: 10px; border-radius: 20px; border: 1px solid transparent; transition: background-color .35s, border-color .35s; }
.hlk-row.is-on { background: #fff; border-color: var(--hm-dark); }
.hlk-thumb { width: 76px; height: 76px; border-radius: 14px; overflow: hidden; flex-shrink: 0; }
.hlk-thumb img { width: 100%; height: 100%; object-fit: cover; }
.hlk-name { display: block; font-size: 15px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.hlk-meta { font-size: 13px; color: var(--hm-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.hlk-price { font-size: 15px; font-weight: 700; margin-top: 2px; }
.hlk-add { width: 48px; height: 48px; }
.hlk-total { margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--hm-line); display: flex; align-items: baseline; justify-content: space-between; font-size: 15px; color: var(--hm-muted); }
.hlk-total strong { font-size: 24px; color: var(--hm-dark); }
.hlk-all { margin-top: 18px; width: 100%; }

@media (max-width: 960px) {
  .hlk { padding-top: 88px; }
  .hlk-grid { grid-template-columns: minmax(0, 1fr); gap: 36px; }
}
@media (max-width: 640px) {
  .hlk { padding-top: 64px; }
  .hlk-card { height: 480px; border-radius: 24px; }
  .hlk-label, .hlk-label.is-left { left: 50%; right: auto; top: -30px; transform: translate3d(-50%, -50%, 0); }
  .hlk-label.is-on { transform: translate3d(-50%, -50%, 0); }
}
</style>
