<template>
  <div class="space-y-5">
    <PageHeader title="অডিট লগ" subtitle="কে কখন কী বদলেছে — লগইন, অর্ডারের অবস্থা, পণ্য, সেটিং। কোনো কিছু হঠাৎ বদলে গেলে এখানে খুঁজে দেখুন।" />

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <select v-model="action" class="adm-input lg:w-64" @change="load(1)">
          <option value="">সব কাজ</option>
          <option v-for="a in actions" :key="a" :value="a">{{ ACTION[a]?.label || a }}</option>
        </select>
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="নাম, বিবরণ বা IP…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 6" :key="n" class="h-12 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!logs.length" :icon="ScrollText" title="এই ফিল্টারে কিছু পাওয়া যায়নি" />

      <div v-else>
        <section v-for="group in grouped" :key="group.day">
          <p class="sticky top-16 z-10 bg-admin-bg/95 backdrop-blur px-4 py-1.5 text-[12px] font-semibold text-admin-muted border-y border-admin-border">{{ group.label }}</p>
          <ul class="divide-y divide-admin-border">
            <li v-for="l in group.items" :key="l.id" class="flex items-start gap-3 px-4 py-3">
              <span :class="['mt-0.5 w-8 h-8 rounded-lg flex items-center justify-center shrink-0', ACTION[l.action]?.tone || 'bg-slate-100 text-slate-600']">
                <component :is="ACTION[l.action]?.icon || Activity" :size="16" />
              </span>
              <div class="flex-1 min-w-0">
                <p class="text-[13px] text-admin-text">
                  <span class="font-semibold">{{ l.user?.name || 'সিস্টেম' }}</span>
                  <span class="text-admin-muted"> · {{ ACTION[l.action]?.label || l.action }}</span>
                </p>
                <p class="text-[12.5px] text-admin-muted truncate" :title="l.description">{{ l.description }}</p>
              </div>
              <div class="text-right text-[12px] text-admin-muted shrink-0">
                <p class="tabular-nums">{{ timeText(l.created_at) }}</p>
                <p :title="l.user_agent">{{ device(l.user_agent) }}<template v-if="l.ip_address"> · {{ l.ip_address }}</template></p>
              </div>
            </li>
          </ul>
        </section>
      </div>

      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Search, ScrollText, Activity, LogIn, ShoppingBag, Shirt, Image, Palette, LayoutTemplate, Settings, UserCog, Package, Trash2, Pencil, Plus, Upload } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();

const ACTION = {
  admin_login: { label: 'অ্যাডমিনে লগইন', icon: LogIn, tone: 'bg-sky-50 text-sky-700' },
  update_order_status: { label: 'অর্ডারের অবস্থা বদল', icon: ShoppingBag, tone: 'bg-emerald-50 text-emerald-700' },
  update_product: { label: 'পণ্য এডিট', icon: Shirt, tone: 'bg-emerald-50 text-emerald-700' },
  create_product: { label: 'নতুন পণ্য', icon: Shirt, tone: 'bg-emerald-50 text-emerald-700' },
  delete_product: { label: 'পণ্য মুছে ফেলা', icon: Trash2, tone: 'bg-rose-50 text-rose-700' },
  import_products: { label: 'পণ্য ইমপোর্ট', icon: Upload, tone: 'bg-emerald-50 text-emerald-700' },
  adjust_stock: { label: 'স্টক বদল', icon: Package, tone: 'bg-amber-50 text-amber-700' },
  upload_media: { label: 'ছবি আপলোড', icon: Image, tone: 'bg-violet-50 text-violet-700' },
  upload_media_bulk: { label: 'অনেক ছবি আপলোড', icon: Image, tone: 'bg-violet-50 text-violet-700' },
  delete_media: { label: 'ছবি মুছে ফেলা', icon: Trash2, tone: 'bg-rose-50 text-rose-700' },
  update_appearance: { label: 'সাইট কাস্টমাইজ', icon: Palette, tone: 'bg-violet-50 text-violet-700' },
  reset_appearance: { label: 'সাইট কাস্টমাইজ রিসেট', icon: Palette, tone: 'bg-rose-50 text-rose-700' },
  create_homepage_section: { label: 'হোমপেজে সেকশন যোগ', icon: LayoutTemplate, tone: 'bg-violet-50 text-violet-700' },
  update_homepage_section: { label: 'হোমপেজ সেকশন এডিট', icon: LayoutTemplate, tone: 'bg-violet-50 text-violet-700' },
  update_settings: { label: 'সেটিং বদল', icon: Settings, tone: 'bg-amber-50 text-amber-700' },
  create_user: { label: 'নতুন স্টাফ/ইউজার', icon: UserCog, tone: 'bg-sky-50 text-sky-700' },
  update_user: { label: 'স্টাফ/ইউজার এডিট', icon: UserCog, tone: 'bg-sky-50 text-sky-700' },
  create: { label: 'নতুন তৈরি', icon: Plus, tone: 'bg-emerald-50 text-emerald-700' },
  update: { label: 'এডিট', icon: Pencil, tone: 'bg-slate-100 text-slate-700' },
  delete: { label: 'মুছে ফেলা', icon: Trash2, tone: 'bg-rose-50 text-rose-700' },
};

const logs = ref([]);
const actions = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const search = ref('');
const action = ref('');

const dayKey = (d) => new Date(d).toDateString();
const grouped = computed(() => {
  const today = new Date().toDateString();
  const yesterday = new Date(Date.now() - 86400000).toDateString();
  const out = [];
  for (const l of logs.value) {
    const key = dayKey(l.created_at);
    let g = out.find((x) => x.day === key);
    if (!g) {
      const label = key === today ? 'আজ' : key === yesterday ? 'গতকাল' : new Date(l.created_at).toLocaleDateString('bn-BD', { weekday: 'long', day: 'numeric', month: 'long' });
      g = { day: key, label, items: [] };
      out.push(g);
    }
    g.items.push(l);
  }
  return out;
});
const timeText = (d) => new Date(d).toLocaleTimeString('bn-BD', { hour: 'numeric', minute: '2-digit' });
function device(ua = '') {
  if (!ua) return '';
  const browser = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : '';
  const os = /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iPhone' : /Windows/.test(ua) ? 'Windows' : /Mac OS/.test(ua) ? 'Mac' : /Linux/.test(ua) ? 'Linux' : '';
  return [browser, os].filter(Boolean).join(', ') || 'অন্য ডিভাইস';
}

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/audit-logs', { params: { page, action: action.value || undefined, search: search.value || undefined } });
    const p = res.data.data || {};
    logs.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    actions.value = res.data.actions || actions.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'লগ লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
