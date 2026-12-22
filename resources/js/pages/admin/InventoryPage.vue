<template>
  <div class="space-y-5">
    <PageHeader title="স্টক ও ইনভেন্টরি" subtitle="কোন পণ্যের কোন সাইজ কয়টা আছে, আর কবে কেন স্টক বদলেছে। নতুন মাল এলে বা গুনে মেলাতে “স্টক বদলান” চাপুন।">
      <template #actions>
        <router-link to="/admin/products" class="adm-btn"><Shirt :size="16" /> পণ্যের তালিকা</router-link>
      </template>
    </PageHeader>

    <div class="flex gap-1 border-b border-admin-border">
      <button
        v-for="t in TABS"
        :key="t.key"
        type="button"
        @click="switchTab(t.key)"
        :class="['px-4 py-2.5 text-[13px] font-semibold border-b-2 -mb-px transition-colors', tab === t.key ? 'border-admin-sidebar text-admin-text' : 'border-transparent text-admin-muted hover:text-admin-text']"
      >
        {{ t.label }}
      </button>
    </div>

    <!-- Stock -->
    <div v-if="tab === 'stock'" class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="f in FILTERS"
            :key="f.key"
            type="button"
            @click="setFilter(f.key)"
            :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', filter === f.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']"
          >
            {{ f.label }}
          </button>
        </div>
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="পণ্যের নাম বা SKU…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 5" :key="n" class="h-16 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!products.length" :icon="Package" :title="filter ? 'এই ফিল্টারে কোনো পণ্য নেই' : 'কোনো পণ্য পাওয়া যায়নি'" :text="filter === 'out_of_stock' ? 'দারুণ — কোনো পণ্যের স্টক শেষ হয়নি।' : ''" />

      <ul v-else class="divide-y divide-admin-border">
        <li v-for="p in products" :key="p.id" class="px-4 py-3">
          <div class="flex items-center gap-3">
            <img v-if="p.featured_image" :src="p.featured_image" alt="" class="w-11 h-11 rounded-lg object-cover bg-admin-bg shrink-0" />
            <span v-else class="w-11 h-11 rounded-lg bg-admin-bg flex items-center justify-center shrink-0 text-admin-muted"><Package :size="18" /></span>
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-admin-text truncate">{{ p.name }}</p>
              <p class="text-[12px] text-admin-muted truncate">{{ p.sku }}<template v-if="p.category"> · {{ p.category.name }}</template></p>
            </div>
            <span :class="['adm-chip text-[12px]', stockTone(p.stock)]">{{ p.stock > 0 ? `${p.stock}টি আছে` : 'স্টক শেষ' }}</span>
            <button type="button" class="adm-btn" @click="openAdjust(p)"><ArrowUpDown :size="15" /> স্টক বদলান</button>
          </div>
          <div v-if="p.variants?.length" class="mt-2.5 ml-14 flex flex-wrap gap-1.5">
            <button
              v-for="v in p.variants"
              :key="v.id"
              type="button"
              :title="'এই সাইজের স্টক বদলান'"
              @click="openAdjust(p, v)"
              :class="['inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[12px] transition-colors hover:border-admin-muted', v.stock <= 0 ? 'border-rose-200 bg-rose-50 text-rose-700' : v.stock <= LOW ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-admin-border bg-white text-admin-text']"
            >
              <span class="font-medium">{{ variantName(v) }}</span>
              <span class="tabular-nums font-semibold">{{ v.stock }}</span>
            </button>
            <span v-if="variantSum(p) !== p.stock" class="inline-flex items-center gap-1 text-[12px] text-amber-700" :title="'যেকোনো সাইজের স্টক বদলালে মোট নিজে থেকে ঠিক হয়ে যাবে'">
              <AlertTriangle :size="13" /> সাইজগুলোর মোট {{ variantSum(p) }}, পণ্যে লেখা {{ p.stock }}
            </span>
          </div>
        </li>
      </ul>

      <div v-if="meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-admin-border text-[12.5px] text-admin-muted">
        <span>মোট {{ meta.total }}টির মধ্যে {{ rangeFrom }}–{{ rangeTo }}</span>
        <div class="flex gap-1.5">
          <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
          <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
        </div>
      </div>
    </div>

    <!-- History -->
    <div v-else class="adm-card">
      <div v-if="historyLoading" class="p-4 space-y-3">
        <div v-for="n in 6" :key="n" class="h-12 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>
      <EmptyState v-else-if="!movements.length" :icon="History" title="এখনো কোনো স্টক বদল হয়নি" text="অর্ডার, বাতিল বা হাতে স্টক বদলালে এখানে তারিখসহ লেখা থাকবে।" />
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th class="py-3 px-4 font-semibold">সময়</th>
              <th class="py-3 px-4 font-semibold">পণ্য</th>
              <th class="py-3 px-4 font-semibold">কারণ</th>
              <th class="py-3 px-4 font-semibold text-right">বদল</th>
              <th class="py-3 px-4 font-semibold">আগে → পরে</th>
              <th class="py-3 px-4 font-semibold">কে / নোট</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="m in movements" :key="m.id">
              <td class="py-3 px-4 text-admin-muted whitespace-nowrap">{{ dateTimeText(m.created_at) }}</td>
              <td class="py-3 px-4">
                <p class="font-medium text-admin-text">{{ m.product?.name || 'মুছে ফেলা পণ্য' }}</p>
                <p v-if="m.variant" class="text-[12px] text-admin-muted">{{ variantName(m.variant) }}</p>
              </td>
              <td class="py-3 px-4"><span :class="['adm-chip', MOVE[m.type]?.tone || 'bg-slate-100 text-slate-700']">{{ MOVE[m.type]?.label || m.type }}</span></td>
              <td :class="['py-3 px-4 text-right font-bold tabular-nums', m.quantity > 0 ? 'text-emerald-700' : 'text-rose-700']">{{ m.quantity > 0 ? '+' : '' }}{{ m.quantity }}</td>
              <td class="py-3 px-4 text-admin-muted tabular-nums whitespace-nowrap">{{ m.previous_stock }} → <span class="font-semibold text-admin-text">{{ m.current_stock }}</span></td>
              <td class="py-3 px-4 text-[12.5px]">
                <p class="text-admin-text">{{ m.creator?.name || (m.reference_type === 'Order' ? 'ওয়েবসাইট' : '—') }}</p>
                <p v-if="m.notes" class="text-admin-muted truncate max-w-[260px]">{{ m.notes }}</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="historyMeta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="historyMeta.current_page <= 1" @click="loadHistory(historyMeta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="historyMeta.current_page >= historyMeta.last_page" @click="loadHistory(historyMeta.current_page + 1)">পরের</button>
      </div>
    </div>

    <!-- Adjust stock -->
    <BaseModal :is-open="!!adjusting" title="স্টক বদলান" size="md" @close="adjusting = null">
      <form v-if="adjusting" id="adjust-form" class="space-y-4" @submit.prevent="submitAdjust">
        <div class="flex items-center gap-3 rounded-xl bg-admin-bg px-3 py-2.5">
          <img v-if="adjusting.product.featured_image" :src="adjusting.product.featured_image" alt="" class="w-10 h-10 rounded-lg object-cover" />
          <p class="font-semibold text-admin-text">{{ adjusting.product.name }}</p>
        </div>

        <div v-if="adjusting.product.variants?.length">
          <label class="adm-label" for="adj-variant">কোন সাইজ / রং</label>
          <select id="adj-variant" v-model="adjusting.variantId" required class="adm-input">
            <option :value="null" disabled>— বাছাই করুন —</option>
            <option v-for="v in adjusting.product.variants" :key="v.id" :value="v.id">{{ variantName(v) }} — এখন {{ v.stock }}টি</option>
          </select>
        </div>

        <div>
          <span class="adm-label">কী করবেন</span>
          <div class="grid grid-cols-3 gap-2">
            <button
              v-for="m in MODES"
              :key="m.key"
              type="button"
              @click="adjusting.mode = m.key"
              :class="['rounded-lg border px-2 py-2 text-[12.5px] font-semibold transition-colors', adjusting.mode === m.key ? 'border-admin-accent bg-emerald-50/60 text-admin-sidebar ring-2 ring-admin-accent/20' : 'border-admin-border text-admin-text hover:border-admin-muted']"
            >
              {{ m.label }}
            </button>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="adm-label" for="adj-qty">{{ adjusting.mode === 'set' ? 'গুনে কয়টা পেলেন' : 'কয়টা' }}</label>
            <input id="adj-qty" v-model.number="adjusting.qty" type="number" min="0" step="1" required class="adm-input text-lg font-semibold" />
          </div>
          <div>
            <label class="adm-label" for="adj-type">কারণ</label>
            <select id="adj-type" v-model="adjusting.type" class="adm-input">
              <option value="purchase">নতুন মাল এসেছে</option>
              <option value="return">গ্রাহক ফেরত দিয়েছে</option>
              <option value="manual_adjustment">গুনে মেলানো / ভুল ঠিক</option>
            </select>
          </div>
        </div>

        <div>
          <label class="adm-label" for="adj-note">নোট (ঐচ্ছিক)</label>
          <input id="adj-note" v-model.trim="adjusting.notes" maxlength="255" class="adm-input" placeholder="যেমন: সাপ্লায়ারের চালান #১২" />
        </div>

        <div class="rounded-lg bg-admin-bg px-4 py-3 text-[13px] flex items-center justify-between">
          <span class="text-admin-muted">স্টক হবে</span>
          <span class="font-bold tabular-nums text-admin-text">{{ currentStock }} → <span :class="delta < 0 ? 'text-rose-700' : 'text-emerald-700'">{{ currentStock + delta }}</span></span>
        </div>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="adjusting = null">বাতিল</button>
        <button type="submit" form="adjust-form" class="adm-btn adm-btn-primary" :disabled="saving || !delta || (adjusting?.product.variants?.length && !adjusting?.variantId)">
          {{ saving ? 'সেভ হচ্ছে…' : 'স্টক আপডেট করুন' }}
        </button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Search, Package, Shirt, ArrowUpDown, History, AlertTriangle } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const LOW = 5;

