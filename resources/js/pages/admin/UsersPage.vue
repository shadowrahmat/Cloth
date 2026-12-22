<template>
  <div class="space-y-5">
    <PageHeader title="স্টাফ ও অ্যাডমিন" subtitle="কে অ্যাডমিন প্যানেলে ঢুকতে পারবে, তার পাসওয়ার্ড আর অনুমতি এখান থেকে ঠিক করুন। গ্রাহকদের অ্যাকাউন্টও এখানে দেখা যায়।">
      <template #actions>
        <button type="button" class="adm-btn adm-btn-primary" @click="openCreate"><UserPlus :size="16" /> নতুন স্টাফ যোগ করুন</button>
      </template>
    </PageHeader>

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="t in TABS"
            :key="t.key"
            type="button"
            @click="setTab(t.key)"
            :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', tab === t.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']"
          >
            {{ t.label }}
          </button>
        </div>
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="নাম, ইমেইল বা ফোন দিয়ে খুঁজুন…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!users.length" :icon="Users" title="কাউকে পাওয়া যায়নি" text="খোঁজার শব্দ বদলে দেখুন, অথবা নতুন স্টাফ যোগ করুন।" />

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th class="py-3 px-4 font-semibold">নাম</th>
              <th class="py-3 px-4 font-semibold">ফোন</th>
              <th class="py-3 px-4 font-semibold">ভূমিকা</th>
              <th class="py-3 px-4 font-semibold">অবস্থা</th>
              <th class="py-3 px-4 font-semibold">যোগ হয়েছেন</th>
              <th class="py-3 px-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="u in users" :key="u.id" class="hover:bg-admin-bg/60">
              <td class="py-3 px-4">
                <div class="flex items-center gap-3">
                  <span :class="['w-9 h-9 rounded-full flex items-center justify-center text-[13px] font-bold shrink-0', ROLE[u.role]?.avatar || 'bg-slate-100 text-slate-600']">
                    {{ (u.name || '?').charAt(0).toUpperCase() }}
                  </span>
                  <div class="min-w-0">
                    <p class="font-semibold text-admin-text truncate">
                      {{ u.name }}
                      <span v-if="u.id === me?.id" class="adm-chip bg-admin-bg text-admin-muted ml-1">আপনি</span>
                    </p>
                    <p class="text-[12px] text-admin-muted truncate">{{ u.email }}</p>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4 text-admin-muted whitespace-nowrap">{{ u.phone || '—' }}</td>
              <td class="py-3 px-4"><span :class="['adm-chip', ROLE[u.role]?.chip || 'bg-slate-100 text-slate-700']">{{ ROLE[u.role]?.label || u.role }}</span></td>
              <td class="py-3 px-4"><StatusBadge :status="u.is_active ? 'active' : 'inactive'" /></td>
              <td class="py-3 px-4 text-admin-muted whitespace-nowrap">{{ dateText(u.created_at) }}</td>
              <td class="py-3 px-4">
                <div class="flex justify-end gap-1">
                  <button type="button" class="adm-btn adm-btn-ghost px-2" title="এডিট" @click="openEdit(u)"><Pencil :size="15" /></button>
                  <button v-if="u.id !== me?.id" type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click="remove(u)"><Trash2 :size="15" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-admin-border text-[12.5px] text-admin-muted">
        <span>মোট {{ meta.total }}টির মধ্যে {{ rangeFrom }}–{{ rangeTo }}</span>
        <div class="flex gap-1.5">
          <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
          <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
        </div>
      </div>
    </div>

    <!-- Create / edit -->
    <BaseModal :is-open="modalOpen" :title="editing ? 'অ্যাকাউন্ট এডিট' : 'নতুন স্টাফ যোগ করুন'" size="md" @close="modalOpen = false">
      <form id="user-form" class="space-y-4" @submit.prevent="save">
        <p v-if="errorMsg" class="rounded-lg bg-rose-50 px-3 py-2 text-[13px] text-rose-700">{{ errorMsg }}</p>

        <div class="grid sm:grid-cols-2 gap-3">
          <div class="sm:col-span-2">
            <label class="adm-label" for="u-name">পুরো নাম</label>
            <input id="u-name" v-model.trim="form.name" required maxlength="255" class="adm-input" />
          </div>
          <div>
            <label class="adm-label" for="u-email">ইমেইল (লগইনের জন্য)</label>
            <input id="u-email" v-model.trim="form.email" type="email" required class="adm-input" />
          </div>
          <div>
            <label class="adm-label" for="u-phone">ফোন</label>
            <input id="u-phone" v-model.trim="form.phone" maxlength="30" class="adm-input" placeholder="01XXXXXXXXX" />
          </div>
        </div>

        <div>
          <label class="adm-label" for="u-pass">{{ editing ? 'নতুন পাসওয়ার্ড' : 'পাসওয়ার্ড' }}</label>
          <div class="flex gap-2">
            <div class="relative flex-1">
              <input
                id="u-pass"
                v-model="form.password"
                :type="showPass ? 'text' : 'password'"
                :required="!editing"
                minlength="8"
                autocomplete="new-password"
                class="adm-input pr-10"
                :placeholder="editing ? 'বদলাতে না চাইলে খালি রাখুন' : 'কমপক্ষে ৮ অক্ষর'"
              />
              <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-admin-muted hover:text-admin-text" :title="showPass ? 'লুকান' : 'দেখান'" @click="showPass = !showPass">
                <EyeOff v-if="showPass" :size="16" /><Eye v-else :size="16" />
              </button>
            </div>
            <button type="button" class="adm-btn" @click="generatePassword"><KeyRound :size="15" /> বানিয়ে দিন</button>
          </div>
          <p class="adm-help">পাসওয়ার্ডটা কপি করে স্টাফকে দিন। পরে উনি নিজে বদলাতে পারবেন।</p>
        </div>

        <div>
          <span class="adm-label">ভূমিকা</span>
          <div class="grid gap-2">
            <button
              v-for="r in ROLE_OPTIONS"
              :key="r.value"
              type="button"
              @click="form.role = r.value"
              :class="['rounded-lg border px-3 py-2.5 text-left transition-colors', form.role === r.value ? 'border-admin-accent bg-emerald-50/60 ring-2 ring-admin-accent/20' : 'border-admin-border hover:border-admin-muted']"
            >
              <span class="block text-[13px] font-semibold text-admin-text">{{ r.label }}</span>
              <span class="block text-[12px] text-admin-muted">{{ r.hint }}</span>
            </button>
          </div>
        </div>

        <details v-if="roles.length && form.role !== 'customer'" class="rounded-lg border border-admin-border">
          <summary class="px-3 py-2 text-[12.5px] font-semibold text-admin-muted cursor-pointer select-none">অতিরিক্ত রোল (ঐচ্ছিক)</summary>
          <div class="px-3 pb-3 space-y-1.5">
            <label v-for="r in roles" :key="r.id" class="flex items-center gap-2 text-[13px] text-admin-text cursor-pointer">
              <input v-model="form.role_ids" type="checkbox" :value="r.id" class="w-4 h-4 accent-admin-sidebar" />
              {{ r.name }}
            </label>
          </div>
        </details>

        <label class="flex items-center gap-2 text-[13px] text-admin-text cursor-pointer select-none">
          <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-admin-sidebar" :disabled="editing?.id === me?.id" />
          অ্যাকাউন্ট চালু (লগইন করতে পারবে)
        </label>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="modalOpen = false">বাতিল</button>
        <button type="submit" form="user-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Search, UserPlus, Pencil, Trash2, Users, Eye, EyeOff, KeyRound } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAuthStore } from '../../stores/auth';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const me = computed(() => useAuthStore().adminUser);

