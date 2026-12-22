<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-y-0 right-0 z-[55] w-full xl:w-[min(860px,56vw)] bg-[#E9ECEA] border-l border-admin-border shadow-2xl flex flex-col" role="complementary" aria-label="লাইভ প্রিভিউ">
      <header class="flex items-center gap-2 h-14 px-3 bg-white border-b border-admin-border shrink-0">
        <button type="button" class="adm-btn adm-btn-ghost px-2" title="প্রিভিউ বন্ধ করুন" @click="$emit('close')"><X :size="18" /></button>
        <div class="min-w-0 flex-1">
          <p class="text-[11px] text-admin-muted leading-none">লাইভ প্রিভিউ</p>
          <p class="text-[13.5px] font-semibold mt-1 truncate">{{ hasDraft ? 'অপ্রকাশিত ড্রাফটসহ' : 'সাইটে এখন যা আছে' }}</p>
        </div>
        <div class="flex items-center rounded-lg border border-admin-border p-0.5">
          <button v-for="d in DEVICES" :key="d.key" type="button" :class="['w-9 h-8 rounded-md flex items-center justify-center', device === d.key ? 'bg-admin-sidebar text-white' : 'text-admin-muted hover:text-admin-text']" :aria-pressed="device === d.key" :title="d.label" @click="device = d.key">
            <component :is="d.icon" :size="16" />
          </button>
        </div>
        <button type="button" class="adm-btn adm-btn-ghost px-2" title="আবার লোড করুন" @click="reload"><RefreshCw :size="16" /></button>
        <a v-if="src" :href="src" target="_blank" rel="noopener" class="adm-btn adm-btn-ghost px-2" title="নতুন ট্যাবে খুলুন"><ExternalLink :size="16" /></a>
      </header>
      <div class="flex-1 min-h-0 overflow-auto flex justify-center p-3">
        <div v-if="!src" class="self-center text-[13px] text-admin-muted">প্রিভিউ তৈরি হচ্ছে…</div>
        <iframe v-else :key="frameKey" :src="src" title="সাইটের প্রিভিউ" class="bg-white rounded-lg shadow-sm h-full border-0 transition-[width] duration-300" :style="{ width: device === 'mobile' ? '390px' : '100%', minHeight: '100%' }"></iframe>
      </div>
      <p class="px-3 py-2 text-[11.5px] text-admin-muted bg-white border-t border-admin-border">প্রিভিউ শুধু আপনি দেখছেন — সময়সূচি দেওয়া সেকশনও এখানে দেখা যায়। ক্রেতারা “প্রকাশ করুন” চাপার পরেই বদল দেখবে।</p>
    </div>
  </Teleport>
</template>

<script setup>
/** Real storefront in a frame, showing unpublished drafts via a short-lived preview token. */
import { ref, computed, watch } from 'vue';
import { X, Monitor, Smartphone, RefreshCw, ExternalLink } from 'lucide-vue-next';
import api from '../../../api';

const props = defineProps({
  open: { type: Boolean, default: false },
  path: { type: String, default: '/' },
  hasDraft: { type: Boolean, default: false },
});
defineEmits(['close']);

const DEVICES = [
  { key: 'desktop', label: 'কম্পিউটার', icon: Monitor },
  { key: 'mobile', label: 'মোবাইল', icon: Smartphone },
];
const device = ref('desktop');
const token = ref('');
const frameKey = ref(0);
const src = computed(() => (token.value ? `${props.path}${props.path.includes('?') ? '&' : '?'}preview=${token.value}` : ''));

const ensureToken = async () => {
  if (token.value) return;
  try {
    const res = await api.post('/admin/preview-token');
    token.value = res.data.token;
  } catch { /* stays on "preparing" */ }
};
const reload = () => { frameKey.value++; };

watch(() => props.open, (o) => { if (o) ensureToken(); }, { immediate: true });
watch(() => props.path, reload);

defineExpose({ reload });
</script>
