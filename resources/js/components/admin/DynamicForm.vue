<template>
  <form :id="formId" class="grid grid-cols-12 gap-x-4 gap-y-4" @submit.prevent="submit">
    <div v-for="field in fields" :key="field.name" :class="['col-span-12', SPAN[field.colSpan] || '']">
      <!-- On/off switch -->
      <label v-if="field.type === 'boolean'" class="flex items-start justify-between gap-3 rounded-lg border border-admin-border px-3 py-2.5 cursor-pointer select-none h-full">
        <span>
          <span class="block text-[13px] font-medium text-admin-text">{{ field.label }}</span>
          <span v-if="field.help" class="block text-[11.5px] text-admin-muted">{{ field.help }}</span>
        </span>
        <input v-model="formData[field.name]" type="checkbox" class="mt-0.5 w-4 h-4 accent-admin-sidebar shrink-0" />
      </label>

      <template v-else>
        <label class="adm-label" :for="`df-${field.name}`">
          {{ field.label }} <span v-if="field.required" class="text-rose-600">*</span>
        </label>

        <input
          v-if="['text', 'email', 'url', 'slug'].includes(field.type)"
          :id="`df-${field.name}`"
          v-model.trim="formData[field.name]"
          :type="field.type === 'email' ? 'email' : field.type === 'url' ? 'url' : 'text'"
          :required="field.required"
          :placeholder="field.placeholder || ''"
          :class="['adm-input', field.type === 'slug' || field.type === 'url' ? 'font-mono text-[12.5px]' : '', errors[field.name] ? 'is-invalid' : '']"
          @input="field.type === 'slug' && (slugTouched[field.name] = true)"
        />

        <input
          v-else-if="field.type === 'number'"
          :id="`df-${field.name}`"
          v-model.number="formData[field.name]"
          type="number"
          step="any"
          :min="field.min"
          :required="field.required"
          :placeholder="field.placeholder || ''"
          :class="['adm-input', errors[field.name] ? 'is-invalid' : '']"
        />

        <input
          v-else-if="['date', 'datetime'].includes(field.type)"
          :id="`df-${field.name}`"
          v-model="formData[field.name]"
          :type="field.type === 'datetime' ? 'datetime-local' : 'date'"
          :required="field.required"
          class="adm-input"
        />

        <textarea
          v-else-if="['textarea', 'longtext'].includes(field.type)"
          :id="`df-${field.name}`"
          v-model="formData[field.name]"
          :rows="field.type === 'longtext' ? 8 : 3"
          :required="field.required"
          :placeholder="field.placeholder || ''"
          :class="['adm-input', errors[field.name] ? 'is-invalid' : '']"
        />

        <!-- Star rating -->
        <div v-else-if="field.type === 'rating'" class="flex items-center gap-1" role="radiogroup" :aria-label="field.label">
          <button v-for="n in 5" :key="n" type="button" role="radio" :aria-checked="formData[field.name] === n" :title="`${n} তারা`" class="p-0.5 text-amber-500" @click="formData[field.name] = n">
            <Star :size="24" :fill="n <= (formData[field.name] || 0) ? 'currentColor' : 'none'" :class="n <= (formData[field.name] || 0) ? '' : 'text-slate-300'" />
          </button>
        </div>

        <select v-else-if="field.type === 'select'" :id="`df-${field.name}`" v-model="formData[field.name]" :required="field.required" class="adm-input">
          <option :value="null">— বাছাই করুন —</option>
          <option v-for="opt in field.options" :key="opt.value ?? opt" :value="opt.value ?? opt">{{ opt.label ?? opt }}</option>
        </select>

        <select v-else-if="field.type === 'relation'" :id="`df-${field.name}`" v-model="formData[field.name]" class="adm-input">
          <option :value="null">— নেই —</option>
          <option v-for="opt in relationOptions[field.name] || []" :key="opt[field.valueKey || 'id']" :value="opt[field.valueKey || 'id']">{{ opt[field.labelKey || 'name'] }}</option>
        </select>

        <MediaPicker v-else-if="field.type === 'media'" v-model="formData[field.name]" />

        <p v-if="errors[field.name]" class="adm-error">{{ errors[field.name] }}</p>
        <p v-else-if="field.help" class="adm-help">{{ field.help }}</p>
      </template>
    </div>
  </form>
</template>

<script setup>
/**
 * Form built from a field list (admin-resources.js). Used inside the side
 * panel of the generic list pages; the panel's footer submits it via `formId`.
 */
import { reactive, watch, onMounted } from 'vue';
import { Star } from 'lucide-vue-next';
import api from '../../api';
import MediaPicker from './MediaPicker.vue';

const props = defineProps({
  fields: { type: Array, required: true },
  initialData: { type: Object, default: () => ({}) },
  errors: { type: Object, default: () => ({}) },
  formId: { type: String, default: 'dynamic-form' },
});
const emit = defineEmits(['submit']);

// Tailwind needs literal class names
const SPAN = { 3: 'sm:col-span-3', 4: 'sm:col-span-4', 6: 'sm:col-span-6', 8: 'sm:col-span-8', 12: '' };

const formData = reactive({});
const relationOptions = reactive({});
const slugTouched = reactive({});

const slugify = (s = '') => String(s).toLowerCase().normalize('NFKD').replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-|-$/g, '');

function initForm() {
  for (const f of props.fields) {
    const v = props.initialData?.[f.name];
    if (v !== undefined && v !== null) formData[f.name] = f.type === 'boolean' ? !!v : f.type === 'datetime' && v ? String(v).slice(0, 16) : f.type === 'date' && v ? String(v).slice(0, 10) : v;
    else formData[f.name] = f.defaultValue !== undefined ? f.defaultValue : f.type === 'boolean' ? false : null;
    if (f.type === 'slug') slugTouched[f.name] = !!props.initialData?.[f.name];
  }
}
watch(() => props.initialData, initForm, { deep: true });

// New records: fill the link from the name until the admin types one.
watch(formData, () => {
  for (const f of props.fields) {
    if (f.type === 'slug' && f.source && !slugTouched[f.name]) formData[f.name] = slugify(formData[f.source]);
  }
}, { deep: true });

function submit() {
  const data = { ...formData };
  for (const f of props.fields) {
    // Bangla names give an empty link — let the server reject or the admin fill it
    if (f.type === 'slug' && !data[f.name]) data[f.name] = f.source && data[f.source] ? slugify(data[f.source]) || `item-${Date.now().toString(36)}` : null;
    if (f.type === 'number' && data[f.name] === '') data[f.name] = null;
  }
  emit('submit', data);
}

onMounted(async () => {
  initForm();
  for (const f of props.fields) {
    if (f.type === 'relation' && f.endpoint) {
      try {
        relationOptions[f.name] = (await api.get(f.endpoint)).data.data || [];
      } catch {
        relationOptions[f.name] = [];
      }
    }
  }
});
</script>