const TABS = [
  { key: 'staff', label: 'স্টাফ (অ্যাডমিন ও ম্যানেজার)' },
  { key: 'customer', label: 'গ্রাহক' },
  { key: '', label: 'সব' },
];
const ROLE = {
  admin: { label: 'অ্যাডমিন', chip: 'bg-admin-sidebar text-white', avatar: 'bg-admin-sidebar text-white' },
  manager: { label: 'ম্যানেজার', chip: 'bg-amber-100 text-amber-800', avatar: 'bg-amber-100 text-amber-800' },
  customer: { label: 'গ্রাহক', chip: 'bg-slate-100 text-slate-700', avatar: 'bg-slate-100 text-slate-600' },
};
const ROLE_OPTIONS = [
  { value: 'manager', label: 'ম্যানেজার', hint: 'পণ্য, অর্ডার, স্টক, কুপন আর ওয়েবসাইটের লেখা সামলাবে। স্টাফ, পাসওয়ার্ড বা ইমেইল সেটিং বদলাতে পারবে না।' },
  { value: 'admin', label: 'অ্যাডমিন', hint: 'সব কিছু করতে পারবে — স্টাফ যোগ, রোল আর সব সেটিং সহ। শুধু বিশ্বস্ত মানুষকে দিন।' },
  { value: 'customer', label: 'গ্রাহক', hint: 'শুধু ওয়েবসাইটে কেনাকাটা করতে পারবে, অ্যাডমিনে ঢুকতে পারবে না।' },
];

