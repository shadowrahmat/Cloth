<template>
  <section class="hnl">
    <div class="hm-wrap">
      <div v-hm-reveal="{ zoom: true }" class="hnl-card hm-on-dark">
        <div>
          <span class="hnl-eyebrow"><i aria-hidden="true"></i>{{ content.kicker || 'নিউজলেটার' }}</span>
          <h2 class="hnl-h2">{{ content.heading || 'নতুন কালেকশনের খবর সবার আগে' }}</h2>
          <p class="hnl-text">{{ content.description || 'নতুন ড্রপ, সাইজ রিস্টক আর সাবস্ক্রাইবারদের জন্য বিশেষ অফার — মাসে দু-একবার, এর বেশি না।' }}</p>
        </div>

        <div class="hnl-side" aria-live="polite">
          <div v-if="done" class="hnl-done">
            <span class="hnl-check"><Check :size="22" /></span>
            <p>{{ doneText }}</p>
          </div>
          <form v-else novalidate @submit.prevent="submit">
            <label for="hnl-email" class="hnl-label">আপনার ইমেইল</label>
            <div class="hnl-row">
              <input id="hnl-email" v-model.trim="email" type="email" autocomplete="email" inputmode="email" required class="hnl-input"
                :placeholder="content.placeholder || 'name@gmail.com'" :aria-invalid="!!error" aria-describedby="hnl-note" />
              <!-- honeypot: people never see it -->
              <input v-model="website" type="text" name="website" tabindex="-1" autocomplete="off" class="hnl-hp" aria-hidden="true" />
              <button type="submit" class="hnl-btn" :disabled="sending">{{ sending ? 'পাঠানো হচ্ছে…' : (content.button_text || 'সাবস্ক্রাইব') }}</button>
            </div>
            <p v-if="error" class="hnl-error" role="alert">{{ error }}</p>
            <p id="hnl-note" class="hnl-note">{{ content.disclaimer || 'আপনার ইমেইল কারো সাথে শেয়ার করা হয় না। যেকোনো সময় বন্ধ করতে পারবেন।' }}</p>
          </form>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue';
import { Check } from 'lucide-vue-next';
import api from '../../../api';
import { vHmReveal } from './homeKit';

defineProps({ content: { type: Object, default: () => ({}) } });

const email = ref('');
const website = ref('');
const sending = ref(false);
const error = ref('');
const done = ref(false);
const doneText = ref('');

const submit = async () => {
  error.value = '';
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    error.value = 'সঠিক ইমেইল ঠিকানা লিখুন (যেমন name@gmail.com)।';
    return;
  }
  sending.value = true;
  try {
    const res = await api.post('/public/newsletter/subscribe', { email: email.value, website: website.value });
    doneText.value = res.data?.already ? 'আপনি আগে থেকেই আমাদের তালিকায় আছেন — ধন্যবাদ!' : 'ধন্যবাদ! নতুন কালেকশন এলেই আপনাকে জানাব।';
    done.value = true;
  } catch (e) {
    error.value = e.response?.data?.errors?.email?.[0] || e.response?.data?.message || 'এখন সাবস্ক্রাইব করা যায়নি, একটু পরে আবার চেষ্টা করুন।';
  } finally {
    sending.value = false;
  }
};
</script>

<style scoped>
.hnl { padding: 120px 0 112px; }
.hnl-card { background: var(--hm-dark); color: #fff; border-radius: 32px; padding: 56px; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 56px; align-items: center; }
.hnl-eyebrow { display: inline-flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--hm-sand); }
.hnl-eyebrow i { width: 28px; height: 1px; background: currentColor; }
.hnl-h2 { margin-top: 14px; font-family: var(--font-sans); font-size: 40px; font-weight: 600; line-height: 1.2; color: #fff; }
.hnl-text { margin-top: 12px; font-size: 16px; line-height: 1.6; color: var(--hm-sand); }
.hnl-label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 10px; }
.hnl-row { display: flex; gap: 10px; }
.hnl-input { flex: 1; min-width: 0; height: 56px; padding: 0 24px; border-radius: 999px; background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .22); color: #fff; font-size: 15px; outline: none; transition: border-color .3s, background-color .3s; }
.hnl-input::placeholder { color: rgba(255, 255, 255, .55); }
.hnl-input:focus { border-color: #fff; background: rgba(255, 255, 255, .12); }
.hnl-btn { height: 56px; padding: 0 28px; border-radius: 999px; background: #fff; color: var(--hm-dark); font-size: 15px; font-weight: 600; white-space: nowrap; transition: transform .3s var(--hm-ease), opacity .3s; }
.hnl-btn:hover { transform: translateY(-2px); }
.hnl-btn:disabled { opacity: .6; transform: none; }
.hnl-hp { position: absolute; left: -9999px; width: 1px; height: 1px; opacity: 0; }
.hnl-error { margin-top: 10px; font-size: 13.5px; color: #FCA5A5; }
.hnl-note { margin-top: 12px; font-size: 12.5px; color: rgba(255, 255, 255, .7); }
.hnl-done { display: flex; align-items: center; gap: 14px; font-size: 17px; font-weight: 500; }
.hnl-check { width: 48px; height: 48px; border-radius: 999px; background: #fff; color: var(--hm-dark); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
@media (max-width: 960px) {
  .hnl-card { grid-template-columns: minmax(0, 1fr); gap: 32px; padding: 40px 28px; }
}
@media (max-width: 640px) {
  .hnl { padding: 72px 0 64px; }
  .hnl-card { border-radius: 24px; padding: 32px 20px; }
  .hnl-h2 { font-size: 28px; }
  .hnl-row { flex-direction: column; }
  .hnl-btn { width: 100%; }
}
</style>
