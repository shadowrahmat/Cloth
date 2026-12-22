<template>
  <div class="hm">
    <!-- Sections follow the order and on/off switches in Admin → হোমপেজ বিল্ডার.
         Older section types (3D favourites, runway, category showcase, brand story,
         testimonials, Instagram grid) are no longer rendered here; their components stay in the codebase. -->
    <template v-for="s in sections" :key="s.id">
      <HomeHero v-if="s.type === 'hero'" :content="s.content || {}" :products="home.hero || []" />
      <HomeMarquee v-else-if="s.type === 'marquee'" :content="s.content || {}" />
      <HomeCategories v-else-if="s.type === 'category_grid'" :content="s.content || {}" :categories="home.categories || []" />
      <HomeNewArrivals v-else-if="s.type === 'new_arrivals'" :content="s.content || {}" :products="home.new_arrivals || []" />
      <HomeSpotlight v-else-if="s.type === 'spotlight'" :content="s.content || {}" :product="home.spotlight" />
      <HomeStatement v-else-if="s.type === 'brand_statement'" :content="s.content || {}" />
      <ShopTheLookSection
        v-else-if="s.type === 'shop_the_look'"
        :content="s.content || {}"
        :looks-data="home.lookbook_looks || []"
        :products="home.lookbook_products || []"
      />
      <HomeBestSellers v-else-if="s.type === 'best_sellers'" :content="s.content || {}" :products="home.best_sellers || []" />
      <HomePromise v-else-if="s.type === 'promise'" :content="s.content || {}" />
      <HomeNewsletter v-else-if="s.type === 'newsletter'" :content="s.content || {}" />
    </template>

    <ShopTheLookSection
      v-if="!loading && !hasShopTheLookSection"
      :looks-data="home.lookbook_looks || []"
      :products="home.lookbook_products || []"
    />

    <!-- first load -->
    <div v-if="loading" class="hm-wrap" aria-busy="true" aria-label="লোড হচ্ছে">
      <div class="grid lg:grid-cols-[5fr_7fr] gap-12 pt-1 pb-6">
        <div class="hidden lg:block space-y-5 pt-10"><div class="skeleton h-8 w-60 rounded-full"></div><div class="skeleton h-40 rounded-2xl"></div><div class="skeleton h-20 rounded-2xl"></div></div>
        <div class="skeleton h-[440px] lg:h-[620px] rounded-[28px]"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../../api';
import HomeHero from '../../components/public/home/HomeHero.vue';
import HomeMarquee from '../../components/public/home/HomeMarquee.vue';
import HomeCategories from '../../components/public/home/HomeCategories.vue';
import HomeNewArrivals from '../../components/public/home/HomeNewArrivals.vue';
import HomeSpotlight from '../../components/public/home/HomeSpotlight.vue';
import HomeStatement from '../../components/public/home/HomeStatement.vue';
import ShopTheLookSection from '../../components/ShopTheLookSection.vue';
import HomeBestSellers from '../../components/public/home/HomeBestSellers.vue';
import HomePromise from '../../components/public/home/HomePromise.vue';
import HomeNewsletter from '../../components/public/home/HomeNewsletter.vue';
import '../../components/public/home/home.css';
import { HERO_DEFAULT_SLIDES } from '../../utils/homeDefaults';
import { refreshScrollTrigger } from '../../utils/smoothScroll';

const embeddedHome = typeof window !== 'undefined' && window.__HOME__ ? window.__HOME__ : null;
if (embeddedHome) {
  delete window.__HOME__;
}

const data = ref(embeddedHome);
const loading = ref(!embeddedHome);

const RENDERED = ['hero', 'marquee', 'category_grid', 'new_arrivals', 'spotlight', 'brand_statement', 'shop_the_look', 'best_sellers', 'promise', 'newsletter'];
const sections = computed(() => (data.value?.sections || []).filter((s) => RENDERED.includes(s.type)));
const hasShopTheLookSection = computed(() => sections.value.some((s) => s.type === 'shop_the_look'));
const home = computed(() => data.value?.home || {});
const heroImage = computed(() => {
  const slides = sections.value.find((s) => s.type === 'hero')?.content?.slides;
  return (Array.isArray(slides) && slides[0]?.image) || HERO_DEFAULT_SLIDES[0].image;
});

onMounted(async () => {
  if (embeddedHome) {
    refreshScrollTrigger();
    return;
  }
  try {
    const res = await api.get('/public/homepage');
    data.value = res.data.data;
  } catch (err) {
    console.error('Failed to load homepage data', err);
  } finally {
    loading.value = false;
    refreshScrollTrigger();
  }
});
</script>