const users = ref([]);
const roles = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 15 });
const loading = ref(true);
const search = ref('');
const tab = ref('staff');

const modalOpen = ref(false);
const editing = ref(null);
const saving = ref(false);
const errorMsg = ref('');
const showPass = ref(false);
const blank = () => ({ name: '', email: '', password: '', phone: '', role: 'manager', is_active: true, role_ids: [] });
const form = ref(blank());

const rangeFrom = computed(() => (meta.value.current_page - 1) * meta.value.per_page + 1);
const rangeTo = computed(() => Math.min(meta.value.current_page * meta.value.per_page, meta.value.total));
const dateText = (d) => (d ? new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/users', { params: { page, search: search.value || undefined, role: tab.value || undefined, per_page: 15 } });
    users.value = res.data.data || [];
    meta.value = res.data.meta || meta.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'ইউজার লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

async function loadRoles() {
  try {
    roles.value = (await api.get('/admin/roles')).data.data || [];
  } catch {
    roles.value = [];
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setTab = (key) => { tab.value = key; load(1); };

function openCreate() {
  editing.value = null;
  errorMsg.value = '';
  showPass.value = false;
  form.value = blank();
  modalOpen.value = true;
}

function openEdit(u) {
  editing.value = u;
  errorMsg.value = '';
  showPass.value = false;
  form.value = { name: u.name, email: u.email, password: '', phone: u.phone || '', role: u.role || 'customer', is_active: !!u.is_active, role_ids: (u.roles || []).map((r) => r.id) };
  modalOpen.value = true;
}

function generatePassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
  const bytes = crypto.getRandomValues(new Uint32Array(12));
  form.value.password = Array.from(bytes, (b) => chars[b % chars.length]).join('');
  showPass.value = true;
}

async function save() {
  saving.value = true;
  errorMsg.value = '';
  const payload = { ...form.value };
  if (editing.value && !payload.password) delete payload.password;
  try {
    if (editing.value) await api.put(`/admin/users/${editing.value.id}`, payload);
    else await api.post('/admin/users', payload);
    toast.success(editing.value ? 'অ্যাকাউন্ট আপডেট হয়েছে' : 'নতুন অ্যাকাউন্ট তৈরি হয়েছে');
    modalOpen.value = false;
    load(meta.value.current_page);
  } catch (err) {
    const e = err.response?.data?.errors;
    if (e?.email) errorMsg.value = 'এই ইমেইল দিয়ে আগে থেকেই একটা অ্যাকাউন্ট আছে।';
    else if (e?.password) errorMsg.value = 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।';
    else errorMsg.value = e ? Object.values(e).flat()[0] : (err.response?.data?.message || 'সেভ করা যায়নি');
  } finally {
    saving.value = false;
  }
}

async function remove(u) {
  if (!confirm(`“${u.name}”-এর অ্যাকাউন্ট মুছে ফেলবেন? উনি আর লগইন করতে পারবেন না।`)) return;
  try {
    await api.delete(`/admin/users/${u.id}`);
    toast.success('অ্যাকাউন্ট মুছে ফেলা হয়েছে');
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(() => { load(); loadRoles(); });
useAdminDeepLink({ search, onNew: openCreate, reload: () => load(1) });
</script>
