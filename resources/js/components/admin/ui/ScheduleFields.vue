<template>
  <div class="rounded-xl border border-admin-border p-3 space-y-2">
    <div class="flex items-center justify-between gap-2">
      <p class="text-[13px] font-semibold flex items-center gap-1.5"><CalendarClock :size="15" /> {{ label }}</p>
      <span :class="['adm-chip', status.chip]">{{ status.text }}</span>
    </div>
    <div class="grid sm:grid-cols-2 gap-2">
      <label class="block">
        <span class="adm-label">শুরুর সময় <span class="font-normal text-admin-muted">(খালি = এখনই)</span></span>
        <input type="datetime-local" class="adm-input" :value="toLocal(start)" @input="emit('update:start', toIso($event.target.value))" />
      </label>
      <label class="block">
        <span class="adm-label">শেষের সময় <span class="font-normal text-admin-muted">(খালি = চলতেই থাকবে)</span></span>
        <input type="datetime-local" class="adm-input" :value="toLocal(end)" @input="emit('update:end', toIso($event.target.value))" />
      </label>
    </div>
    <p v-if="badRange" class="adm-error">শেষের সময় শুরুর সময়ের পরে হতে হবে।</p>
  </div>
</template>

<script setup>
/**
 * Start/end date-time pair. Values are UTC ISO strings (or null); the inputs
 * show the admin's local time.
 */
import { computed } from 'vue';
import { CalendarClock } from 'lucide-vue-next';
import { scheduleStatus, toIso, toLocal } from '../../../utils/schedule';

const props = defineProps({
  start: { type: String, default: null },
  end: { type: String, default: null },
  label: { type: String, default: 'সময়সূচি' },
});
const emit = defineEmits(['update:start', 'update:end']);

const status = computed(() => scheduleStatus(props.start, props.end));
const badRange = computed(() => props.start && props.end && new Date(props.end) <= new Date(props.start));
</script>
