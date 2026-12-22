<template>
  <span :class="['inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold whitespace-nowrap', badgeClass]">
    <span :class="['w-1.5 h-1.5 rounded-full', dotClass]"></span>
    <span>{{ label || LABELS[(status || '').toLowerCase()] || status }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  status: { type: String, required: true },
  label: { type: String, default: null },
  variant: { type: String, default: null }, // 'success' | 'warning' | 'danger' | 'info' | 'neutral'
});

// Plain-language name for each status the API sends (the language switch turns these into English).
const LABELS = {
  active: 'সক্রিয়', inactive: 'বন্ধ', published: 'প্রকাশিত', draft: 'ড্রাফট', archived: 'আর্কাইভ', scheduled: 'নির্ধারিত সময়ে',
  pending: 'অপেক্ষমাণ', confirmed: 'কনফার্মড', processing: 'প্রস্তুত হচ্ছে', ready_to_ship: 'শিপিং রেডি', packed: 'প্যাক হয়েছে',
  shipped: 'শিপড', in_transit: 'পথে আছে', picked_up: 'কুরিয়ার নিয়েছে', delivered: 'ডেলিভারড', cancelled: 'বাতিল',
  refunded: 'ফেরত দেওয়া হয়েছে', returned: 'ফেরত এসেছে', failed: 'ব্যর্থ',
  paid: 'পরিশোধিত', unpaid: 'পরিশোধ হয়নি',
  approved: 'অনুমোদিত', rejected: 'প্রত্যাখ্যাত', completed: 'সম্পন্ন',
  new: 'নতুন', read: 'পড়া হয়েছে', resolved: 'সমাধান হয়েছে', in_progress: 'চলছে',
  in_stock: 'স্টকে আছে', low_stock: 'স্টক কম', out_of_stock: 'স্টক শেষ',
  consignment_created: 'বুক করা হয়েছে', expired: 'মেয়াদ শেষ',
};

const resolvedVariant = computed(() => {
  if (props.variant) return props.variant;
  const s = (props.status || '').toLowerCase();
  if (['paid', 'delivered', 'active', 'published', 'in_stock', 'completed', 'approved', 'resolved', 'success'].includes(s)) return 'success';
  if (['pending', 'processing', 'unpaid', 'in_progress', 'low_stock', 'warning', 'ready_to_ship', 'packed', 'new', 'draft', 'scheduled'].includes(s)) return 'warning';
  if (['cancelled', 'failed', 'refunded', 'rejected', 'out_of_stock', 'danger', 'inactive', 'expired', 'returned'].includes(s)) return 'danger';
  if (['shipped', 'picked_up', 'in_transit', 'info', 'confirmed', 'consignment_created'].includes(s)) return 'info';
  return 'neutral';
});

const STYLES = {
  success: ['bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-200/80', 'bg-emerald-500'],
  warning: ['bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200/80', 'bg-amber-500'],
  danger: ['bg-rose-50 text-rose-800 ring-1 ring-inset ring-rose-200/80', 'bg-rose-500'],
  info: ['bg-sky-50 text-sky-800 ring-1 ring-inset ring-sky-200/80', 'bg-sky-500'],
  neutral: ['bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200', 'bg-slate-400'],
};
const badgeClass = computed(() => STYLES[resolvedVariant.value][0]);
const dotClass = computed(() => STYLES[resolvedVariant.value][1]);
</script>