const TABS = [{ key: 'stock', label: 'স্টক' }, { key: 'history', label: 'স্টক বদলের খাতা' }];
const FILTERS = [{ key: '', label: 'সব' }, { key: 'low_stock', label: 'স্টক কম (৫ বা কম)' }, { key: 'out_of_stock', label: 'স্টক শেষ' }];
const MODES = [{ key: 'add', label: '+ যোগ করুন' }, { key: 'remove', label: '− কমান' }, { key: 'set', label: 'গুনে বসান' }];
const MOVE = {
  order_sale: { label: 'অর্ডারে বিক্রি', tone: 'bg-sky-50 text-sky-800' },
  order_cancel: { label: 'অর্ডার বাতিলে ফেরত', tone: 'bg-amber-50 text-amber-800' },
  purchase: { label: 'নতুন মাল এসেছে', tone: 'bg-emerald-50 text-emerald-800' },
  return: { label: 'গ্রাহক ফেরত দিয়েছে', tone: 'bg-amber-50 text-amber-800' },
  manual_adjustment: { label: 'হাতে ঠিক করা', tone: 'bg-slate-100 text-slate-700' },
};

const tab = ref('stock');
const products = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 15 });
const loading = ref(true);
const search = ref('');
const filter = ref('');

const movements = ref([]);
const historyMeta = ref({ current_page: 1, last_page: 1 });
const historyLoading = ref(false);

