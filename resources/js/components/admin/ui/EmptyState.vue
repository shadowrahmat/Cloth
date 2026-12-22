<template>
  <div class="flex flex-col items-center justify-center text-center px-6 py-14">
    <span class="w-12 h-12 rounded-full bg-admin-bg text-admin-muted flex items-center justify-center mb-3">
      <component :is="icon" :size="22" :stroke-width="1.75" />
    </span>
    <p class="text-sm font-semibold text-admin-text">{{ title }}</p>
    <p v-if="text" class="mt-1 text-[13px] text-admin-muted max-w-sm leading-relaxed">{{ text }}</p>
    <div v-if="$slots.default" class="mt-4"><slot /></div>
  </div>
</template>

<script setup>
/** Friendly "nothing here yet" block with an optional next step. */
import { Inbox } from 'lucide-vue-next';

defineProps({
  title: { type: String, required: true },
  text: { type: String, default: '' },
  icon: { type: [Object, Function], default: () => Inbox },
});
</script>
