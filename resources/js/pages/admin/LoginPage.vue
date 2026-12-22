<template>
  <div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12 bg-white text-[#171C1A] antialiased">
    <!-- Left Panel: Minimal Deep-Emerald Brand Canvas -->
    <section
      class="relative hidden lg:flex lg:col-span-6 xl:col-span-7 flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0D261D] via-[#123326] to-[#14382A] text-white p-12 xl:p-16"
    >
      <!-- Subtle warm ambient glow -->
      <div
        class="pointer-events-none absolute -bottom-40 -left-32 w-[520px] h-[520px] rounded-full opacity-20 blur-3xl"
        style="background: radial-gradient(circle, #C5A880 0%, transparent 70%);"
      ></div>

      <!-- Top Brand Mark -->
      <header class="relative z-10">
        <router-link to="/" class="inline-block">
          <div class="bg-white/95 px-4 py-2 rounded-lg shadow-sm hover:bg-white transition-colors">
            <img
              src="/images/logo-transparent.png"
              alt="DRAWER CLOTHING"
              class="h-8 w-auto max-w-[150px] object-contain"
            />
          </div>
        </router-link>
      </header>

      <!-- Minimal Centerpiece -->
      <div class="relative z-10 my-auto max-w-lg space-y-6">
        <p class="text-[11px] font-semibold tracking-[0.26em] uppercase text-[#C5A880]">
          Control Center
        </p>

        <h1 class="font-serif text-4xl xl:text-[50px] font-medium leading-[1.12] tracking-tight text-white">
          Simple, calm control for your entire store.
        </h1>

        <p class="text-sm xl:text-base text-white/65 leading-relaxed max-w-md">
          Manage products, orders, inventory, and editorial collections from one quiet workspace.
        </p>

        <div class="pt-4 flex items-center gap-8 text-xs text-white/55">
          <span>Catalog &amp; Inventory</span>
          <span class="w-1 h-1 rounded-full bg-[#C5A880]/70"></span>
          <span>Orders &amp; Courier</span>
          <span class="w-1 h-1 rounded-full bg-[#C5A880]/70"></span>
          <span>Storefront CMS</span>
        </div>
      </div>

      <!-- Bottom Bar -->
      <footer class="relative z-10 flex items-center justify-between pt-6 border-t border-white/10 text-[11px] text-white/45">
        <span>&copy; {{ currentYear }} Drawer Clothing</span>
        <span>Administration Portal</span>
      </footer>
    </section>

    <!-- Right Panel: Login & Staff Access Request System -->
    <section class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between min-h-screen bg-[#FAF9F6] lg:bg-white p-6 sm:p-10 xl:p-14">
      <!-- Top Navigation Bar -->
      <div class="flex items-center justify-between gap-4">
        <router-link
          to="/"
          class="inline-flex items-center gap-1.5 text-xs font-medium text-[#69736E] hover:text-[#111111] transition-colors"
        >
          <ArrowLeft class="w-3.5 h-3.5" />
          <span>Return to Storefront</span>
        </router-link>

        <!-- Language Toggle -->
        <div
          class="inline-flex rounded-lg border border-[#E7EBE8] bg-[#F7F8FA] p-0.5 text-[11px] font-semibold"
          role="group"
          aria-label="ভাষা / Language"
          data-no-translate
        >
          <button
            v-for="l in LANGS"
            :key="l.code"
            type="button"
            @click="setAdminLang(l.code)"
            :aria-pressed="adminLang === l.code"
            :class="[
              'px-2.5 py-1 rounded-md transition-colors cursor-pointer',
              adminLang === l.code ? 'bg-[#14382A] text-white shadow-xs' : 'text-[#69736E] hover:text-[#171C1A]',
            ]"
          >
            {{ l.label }}
          </button>
        </div>
      </div>

      <!-- Auth Form Container -->
      <div class="w-full max-w-[420px] mx-auto my-auto py-8">
        <!-- Mobile Brand Logo -->
        <div class="lg:hidden mb-6 text-center">
          <router-link to="/" class="inline-block">
            <img
              src="/images/logo-transparent.png"
              alt="DRAWER CLOTHING"
              class="h-12 w-auto max-w-[200px] mx-auto object-contain"
            />
          </router-link>
        </div>

        <!-- Heading -->
        <div class="mb-7">
          <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#16A36A] mb-1.5">
            {{ mode === 'login' ? 'Welcome Back' : 'Team Onboarding' }}
          </p>
          <h2 class="font-serif text-3xl font-semibold text-[#111111] tracking-tight">
            {{ mode === 'login' ? 'Admin Sign In' : 'Request Staff Access' }}
          </h2>
          <p class="text-xs sm:text-[13px] text-[#69736E] mt-1.5 leading-relaxed">
            {{
              mode === 'login'
                ? 'Enter your administrator credentials to access the control center.'
                : 'New team member? Submit your details for Super Admin approval.'
            }}
          </p>
        </div>

        <!-- Mode Switcher (Sign In / Sign Up Request) -->
        <div class="grid grid-cols-2 p-1 rounded-xl bg-[#F2F4F3] border border-[#E7EBE8] mb-6" role="tablist">
          <button
            type="button"
            role="tab"
            :aria-selected="mode === 'login'"
            @click="switchMode('login')"
            :class="[
              'py-2.5 text-xs font-semibold rounded-lg transition-all cursor-pointer',
              mode === 'login'
                ? 'bg-white text-[#14382A] shadow-sm'
                : 'text-[#69736E] hover:text-[#171C1A]',
            ]"
          >
            Sign In
          </button>
          <button
            type="button"
            role="tab"
            :aria-selected="mode === 'signup'"
            @click="switchMode('signup')"
            :class="[
              'py-2.5 text-xs font-semibold rounded-lg transition-all cursor-pointer',
              mode === 'signup'
                ? 'bg-white text-[#14382A] shadow-sm'
                : 'text-[#69736E] hover:text-[#171C1A]',
            ]"
          >
            Sign Up / Access
          </button>
        </div>

        <!-- SIGN IN FORM -->
        <Transition name="fade" mode="out-in">
          <form v-if="mode === 'login'" key="login" @submit.prevent="handleLogin" class="space-y-4">
            <div>
              <label for="admin-email" class="block text-xs font-semibold text-[#171C1A] mb-1.5">
                Administrator Email
              </label>
              <div class="relative">
                <Mail class="w-4 h-4 text-[#69736E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  id="admin-email"
                  type="email"
                  v-model.trim="email"
                  required
                  autocomplete="email"
                  placeholder="admin@drawerclothing.com"
                  class="w-full pl-10 pr-4 py-3 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                />
              </div>
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label for="admin-password" class="block text-xs font-semibold text-[#171C1A]">
                  Password
                </label>
              </div>
              <div class="relative">
                <Lock class="w-4 h-4 text-[#69736E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  id="admin-password"
                  :type="showPassword ? 'text' : 'password'"
                  v-model="password"
                  required
                  autocomplete="current-password"
                  placeholder="Enter your password"
                  class="w-full pl-10 pr-11 py-3 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                  class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-[#69736E] hover:text-[#171C1A] transition-colors cursor-pointer"
                >
                  <EyeOff v-if="showPassword" class="w-4 h-4" />
                  <Eye v-else class="w-4 h-4" />
                </button>
              </div>
            </div>

            <div
              v-if="error"
              role="alert"
              class="p-3.5 rounded-xl bg-rose-50 text-rose-800 text-xs border border-rose-200 flex items-start gap-2.5"
            >
              <AlertCircle class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
              <span>{{ error }}</span>
            </div>

            <button
              type="submit"
              :disabled="loading"
              class="w-full py-3.5 px-5 rounded-xl bg-[#14382A] hover:bg-[#0E291F] active:scale-[0.99] text-white text-xs uppercase tracking-[0.18em] font-semibold flex items-center justify-center gap-2 transition-all disabled:opacity-55 shadow-md shadow-[#14382A]/15 cursor-pointer"
            >
              <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
              <span>{{ loading ? 'Authenticating...' : 'Sign In to Control Center' }}</span>
              <ArrowRight v-if="!loading" class="w-4 h-4" />
            </button>
          </form>

          <!-- SIGN UP / ACCESS REQUEST FORM -->
          <div v-else key="signup">
            <div
              v-if="signupSuccess"
              class="p-6 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-center space-y-3"
            >
              <div class="w-12 h-12 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center">
                <CheckCircle2 class="w-6 h-6" />
              </div>
              <h3 class="font-serif text-xl font-semibold text-[#111111]">Request Submitted</h3>
              <p class="text-xs text-[#4B5751] leading-relaxed">
                Your staff account request has been sent to the Super Administrator. Once approved, you can sign in with your credentials.
              </p>
              <button
                type="button"
                @click="switchMode('login')"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14382A] hover:underline pt-1 cursor-pointer"
              >
                <ArrowLeft class="w-3.5 h-3.5" />
                Back to Sign In
              </button>
            </div>

            <form v-else @submit.prevent="handleSignupRequest" class="space-y-3.5">
              <div>
                <label for="req-name" class="block text-xs font-semibold text-[#171C1A] mb-1.5">Full Name</label>
                <div class="relative">
                  <User class="w-4 h-4 text-[#69736E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="req-name"
                    type="text"
                    v-model.trim="signup.name"
                    required
                    placeholder="e.g. Tanvir Ahmed"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                  />
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label for="req-email" class="block text-xs font-semibold text-[#171C1A] mb-1.5">Work Email</label>
                  <input
                    id="req-email"
                    type="email"
                    v-model.trim="signup.email"
                    required
                    placeholder="staff@domain.com"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                  />
                </div>
                <div>
                  <label for="req-phone" class="block text-xs font-semibold text-[#171C1A] mb-1.5">Phone Number</label>
                  <input
                    id="req-phone"
                    type="tel"
                    v-model.trim="signup.phone"
                    placeholder="01XXXXXXXXX"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                  />
                </div>
              </div>

              <div>
                <label for="req-role" class="block text-xs font-semibold text-[#171C1A] mb-1.5">Requested Role</label>
                <select
                  id="req-role"
                  v-model="signup.role"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition"
                >
                  <option value="Store Manager">Store Manager</option>
                  <option value="Orders & Logistics">Orders &amp; Logistics</option>
                  <option value="Catalog & Content">Catalog &amp; Content</option>
                </select>
              </div>

              <div>
                <label for="req-note" class="block text-xs font-semibold text-[#171C1A] mb-1.5">Note (Optional)</label>
                <textarea
                  id="req-note"
                  v-model.trim="signup.note"
                  rows="2"
                  placeholder="Department or manager reference..."
                  class="w-full px-3.5 py-2.5 rounded-xl bg-[#F7F8FA] border border-[#DCE3DF] text-sm text-[#171C1A] placeholder-[#94A09A] focus:outline-none focus:bg-white focus:border-[#14382A] focus:ring-2 focus:ring-[#14382A]/10 transition resize-none"
                ></textarea>
              </div>

              <div
                v-if="signupError"
                role="alert"
                class="p-3 rounded-xl bg-rose-50 text-rose-800 text-xs border border-rose-200 flex items-start gap-2"
              >
                <AlertCircle class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                <span>{{ signupError }}</span>
              </div>

              <button
                type="submit"
                :disabled="signupLoading"
                class="w-full py-3.5 px-5 rounded-xl bg-[#111111] hover:bg-black active:scale-[0.99] text-white text-xs uppercase tracking-[0.18em] font-semibold flex items-center justify-center gap-2 transition-all disabled:opacity-55 cursor-pointer"
              >
                <Loader2 v-if="signupLoading" class="w-4 h-4 animate-spin" />
                <span>{{ signupLoading ? 'Submitting...' : 'Submit Access Request' }}</span>
                <ArrowRight v-if="!signupLoading" class="w-4 h-4" />
              </button>
            </form>
          </div>
        </Transition>
      </div>

      <!-- Bottom Security Note -->
      <div class="flex items-center justify-center gap-2 text-[11px] text-[#69736E] pt-4 border-t border-[#E7EBE8]">
        <ShieldCheck class="w-3.5 h-3.5 text-[#16A36A]" />
        <span>Protected by Sanctum Auth &amp; Role-Based Access Control</span>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import {
  Mail,
  Lock,
  Eye,
  EyeOff,
  ArrowLeft,
  ArrowRight,
  ShieldCheck,
  User,
  AlertCircle,
  CheckCircle2,
  Loader2,
} from 'lucide-vue-next';
import api from '../../api';
import { useAuthStore } from '../../stores/auth';
import { adminLang, setAdminLang } from '../../admin-i18n/state';

