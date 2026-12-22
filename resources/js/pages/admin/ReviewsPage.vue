<template>
  <div class="space-y-5">
    <PageHeader title="রিভিউ" subtitle="গ্রাহকের রিভিউ অনুমোদন দিলেই পণ্যের পেজে দেখায়। বাজে ভাষা বা স্প্যাম থাকলে লুকিয়ে রাখুন বা মুছে দিন।" />

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-1.5">
          <button
            v-for="t in TABS"
            :key="t.key"
            type="button"
            @click="setStatus(t.key)"
            :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', status === t.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']"
          >
            {{ t.label }}<span v-if="t.key && counts[t.key]" class="ml-1 tabular-nums opacity-80">{{ counts[t.key] }}</span>
          </button>
          <select v-model="rating" class="adm-input w-auto py-1.5 text-[12.5px]" @change="load(1)">
            <option value="">সব রেটিং</option>
            <option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ n }} তারা</option>
          </select>
        </div>
        <label class="relative w-full lg:w-72">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="পণ্য, নাম বা লেখা…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 3" :key="n" class="h-24 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!reviews.length" :icon="Star" :title="status === 'pending' ? 'অনুমোদনের অপেক্ষায় কোনো রিভিউ নেই' : 'কোনো রিভিউ পাওয়া যায়নি'" text="গ্রাহক পণ্যের পেজ থেকে রিভিউ লিখলে এখানে আসে।" />

      <ul v-else class="divide-y divide-admin-border">
        <li v-for="r in reviews" :key="r.id" class="px-4 py-4 flex flex-col gap-3 sm:flex-row">
          <img v-if="r.product?.featured_image" :src="r.product.featured_image" alt="" class="w-14 h-14 rounded-lg object-cover bg-admin-bg shrink-0" />
          <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="flex text-amber-500" :aria-label="`${r.rating} তারা`">
                <StarIcon v-for="n in 5" :key="n" :size="14" :fill="n <= r.rating ? 'currentColor' : 'none'" :class="n <= r.rating ? '' : 'text-slate-300'" />
              </span>
              <StatusBadge :status="r.is_approved ? 'published' : 'pending'" :label="r.is_approved ? 'সাইটে দেখাচ্ছে' : 'অনুমোদনের অপেক্ষায়'" />
            </div>
            <p v-if="r.title" class="mt-1 font-semibold text-admin-text">{{ r.title }}</p>
            <p class="mt-0.5 text-[13.5px] text-admin-text leading-relaxed whitespace-pre-line">{{ r.review }}</p>
            <p class="mt-1.5 text-[12px] text-admin-muted">
              {{ r.author_name || r.user?.name || 'নাম নেই' }}<template v-if="r.author_email"> · {{ r.author_email }}</template> · {{ dateText(r.created_at) }}
              <template v-if="r.product"> · <a :href="`/product/${r.product.slug}`" target="_blank" rel="noopener" class="hover:underline">{{ r.product.name }} ↗</a></template>
            </p>
          </div>
          <div class="flex sm:flex-col gap-1.5 shrink-0">
            <button type="button" :class="['adm-btn', r.is_approved ? '' : 'adm-btn-primary']" :disabled="busy[r.id]" @click="toggle(r)">
              <EyeOff v-if="r.is_approved" :size="15" /><Check v-else :size="15" />
              {{ r.is_approved ? 'লুকান' : 'অনুমোদন দিন' }}
            </button>
            <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger" @click="remove(r)"><Trash2 :size="15" /> মুছুন</button>
          </div>
        </li>
      </ul>

      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { Search, Star, Star as StarIcon, Check, EyeOff, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminUiStore } from '../../stores/adminUi';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const ui = useAdminUiStore();

const TABS = [{ key: 'pending', label: 'নতুন (অনুমোদন বাকি)' }, { key: 'approved', label: 'সাইটে দেখাচ্ছে' }, { key: '', label: 'সব' }];

const reviews = ref([]);
const counts = ref({});
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const search = ref('');
const status = ref('pending');
const rating = ref('');
const busy = reactive({});

const dateText = (d) => new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' });

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/reviews', { params: { page, status: status.value || undefined, rating: rating.value || undefined, search: search.value || undefined } });
    const p = res.data.data || {};
    reviews.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    counts.value = res.data.counts || {};
  } catch (err) {
    toast.error(err.response?.data?.message || 'রিভিউ লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

async function toggle(r) {
  busy[r.id] = true;
  try {
    await api.put(`/admin/reviews/${r.id}/toggle-approval`);
    toast.success(r.is_approved ? 'রিভিউ লুকানো হয়েছে' : 'রিভিউ এখন পণ্যের পেজে দেখাচ্ছে');
    await load(meta.value.current_page);
    ui.fetchBadges({ force: true });
  } catch (err) {
    toast.error(err.response?.data?.message || 'বদলানো যায়নি');
  } finally {
    delete busy[r.id];
  }
}

async function remove(r) {
  if (!confirm('রিভিউটি মুছে ফেলবেন? এটা ফেরানো যাবে না।')) return;
  try {
    await api.delete(`/admin/reviews/${r.id}`);
    toast.success('রিভিউ মুছে ফেলা হয়েছে');
    load(meta.value.current_page);
    ui.fetchBadges({ force: true });
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