const adjusting = ref(null);
const saving = ref(false);

const rangeFrom = computed(() => (meta.value.current_page - 1) * meta.value.per_page + 1);
const rangeTo = computed(() => Math.min(meta.value.current_page * meta.value.per_page, meta.value.total));
const stockTone = (n) => (n <= 0 ? 'bg-rose-50 text-rose-700' : n <= LOW ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800');
const variantSum = (p) => (p.variants || []).reduce((s, v) => s + Number(v.stock || 0), 0);
const variantName = (v) => [v.size, v.color].filter(Boolean).join(' / ') || v.sku || 'ভ্যারিয়েন্ট';
const dateTimeText = (d) => new Date(d).toLocaleString('bn-BD', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });

const currentStock = computed(() => {
  const a = adjusting.value;
  if (!a) return 0;
  if (a.product.variants?.length) return a.product.variants.find((v) => v.id === a.variantId)?.stock ?? 0;
  return a.product.stock;
});
const delta = computed(() => {
  const a = adjusting.value;
  if (!a) return 0;
  const q = Math.max(0, Math.floor(Number(a.qty) || 0));
  if (a.mode === 'add') return q;
  if (a.mode === 'remove') return -Math.min(q, currentStock.value);
  return q - currentStock.value;
});

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/inventory', { params: { page, search: search.value || undefined, filter: filter.value || undefined, per_page: 15 } });
    products.value = res.data.data || [];
    meta.value = res.data.meta || meta.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'স্টক লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

async function loadHistory(page = 1) {
  historyLoading.value = true;
  try {
    const res = await api.get('/admin/inventory/movements', { params: { page, per_page: 25 } });
    movements.value = res.data.data || [];
    historyMeta.value = res.data.meta || historyMeta.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'স্টকের খাতা লোড হয়নি');
  } finally {
    historyLoading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setFilter = (key) => { filter.value = key; load(1); };
function switchTab(key) {
  tab.value = key;
  if (key === 'history' && !movements.value.length) loadHistory();
}

function openAdjust(product, variant = null) {
  adjusting.value = { product, variantId: variant?.id ?? (product.variants?.length === 1 ? product.variants[0].id : null), mode: 'add', qty: null, type: 'purchase', notes: '' };
}

async function submitAdjust() {
  const a = adjusting.value;
  saving.value = true;
  try {
    await api.post('/admin/inventory/adjust', { product_id: a.product.id, variant_id: a.variantId, quantity: delta.value, type: a.type, notes: a.notes || null });
    toast.success(`${a.product.name}: স্টক এখন ${currentStock.value + delta.value}টি`);
    adjusting.value = null;
    await load(meta.value.current_page);
    movements.value = [];
  } catch (err) {
    toast.error(err.response?.data?.message || 'স্টক বদলানো যায়নি');
  } finally {
    saving.value = false;
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