const LANGS = [
  { code: 'bn', label: 'বাংলা' },
  { code: 'en', label: 'EN' },
];

const currentYear = new Date().getFullYear();
const router = useRouter();
const authStore = useAuthStore();

const mode = ref('login');
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const loading = ref(false);
const error = ref('');

const signup = reactive({
  name: '',
  email: '',
  phone: '',
  role: 'Store Manager',
  note: '',
});
const signupLoading = ref(false);
const signupError = ref('');
const signupSuccess = ref(false);

const switchMode = (next) => {
  mode.value = next;
  error.value = '';
  signupError.value = '';
  if (next === 'login') {
    signupSuccess.value = false;
  }
};

const handleLogin = async () => {
  loading.value = true;
  error.value = '';
  try {
    await authStore.adminLogin(email.value, password.value);
    router.push('/admin');
  } catch (err) {
    error.value = err.response?.data?.message || 'Access denied. Please check your credentials.';
  } finally {
    loading.value = false;
  }
};

const handleSignupRequest = async () => {
  signupLoading.value = true;
  signupError.value = '';
  try {
    await api.post('/public/contact', {
      name: signup.name,
      email: signup.email,
      phone: signup.phone || null,
      subject: `[Admin Access Request] ${signup.role}`,
      message: `Requested Role: ${signup.role}\n${signup.note ? `Note: ${signup.note}` : 'No additional note.'}`,
    });
    signupSuccess.value = true;
    signup.name = '';
    signup.email = '';
    signup.phone = '';
    signup.note = '';
  } catch (err) {
    signupError.value =
      err.response?.data?.message || 'Could not submit request right now. Please try again.';
  } finally {
    signupLoading.value = false;
  }
};
</script>
