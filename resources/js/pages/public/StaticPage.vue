<template>
  <div v-if="page" class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
    <div class="border-b border-[#D8CCBC]/40 pb-6">
      <h1 class="font-serif text-3xl sm:text-4xl text-[#111111]">{{ page.title }}</h1>
    </div>

    <ContentBlocks :blocks="page.blocks || []" class="max-w-3xl" />
  </div>

  <div v-else-if="loading" class="py-24 text-center text-xs text-[#A89B8A]">
    পেজ লোড হচ্ছে...
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import ContentBlocks from '../../components/content/ContentBlocks.vue';

const route = useRoute();
const page = ref(null);
const loading = ref(true);

const loadPage = async () => {
  loading.value = true;
  try {
    const res = await api.get(`/public/pages/${route.params.slug}`);
    page.value = res.data.data;
  } catch (err) {
    console.error('Failed to load page', err);
  } finally {
    loading.value = false;
  }
};

watch(() => route.params.slug, () => loadPage());
onMounted(() => loadPage());
</script>
