<template>
  <article class="hpc">
    <div class="hpc-media" :style="{ background: tint }">
      <router-link :to="`/product/${product.slug}`" class="hpc-img" :aria-label="product.name" tabindex="-1">
        <img :src="product.image" :alt="product.name" loading="lazy" decoding="async" />
      </router-link>

      <span v-if="badge" :class="['hpc-badge', badgeLight && 'is-light']">{{ badge }}</span>

      <button type="button" :class="['hpc-wish', wished(product) && 'is-on']" :aria-pressed="wished(product)"
        :aria-label="wished(product) ? `${product.name} উইশলিস্ট থেকে সরান` : `${product.name} উইশলিস্টে রাখুন`" @click="toggleWish(product)">
        <Heart :size="18" :fill="wished(product) ? 'currentColor' : 'none'" :stroke-width="1.7" />
      </button>

      <!-- hover / keyboard quick add -->
      <button v-if="canBuy" type="button" class="hpc-quick" :disabled="busy[product.id]" @click="add(product)">
        <template v-if="added[product.id]">কার্টে যোগ হয়েছে ✓</template>
        <template v-else>+ দ্রুত কার্টে যোগ করুন</template>
      </button>
      <span v-else class="hpc-quick is-out" aria-hidden="true">স্টক শেষ</span>

      <!-- phones: always-visible round add -->
      <button v-if="canBuy" type="button" class="hpc-plus" :disabled="busy[product.id]" :aria-label="`${product.name} কার্টে যোগ করুন`" @click="add(product)">
        <Check v-if="added[product.id]" :size="18" /><Plus v-else :size="18" />
      </button>
    </div>

    <div class="hpc-body">
      <p v-if="product.category" class="hpc-cat">{{ product.category.name }}</p>
      <h3 class="hpc-name"><router-link :to="`/product/${product.slug}`">{{ product.name }}</router-link></h3>
      <p class="hpc-price">
        <span>{{ taka(product.price) }}</span>
        <s v-if="product.compare_at_price">{{ taka(product.compare_at_price) }}</s>
      </p>
      <ul v-if="product.colors?.length" class="hpc-dots" :aria-label="`রং: ${product.colors.map((c) => c.name).join(', ')}`">
        <li v-for="c in product.colors.slice(0, 5)" :key="c.name" :style="{ background: c.code }" :title="c.name"></li>
      </ul>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { Heart, Plus, Check } from 'lucide-vue-next';
import { useHomeCart, taka, bnNumber, tintOf, pickVariant } from './homeKit';

const props = defineProps({
  product: { type: Object, required: true },
  index: { type: Number, default: 0 },
  rank: { type: Number, default: 0 }, // best sellers: #১, #২ …
});

const { add, added, busy, wished, toggleWish } = useHomeCart();
const tint = computed(() => tintOf(props.product.colors?.[0]?.code, props.index));
const canBuy = computed(() => ((props.product.variants || []).length ? !!pickVariant(props.product) : props.product.in_stock !== false));
const badgeLight = computed(() => props.rank > 0);
const badge = computed(() => {
  if (props.rank) return `#${bnNumber(props.rank)} বেস্টসেলার`;
  if (props.product.discount) return `-${bnNumber(props.product.discount)}%`;
  return props.product.is_new ? 'নতুন' : '';
});
</script>

<style scoped>
.hpc { position: relative; }
.hpc-media { position: relative; aspect-ratio: 4 / 5; border-radius: 20px; overflow: hidden; transition: background-color .7s var(--hm-ease); isolation: isolate; }
.hpc-img { position: absolute; inset: 0; display: block; }
.hpc-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s var(--hm-ease); }
@media (hover: hover) { .hpc:hover .hpc-img img { transform: translateY(-6px) scale(1.07); } }

.hpc-badge { position: absolute; top: 12px; left: 12px; z-index: 2; height: 28px; padding: 0 12px; border-radius: 999px; background: var(--hm-dark); color: #fff; font-size: 12.5px; font-weight: 600; display: inline-flex; align-items: center; }
.hpc-badge.is-light { background: #fff; color: var(--hm-dark); }
.hpc-wish { position: absolute; top: 10px; right: 10px; z-index: 2; width: 44px; height: 44px; border-radius: 999px; background: rgba(255, 255, 255, .72); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); color: var(--hm-dark); display: flex; align-items: center; justify-content: center; transition: background-color .3s, transform .3s var(--hm-ease); }
.hpc-wish:hover { background: #fff; transform: scale(1.06); }
.hpc-wish.is-on { background: var(--hm-dark); color: #fff; }

.hpc-quick { position: absolute; left: 12px; right: 12px; bottom: 12px; z-index: 2; height: 48px; border-radius: 999px; background: var(--hm-dark); color: #fff; font-size: 14px; font-weight: 600; display: flex; align-items: center; justify-content: center; transform: translate3d(0, calc(100% + 16px), 0); transition: transform .5s var(--hm-ease); }
.hpc-quick.is-out { background: rgba(255, 255, 255, .85); color: var(--hm-muted); }
.hpc:hover .hpc-quick, .hpc-quick:focus-visible, .hpc:focus-within .hpc-quick { transform: none; }
.hpc-plus { display: none; }
@media (hover: none) {
  .hpc-quick { display: none; }
  .hpc-plus { display: flex; position: absolute; right: 10px; bottom: 10px; z-index: 2; width: 44px; height: 44px; border-radius: 999px; background: var(--hm-dark); color: #fff; align-items: center; justify-content: center; }
}

.hpc-body { padding-top: 14px; }
.hpc-cat { font-size: 13px; color: var(--hm-muted); margin-bottom: 4px; }
.hpc-name { font-family: var(--font-sans); font-size: 16px; font-weight: 600; line-height: 1.35; letter-spacing: 0; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
.hpc-name a:hover { text-decoration: underline; text-underline-offset: 3px; }
.hpc-price { margin-top: 6px; display: flex; align-items: baseline; gap: 8px; font-size: 16px; font-weight: 700; }
.hpc-price s { font-size: 14px; font-weight: 500; color: var(--hm-muted); }
.hpc-dots { display: flex; gap: 6px; margin-top: 10px; }
.hpc-dots li { width: 14px; height: 14px; border-radius: 999px; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12); }
</style>
