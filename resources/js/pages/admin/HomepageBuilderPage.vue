<template>
  <div :class="['space-y-5 max-w-5xl transition-[margin] duration-300', previewOpen && 'xl:mr-[min(860px,56vw)]']">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold tracking-tight text-admin-text">হোমপেজ বিল্ডার</h2>
        <p class="text-xs text-admin-muted mt-0.5">লেখা, ছবি আর পণ্য বদলান — আগে ড্রাফটে থাকে, প্রিভিউ দেখে “প্রকাশ করুন” চাপলে সাইটে যায়। টেনে বা তীর দিয়ে ক্রম বদলান।</p>
      </div>
      <div class="flex flex-wrap gap-2 shrink-0">
        <button type="button" class="adm-btn" @click="historyOpen = true"><History :size="15" /> ভার্সন</button>
        <button type="button" class="adm-btn" @click="previewOpen = true"><Eye :size="15" /> লাইভ প্রিভিউ</button>
        <a href="/" target="_blank" rel="noopener" class="adm-btn adm-btn-ghost" title="প্রকাশিত হোমপেজ নতুন ট্যাবে"><ExternalLink :size="15" /></a>
      </div>
    </div>

    <!-- unpublished changes -->
    <div v-if="draftCount" class="sticky top-2 z-20 flex flex-wrap items-center gap-3 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 shadow-sm">
      <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse" aria-hidden="true"></span>
      <p class="flex-1 min-w-[200px] text-[13px]"><strong>{{ bnNumber(draftCount) }}টি সেকশনে অপ্রকাশিত পরিবর্তন</strong> — ক্রেতারা এখনো আগেরটা দেখছে।</p>
      <button type="button" class="adm-btn" @click="previewOpen = true"><Eye :size="15" /> প্রিভিউ</button>
      <button type="button" class="adm-btn adm-btn-ghost" :disabled="publishing" @click="discardAll">বাতিল করুন</button>
      <button type="button" class="adm-btn adm-btn-primary" :disabled="publishing" @click="publishAll"><Send :size="15" /> {{ publishing ? 'প্রকাশ হচ্ছে…' : 'প্রকাশ করুন' }}</button>
    </div>

    <router-link to="/admin/appearance" class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-[#EEF6F1] border border-[#CFE3D7] text-[13px] text-admin-sidebar hover:bg-[#E3F1E9]">
      <span><strong>লোগো, হেডার মেনু, ঘোষণা বার ও ফুটার</strong> বদলাতে <strong>সাইট কাস্টমাইজ</strong> পেজে যান।</span>
      <span class="shrink-0 font-semibold">সাইট কাস্টমাইজ →</span>
    </router-link>

    <!-- Section list -->
    <div class="adm-card overflow-hidden">
      <div v-if="loading" class="p-4 space-y-2"><div v-for="n in 8" :key="n" class="h-16 rounded-lg bg-admin-bg animate-pulse"></div></div>
      <ol v-else>
        <li v-for="(section, index) in sections" :key="section.id" v-bind="drag.item(index)" :class="['flex items-center gap-3 sm:gap-4 px-3 sm:px-5 py-3.5 border-b border-admin-border last:border-b-0 bg-white transition-opacity', !eff(section).is_active && '!bg-admin-bg/60', drag.classes(index)]">
          <span data-drag-handle class="hidden sm:flex w-6 h-9 items-center justify-center text-admin-muted cursor-grab active:cursor-grabbing" title="টেনে ক্রম বদলান"><GripVertical :size="16" /></span>
          <span class="w-6 text-center text-[12px] font-semibold text-admin-muted tabular-nums">{{ bnNumber(index + 1) }}</span>
          <span :class="['w-10 h-10 rounded-lg flex items-center justify-center shrink-0', eff(section).is_active ? 'bg-[#EEF6F1] text-admin-sidebar' : 'bg-white text-admin-muted border border-admin-border']">
            <component :is="meta(section).icon" :size="19" :stroke-width="1.8" />
          </span>
          <button type="button" class="min-w-0 flex-1 text-left" @click="openEdit(section)">
            <span :class="['flex items-center gap-2 text-[14px] font-semibold', eff(section).is_active ? 'text-admin-text' : 'text-admin-muted']">
              <span class="truncate">{{ meta(section).name }}</span>
              <span v-if="section.draft" class="adm-chip bg-amber-50 text-amber-700 shrink-0">ড্রাফট</span>
            </span>
            <span class="flex items-center gap-2 text-[12px] text-admin-muted">
              <span v-if="eff(section).starts_at || eff(section).ends_at" :class="['adm-chip shrink-0', scheduleStatus(eff(section).starts_at, eff(section).ends_at).chip]">{{ scheduleStatus(eff(section).starts_at, eff(section).ends_at).text }}</span>
              <span class="truncate">{{ meta(section).desc }}</span>
            </span>
          </button>
          <div class="flex items-center gap-1 shrink-0">
            <button v-if="!previewOpen" type="button" class="hb-icon" :disabled="index === 0" @click="move(index, -1)" title="ওপরে নিন" aria-label="ওপরে নিন"><ArrowUp :size="16" /></button>
            <button v-if="!previewOpen" type="button" class="hb-icon" :disabled="index === sections.length - 1" @click="move(index, 1)" title="নিচে নিন" aria-label="নিচে নিন"><ArrowDown :size="16" /></button>
            <label class="ml-2 mr-1 flex items-center gap-2 cursor-pointer" :title="eff(section).is_active ? 'দেখাচ্ছে — বন্ধ করতে ক্লিক করুন (প্রকাশের পরে সাইটে বদলাবে)' : 'লুকানো — চালু করতে ক্লিক করুন (প্রকাশের পরে সাইটে বদলাবে)'">
              <input type="checkbox" class="hb-switch" :checked="eff(section).is_active" @change="toggleActive(section)" :aria-label="meta(section).name + ' দেখান'" />
              <span v-if="!previewOpen" class="hidden sm:inline text-[12px] w-9 text-admin-muted">{{ eff(section).is_active ? 'চালু' : 'বন্ধ' }}</span>
            </label>
            <button type="button" class="adm-btn" :title="previewOpen ? 'এডিট' : undefined" @click="openEdit(section)"><Pencil :size="14" /><span v-if="!previewOpen"> এডিট</span></button>
          </div>
        </li>
      </ol>
    </div>

    <!-- ============================================================ editor -->
    <BaseModal :is-open="editOpen" :title="editing ? `এডিট: ${meta(editing).name}` : ''" max-width="4xl" @close="closeEdit">
      <form v-if="editing" class="space-y-6 text-[13px] text-admin-text" @submit.prevent="save">

        <!-- ---------------------------------------------- hero -->
        <template v-if="editing.type === 'hero'">
          <p class="text-[12.5px] text-admin-muted">৩টি স্লাইড, প্রতিটি ৬ সেকেন্ড পর বদলায় (মাউস রাখলে থামে)। <strong>মডেলের কাট-আউট</strong>: স্বচ্ছ ব্যাকগ্রাউন্ডের WebP, ১০০০×২৬০০, পা নিচ থেকে একটু (৪%) ওপরে। কাট-আউট না দিলে সাধারণ ছবিটা পুরো কার্ড জুড়ে দেখায়।</p>
          <div class="space-y-3">
            <div v-for="(slide, i) in form.content.slides" :key="slide._k" v-bind="slideDrag.item(i)" :class="['rounded-xl border border-admin-border overflow-hidden bg-white transition-opacity', slideDrag.classes(i)]">
              <div class="flex items-center gap-3 px-4 py-2.5 bg-admin-bg border-b border-admin-border">
                <span data-drag-handle class="text-admin-muted cursor-grab active:cursor-grabbing" title="টেনে ক্রম বদলান"><GripVertical :size="16" /></span>
                <span v-if="slide.starts_at || slide.ends_at" :class="['adm-chip', scheduleStatus(slide.starts_at, slide.ends_at).chip]">{{ scheduleStatus(slide.starts_at, slide.ends_at).text }}</span>
                <span class="w-14 h-8 rounded overflow-hidden shrink-0 border border-admin-border" :style="{ background: slide.tint || '#EFEBE4' }"><img v-if="slide.model_image || slide.image" :src="slide.model_image || slide.image" alt="" class="w-full h-full object-contain" /></span>
                <span class="flex-1 min-w-0 font-semibold truncate">{{ bnNumber(i + 1) }}. {{ slide.tab || slide.title || 'নতুন স্লাইড' }}</span>
                <button type="button" class="hb-icon" :disabled="i === 0" @click="moveIn(form.content.slides, i, -1)" aria-label="ওপরে"><ArrowUp :size="15" /></button>
                <button type="button" class="hb-icon" :disabled="i === form.content.slides.length - 1" @click="moveIn(form.content.slides, i, 1)" aria-label="নিচে"><ArrowDown :size="15" /></button>
              </div>
              <div class="p-4 grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2 grid sm:grid-cols-2 gap-4">
                  <div><p class="adm-label">মডেলের কাট-আউট (স্বচ্ছ WebP)</p><MediaPicker v-model="slide.model_image" /></div>
                  <div><p class="adm-label">সাধারণ ছবি <span class="font-normal text-admin-muted">(কাট-আউট না থাকলে)</span></p><MediaPicker v-model="slide.image" /></div>
                </div>
                <div><label class="adm-label">ট্যাগ / ট্যাবের নাম</label><input v-model="slide.tab" class="adm-input" maxlength="40" placeholder="যেমন: আউটডোর জ্যাকেট" /></div>
                <div><label class="adm-label">পটভূমির রং</label><div class="flex gap-2"><input :value="slide.tint || '#EFEBE4'" @input="slide.tint = $event.target.value" type="color" class="h-10 w-12 rounded border border-admin-border" aria-label="পটভূমির রং" /><input v-model="slide.tint" class="adm-input font-mono text-[12.5px]" placeholder="#EFEBE4" /></div></div>
                <div><label class="adm-label">শিরোনাম — লাইন ১</label><input v-model="slide.title" class="adm-input" maxlength="60" placeholder="Own the" /></div>
                <div><label class="adm-label">শিরোনাম — লাইন ২ <span class="font-normal text-admin-muted">(বাঁকা অক্ষরে)</span></label><input v-model="slide.title_2" class="adm-input" maxlength="40" placeholder="খালি = লাইন ১-এর শেষ শব্দ" /></div>
                <div class="sm:col-span-2"><label class="adm-label">ছোট লেখা</label><textarea v-model="slide.subtitle" rows="2" class="adm-input" maxlength="250"></textarea></div>
                <div><label class="adm-label">বোতামের লেখা</label><input v-model="slide.cta" class="adm-input" maxlength="40" placeholder="কালেকশন দেখুন" /></div>
                <div><label class="adm-label">বোতামের লিংক</label><input v-model="slide.link" class="adm-input font-mono text-[12.5px]" placeholder="/collection/panjabi" /></div>
                <div class="sm:col-span-2"><label class="adm-label">ছবিতে দেখানো পণ্য</label><ProductSelect v-model="slide.product_slug" :products="allProducts" /></div>
                <div><label class="adm-label">বিন্দুর অবস্থান — বাম থেকে (%)</label><input v-model.number="slide.hotspot_x" type="number" min="0" max="100" class="adm-input" placeholder="52" /></div>
                <div><label class="adm-label">বিন্দুর অবস্থান — ওপর থেকে (%)</label><input v-model.number="slide.hotspot_y" type="number" min="0" max="100" class="adm-input" placeholder="46" /></div>
                <div class="sm:col-span-2"><ScheduleFields v-model:start="slide.starts_at" v-model:end="slide.ends_at" label="এই স্লাইড কখন দেখাবে" /></div>
              </div>
            </div>
          </div>
          <button v-if="form.content.slides.length < 3" type="button" class="adm-btn" @click="addSlide"><Plus :size="15" /> নতুন স্লাইড যোগ করুন</button>
          <p v-if="slideError" class="adm-error">{{ slideError }}</p>
        </template>

        <!-- ---------------------------------------------- marquee -->
        <template v-else-if="editing.type === 'marquee'">
          <div><label class="adm-label">লেখাগুলো (প্রতি লাইনে একটা)</label><textarea v-model="form.content.items_text" rows="6" class="adm-input" placeholder="প্রিমিয়াম কটন&#10;২৬০ GSM হেভিওয়েট"></textarea></div>
          <p class="adm-help">কালো ব্যান্ডে ডান থেকে বামে ঘুরতে থাকে, মাঝে ছোট তারা চিহ্ন। ছোট লেখা দিলে ভালো দেখায়।</p>
        </template>

        <!-- ---------------------------------------------- spotlight -->
        <template v-else-if="editing.type === 'spotlight'">
          <div><label class="adm-label">কোন পণ্য</label><ProductSelect v-model="form.content.product_slug" :products="allProducts" empty="নিজে থেকে (সবচেয়ে বেশি সাইজ/রং থাকা নতুন পণ্য)" /></div>
          <div><label class="adm-label">ছোট বিবরণ <span class="font-normal text-admin-muted">(খালি = পণ্যের ছোট বিবরণ)</span></label><textarea v-model="form.content.description" rows="2" class="adm-input"></textarea></div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="adm-label">সাদা ট্যাগ</label><input v-model="form.content.tag_1" class="adm-input" placeholder="২৬০ GSM কটন" /></div>
            <div><label class="adm-label">কালো ট্যাগ</label><input v-model="form.content.tag_2" class="adm-input" placeholder="ড্রপ-শোল্ডার ব্যাগি ফিট" /></div>
            <div><label class="adm-label">ঘোরানো লেখা (ইংরেজি)</label><input v-model="form.content.ring_text" class="adm-input" placeholder="HEAVYWEIGHT COTTON • 260 GSM • …" /></div>
          </div>
          <div><p class="adm-label">৩টি সুবিধা</p><div class="grid sm:grid-cols-3 gap-3"><input v-for="n in 3" :key="n" v-model="form.content.features[n - 1]" class="adm-input" :aria-label="`সুবিধা ${n}`" /></div></div>
          <div>
            <p class="adm-label">রং অনুযায়ী ছবি ও পটভূমি <span class="font-normal text-admin-muted">(ঐচ্ছিক — রঙের নাম ভ্যারিয়েন্টের রঙের নামের মতো হবে)</span></p>
            <div v-if="spotColors.length" class="grid sm:grid-cols-2 gap-3">
              <div v-for="c in spotColors" :key="c.name" class="rounded-xl border border-admin-border p-3 space-y-2">
                <p class="font-semibold flex items-center gap-2"><span class="w-4 h-4 rounded-full border border-admin-border" :style="{ background: c.code }"></span>{{ c.name }}</p>
                <div class="flex gap-2"><input :value="colorOverride(c.name).tint || '#EFEBE4'" @input="colorOverride(c.name).tint = $event.target.value" type="color" class="h-10 w-12 rounded border border-admin-border" aria-label="পটভূমির রং" /><input v-model="colorOverride(c.name).tint" class="adm-input font-mono text-[12.5px]" placeholder="খালি = রং থেকে নিজে" /></div>
                <MediaPicker v-model="colorOverride(c.name).image" />
              </div>
            </div>
            <p v-else class="adm-help">এই পণ্যের ভ্যারিয়েন্টে কোনো রং দেওয়া নেই — শুধু সাইজ দেখাবে।</p>
          </div>
        </template>

        <!-- ---------------------------------------------- brand statement -->
        <template v-else-if="editing.type === 'brand_statement'">
          <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" class="adm-input" placeholder="DRAWER-এর কথা" /></div>
          <div><label class="adm-label">বড় লেখা</label><textarea v-model="form.content.text" rows="3" class="adm-input"></textarea></div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">লিংকের লেখা</label><input v-model="form.content.link_text" class="adm-input" placeholder="আমাদের গল্প পড়ুন" /></div>
            <div><label class="adm-label">লিংক</label><input v-model="form.content.link" class="adm-input font-mono text-[12.5px]" placeholder="/about" /></div>
          </div>
        </template>

        <!-- ---------------------------------------------- shop the look (Editorial Runway) -->
        <template v-else-if="editing.type === 'shop_the_look'">
          <p class="text-[12.5px] text-admin-muted">৪টি লুকের 3D রানওয়ে ও ২×২ প্রোডাক্ট গ্রিড। যেকোনো লুকের মডেলের ছবি বা পণ্য খালি রাখলে ওয়েবসাইটের আসল প্রোডাক্ট ও ডিফল্ট মডেল দেখাবে।</p>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">উপরের ছোট লেখা (Eyebrow)</label><input v-model="form.content.eyebrow" class="adm-input" maxlength="80" placeholder="WINTER EDITORIAL — STUDIO" /></div>
            <div><label class="adm-label">মূল শিরোনাম</label><input v-model="form.content.heading" class="adm-input" maxlength="80" placeholder="THE ART OF WINTER" /></div>
            <div class="sm:col-span-2"><label class="adm-label">সাবটাইটেল</label><input v-model="form.content.description" class="adm-input" maxlength="200" placeholder="Timeless layers, refined textures, and effortless silhouettes." /></div>
            <div><label class="adm-label">বোতামের লেখা (CTA)</label><input v-model="form.content.cta_label" class="adm-input" maxlength="40" placeholder="SHOP NOW" /></div>
          </div>

          <div class="space-y-4">
            <div v-for="(lk, li) in form.content.looks" :key="li" class="rounded-xl border border-admin-border overflow-hidden bg-white">
              <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-admin-bg border-b border-admin-border">
                <span class="font-semibold text-[13px]">লুক ০{{ bnNumber(li + 1) }}{{ lk.name ? ` — ${lk.name}` : '' }}</span>
                <span v-if="lk.tag" class="adm-chip bg-white border border-admin-border text-admin-muted">{{ lk.tag }}</span>
              </div>
              <div class="p-4 grid sm:grid-cols-[200px_1fr] gap-4">
                <div>
                  <p class="adm-label">মডেল কাট-আউট (স্বচ্ছ WebP)</p>
                  <MediaPicker v-model="lk.model_image" />
                </div>
                <div class="space-y-3">
                  <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="adm-label">লুকের নাম</label><input v-model="lk.name" class="adm-input" maxlength="80" placeholder="Flannel Plaid Winter Layer" /></div>
                    <div><label class="adm-label">ট্যাগ</label><input v-model="lk.tag" class="adm-input" maxlength="40" placeholder="Casual Layered" /></div>
                  </div>
                  <div>
                    <p class="adm-label">এই লুকের ৪টি পণ্য <span class="font-normal text-admin-muted">(খালি রাখলে অটো স্টোর প্রোডাক্ট আসবে)</span></p>
                    <div class="grid sm:grid-cols-2 gap-2">
                      <ProductSelect v-for="pi in 4" :key="pi" v-model="lk.product_slugs[pi - 1]" :products="allProducts" :empty="`পণ্য ${bnNumber(pi)} (অটো)`" />
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </template>

        <!-- ---------------------------------------------- promise -->
        <template v-else-if="editing.type === 'promise'">
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" class="adm-input" placeholder="আমাদের প্রতিশ্রুতি" /></div>
            <div class="sm:col-span-2"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="সততা ও মানের প্রতিশ্রুতি" /></div>
          </div>
          <div>
            <p class="adm-label">৪টি সংখ্যা (স্ক্রল করলে ০ থেকে গুনে ওঠে)</p>
            <div class="grid sm:grid-cols-2 gap-3">
              <div v-for="n in 4" :key="n" class="rounded-xl border border-admin-border p-3 grid grid-cols-2 gap-2">
                <input v-model="form.content.stats[n - 1].number" class="adm-input font-serif" placeholder="সংখ্যা, যেমন ২৬০" :aria-label="`সংখ্যা ${n}`" />
                <input v-model="form.content.stats[n - 1].suffix" class="adm-input" placeholder="শেষে, যেমন  GSM" :aria-label="`সংখ্যা ${n}-এর শেষের লেখা`" />
                <input v-model="form.content.stats[n - 1].label" class="adm-input col-span-2" placeholder="নিচের লেখা" :aria-label="`সংখ্যা ${n}-এর লেখা`" />
              </div>
            </div>
          </div>
        </template>

        <!-- ---------------------------------------------- category grid -->
        <template v-else-if="editing.type === 'category_grid'">
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" class="adm-input" placeholder="ক্যাটাগরি" /></div>
            <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="আপনার স্টাইল খুঁজুন" /></div>
          </div>
          <CategoryPicker v-model="form.content.categories" :all="allCategories" :max="4" empty-text="কিছু বাছাই না করলে প্রথম ৪টি মূল ক্যাটাগরি (যেগুলোতে পণ্য আছে) দেখাবে।" />
          <div>
            <p class="adm-label">৪টি কার্ডের নিজস্ব লেখা ও ছবি <span class="font-normal text-admin-muted">(ঐচ্ছিক — খালি ঘরে ক্যাটাগরির নিজের নাম, পণ্যের সংখ্যা ও ছবি আসে)</span></p>
            <div class="grid sm:grid-cols-2 gap-3">
              <div v-for="n in 4" :key="n" class="rounded-xl border border-admin-border p-3 space-y-2">
                <p class="font-semibold">কার্ড {{ bnNumber(n) }}</p>
                <div class="grid grid-cols-2 gap-2">
                  <input v-model="form.content.cards[n - 1].name" class="adm-input" placeholder="নাম" :aria-label="`কার্ড ${n}: নাম`" />
                  <input v-model="form.content.cards[n - 1].subline" class="adm-input" placeholder="ছোট লেখা" :aria-label="`কার্ড ${n}: ছোট লেখা`" />
                  <input v-model="form.content.cards[n - 1].link" class="adm-input font-mono text-[12px]" placeholder="/category/…" :aria-label="`কার্ড ${n}: লিংক`" />
                  <div class="flex gap-2"><input :value="form.content.cards[n - 1].tint || '#EFEBE4'" @input="form.content.cards[n - 1].tint = $event.target.value" type="color" class="h-10 w-12 rounded border border-admin-border shrink-0" :aria-label="`কার্ড ${n}: রং`" /><input v-model="form.content.cards[n - 1].tint" class="adm-input font-mono text-[12px]" placeholder="রং" /></div>
                </div>
                <p class="text-[12px] text-admin-muted">পণ্যের কাট-আউট (স্বচ্ছ WebP ৮০০×৮০০)</p>
                <MediaPicker v-model="form.content.cards[n - 1].image" />
              </div>
            </div>
          </div>
        </template>

        <!-- ---------------------------------------------- 3D carousel -->
        <template v-else-if="editing.type === 'favourites_carousel'">
          <div class="grid sm:grid-cols-12 gap-4">
            <div class="sm:col-span-4"><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" maxlength="40" class="adm-input" placeholder="সদ্য এসেছে" /></div>
            <div class="sm:col-span-5"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" maxlength="40" class="adm-input" placeholder="এই সপ্তাহের পছন্দ" /></div>
            <div class="sm:col-span-3"><label class="adm-label">সোনালি রঙের শব্দ</label><input v-model="form.content.highlight" maxlength="20" class="adm-input" placeholder="পছন্দ" /></div>
            <div class="sm:col-span-8">
              <label class="adm-label">কোন পণ্য দেখাবে</label>
              <select v-model="form.content.source" class="adm-input">
                <option value="new">সবচেয়ে নতুন পণ্য</option>
                <option value="bestseller">বেস্টসেলার পণ্য</option>
                <option value="sale">সেলে থাকা পণ্য</option>
                <optgroup v-if="allCategories.length" label="একটা ক্যাটাগরি থেকে">
                  <option v-for="c in allCategories" :key="c.slug" :value="'category:' + c.slug">{{ c.is_child ? '— ' : '' }}{{ c.name }}</option>
                </optgroup>
              </select>
            </div>
            <div class="sm:col-span-4">
              <label class="adm-label">সর্বোচ্চ কয়টি পণ্য</label>
              <select v-model.number="form.content.limit" class="adm-input"><option v-for="n in 8" :key="n" :value="n + 4">{{ bnNumber(n + 4) }}টি</option></select>
            </div>
          </div>
          <p class="adm-help">শুধু ছবি আছে এমন প্রকাশিত পণ্য দেখাবে। সেলে থাকলে “সেল”, নতুন চিহ্ন দেওয়া থাকলে “নতুন” ব্যাজ নিজে থেকে বসবে।</p>
        </template>

        <!-- ---------------------------------------------- new arrivals + runway -->
        <template v-else-if="editing.type === 'new_arrivals'">
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" class="adm-input" placeholder="নতুন এসেছে" /></div>
            <div class="sm:col-span-2"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="এই সপ্তাহের নতুন পোশাক" /></div>
          </div>
          <p class="adm-help -mt-3">সবচেয়ে নতুন ৮টি প্রকাশিত পণ্য নিজে থেকে আসে (মোবাইলে ৬টি)। ওপরে ক্যাটাগরি অনুযায়ী ফিল্টার থাকে।</p>

        </template>

        <!-- ---------------------------------------------- editorial -->
        <template v-else-if="editing.type === 'editorial'">
          <div class="grid sm:grid-cols-[220px_1fr] gap-5">
            <div><p class="adm-label">ছবি</p><MediaPicker v-model="form.content.image" /></div>
            <div class="space-y-4">
              <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" /></div>
              <div><label class="adm-label">উদ্ধৃতি (বাঁকা অক্ষরে দেখায়)</label><textarea v-model="form.content.quote" rows="2" class="adm-input"></textarea></div>
            </div>
          </div>
          <div><label class="adm-label">লেখা</label><textarea v-model="form.content.description" rows="4" class="adm-input"></textarea></div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">বোতামের লেখা</label><input v-model="form.content.cta_text" class="adm-input" placeholder="যেমন: আমাদের গল্প পড়ুন" /></div>
            <div><label class="adm-label">বোতামের লিংক</label><input v-model="form.content.cta_link" class="adm-input font-mono text-[12.5px]" placeholder="/pages/about-us" /></div>
          </div>
        </template>

        <!-- ---------------------------------------------- best sellers -->
        <template v-else-if="editing.type === 'best_sellers'">
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.eyebrow" class="adm-input" placeholder="সবচেয়ে জনপ্রিয়" /></div>
            <div class="sm:col-span-2"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="সর্বাধিক বিক্রিত" /></div>
          </div>
          <p class="adm-help">আসল বিক্রি অনুযায়ী সেরা ৬টি পণ্য (বাতিল অর্ডার বাদে) নিজে থেকে আসে। বিক্রি কম থাকলে <router-link to="/admin/products" class="text-admin-sidebar font-semibold hover:underline">“বেস্টসেলার” লেবেল</router-link> দেওয়া পণ্য দিয়ে বাকিটা ভরে।</p>
        </template>

        <!-- ---------------------------------------------- category showcase -->
        <template v-else-if="editing.type === 'category_showcase'">
          <div class="grid sm:grid-cols-12 gap-4">
            <div class="sm:col-span-4"><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.kicker" class="adm-input" placeholder="ক্যাটাগরি অনুযায়ী দেখুন" /></div>
            <div class="sm:col-span-8"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="আপনার স্টাইল বেছে নিন" /></div>
            <div class="sm:col-span-8"><label class="adm-label">ছোট লেখা</label><input v-model="form.content.description" class="adm-input" /></div>
            <div class="sm:col-span-4">
              <label class="adm-label">প্রতি ক্যাটাগরিতে ছবি</label>
              <select v-model.number="form.content.products_per_category" class="adm-input"><option v-for="n in 4" :key="n" :value="n">{{ bnNumber(n) }}টি পণ্য</option></select>
            </div>
          </div>
          <CategoryPicker v-model="form.content.categories" :all="allCategories" :max="8" empty-text="কিছু বাছাই না করলে সবচেয়ে বেশি পণ্য থাকা ৫টি ক্যাটাগরি নিজে থেকে দেখাবে।" />
        </template>

        <!-- ---------------------------------------------- brand story -->
        <template v-else-if="editing.type === 'brand_story'">
          <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="পরিমিতিবোধ ও নিখুঁত কারিগরি শিল্প" /></div>
          <div><label class="adm-label">লেখা</label><textarea v-model="form.content.description" rows="4" class="adm-input"></textarea></div>
          <div>
            <p class="adm-label">৩টি সংখ্যা</p>
            <div class="grid sm:grid-cols-3 gap-3">
              <div v-for="(d, n) in STAT_DEFAULTS" :key="n" class="rounded-xl border border-admin-border p-3 space-y-2">
                <input v-model="form.content[`stat_${n + 1}_number`]" class="adm-input font-serif text-[16px]" :placeholder="d[0]" maxlength="12" :aria-label="`সংখ্যা ${n + 1}`" />
                <input v-model="form.content[`stat_${n + 1}_label`]" class="adm-input" :placeholder="d[1]" maxlength="40" :aria-label="`সংখ্যা ${n + 1}-এর লেখা`" />
              </div>
            </div>
          </div>
        </template>

        <!-- ---------------------------------------------- testimonials -->
        <template v-else-if="editing.type === 'testimonials'">
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="গ্রাহকদের অনুভূতি ও অভিজ্ঞতা" /></div>
            <div><label class="adm-label">ছোট লেখা</label><input v-model="form.content.description" class="adm-input" /></div>
          </div>
          <router-link to="/admin/resources/testimonials" class="hb-link"><Quote :size="18" /> <span class="flex-1"><strong>মতামতগুলো যোগ ও এডিট করুন</strong><span class="block text-[12px] text-admin-muted">নাম, ছবি, রেটিং ও লেখা — “হোমপেজে দেখান” টিক দেওয়াগুলো এখানে আসে</span></span> →</router-link>
        </template>

        <!-- ---------------------------------------------- instagram -->
        <template v-else-if="editing.type === 'instagram_gallery'">
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="গ্রাহকদের পছন্দের DRAWER লুক" /></div>
            <div><label class="adm-label">ইনস্টাগ্রাম হ্যান্ডেল</label><input v-model="form.content.handle" class="adm-input" placeholder="@drawerclothing" /></div>
          </div>
          <router-link to="/admin/resources/social-gallery-items" class="hb-link"><Instagram :size="18" /> <span class="flex-1"><strong>ছবিগুলো যোগ ও এডিট করুন</strong><span class="block text-[12px] text-admin-muted">প্রথম ৬টি চালু ছবি দেখায়, ক্রম অনুযায়ী</span></span> →</router-link>
        </template>

        <!-- ---------------------------------------------- newsletter -->
        <template v-else-if="editing.type === 'newsletter'">
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="adm-label">ছোট উপরের লেখা</label><input v-model="form.content.kicker" class="adm-input" placeholder="নিউজলেটার" /></div>
            <div class="sm:col-span-2"><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" placeholder="ফ্যাশন ও অফারের সাথে যুক্ত থাকুন" /></div>
          </div>
          <div><label class="adm-label">লেখা</label><textarea v-model="form.content.description" rows="2" class="adm-input" placeholder="নতুন কালেকশন রিলিজ, বিশেষ ডিসকাউন্ট এবং সিজনাল ক্যাম্পেইনের আপডেট সবার আগে পেতে যুক্ত হোন।"></textarea></div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="adm-label">ইমেইলের ঘরে লেখা</label><input v-model="form.content.placeholder" class="adm-input" placeholder="আপনার ইমেইল লিখুন..." /></div>
            <div><label class="adm-label">বোতামের লেখা</label><input v-model="form.content.button_text" class="adm-input" placeholder="সাবস্ক্রাইব" /></div>
          </div>
          <div><label class="adm-label">নিচের ছোট লেখা</label><input v-model="form.content.disclaimer" class="adm-input" placeholder="আপনার ইমেইল কারো সাথে শেয়ার করা হয় না। শুধু দরকারি খবর আর অফার পাঠাই।" /></div>
          <router-link to="/admin/resources/newsletter-subscribers" class="hb-link"><Send :size="18" /> <span class="flex-1"><strong>সাবস্ক্রাইবারদের তালিকা দেখুন</strong><span class="block text-[12px] text-admin-muted">কারা ইমেইল দিয়েছেন — CSV ডাউনলোড করে অফার পাঠান</span></span> →</router-link>
        </template>

        <!-- ---------------------------------------------- anything else -->
        <template v-else>
          <div><label class="adm-label">শিরোনাম</label><input v-model="form.content.heading" class="adm-input" /></div>
          <div><label class="adm-label">লেখা</label><textarea v-model="form.content.description" rows="3" class="adm-input"></textarea></div>
        </template>

        <!-- common -->
        <ScheduleFields v-model:start="form.starts_at" v-model:end="form.ends_at" label="পুরো সেকশন কখন দেখাবে (যেমন ঈদ অফার)" />
        <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-admin-border">
          <label class="flex items-center gap-2.5 cursor-pointer">
            <input v-model="form.is_active" type="checkbox" class="hb-switch" />
            <span>সাইটে দেখান</span>
          </label>
          <div class="flex items-center gap-2">
            <span class="hidden md:inline text-[11.5px] text-admin-muted">ড্রাফটে থাকবে — প্রকাশ না করা পর্যন্ত ক্রেতারা দেখবে না</span>
            <button type="button" class="adm-btn" @click="closeEdit">বাতিল</button>
            <button type="submit" class="adm-btn adm-btn-primary" :disabled="saving"><Check :size="15" /> {{ saving ? 'সেভ হচ্ছে…' : 'ড্রাফটে সেভ করুন' }}</button>
          </div>
        </div>
      </form>
    </BaseModal>

    <PreviewPane ref="previewRef" :open="previewOpen" :has-draft="draftCount > 0" @close="previewOpen = false" />
    <RevisionsPanel :open="historyOpen" revision-key="homepage" title="হোমপেজের আগের ভার্সন" draft-flow @close="historyOpen = false" @restored="afterRestore" />
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, defineComponent, h } from 'vue';
import {
  ExternalLink, ArrowUp, ArrowDown, Pencil, Plus, Trash2, Check, Quote, Instagram, X, Eye, History, GripVertical,
  Image as ImageIcon, LayoutGrid, GalleryHorizontal, Sparkles, Newspaper, TrendingUp, Layers, BookOpen, Mail, Square, Send, Star,
} from 'lucide-vue-next';
import api from '../../api';
import BaseModal from '../../components/common/BaseModal.vue';
import MediaPicker from '../../components/admin/MediaPicker.vue';
import { useToastStore } from '../../stores/toast';
import { bnNumber } from '../../admin-nav';
import { HERO_DEFAULT_SLIDES } from '../../utils/homeDefaults';
import { useDragSort, moveInArray } from '../../composables/useDragSort';
import { scheduleStatus } from '../../utils/schedule';
import ScheduleFields from '../../components/admin/ui/ScheduleFields.vue';
import PreviewPane from '../../components/admin/ui/PreviewPane.vue';
import RevisionsPanel from '../../components/admin/ui/RevisionsPanel.vue';

const toast = useToastStore();

const TYPES = {
  hero: { name: 'হিরো স্লাইডার', desc: '৩টি স্লাইড: মডেলের ছবি, শিরোনাম আর একটা পণ্য', icon: ImageIcon },
  marquee: { name: 'চলমান লেখার ব্যান্ড', desc: 'কালো ব্যান্ডে ঘুরতে থাকা ছোট লেখা', icon: GalleryHorizontal },
  category_grid: { name: 'ক্যাটাগরি কার্ড', desc: '৪টি ক্যাটাগরি, পণ্যের ছবিসহ', icon: LayoutGrid },
  new_arrivals: { name: 'নতুন এসেছে', desc: 'সবচেয়ে নতুন ৮টি পণ্য, ক্যাটাগরি ফিল্টারসহ', icon: Sparkles },
  spotlight: { name: 'সপ্তাহের স্পটলাইট', desc: 'একটা পণ্য: রং, সাইজ ও কার্টে যোগ', icon: Star },
  brand_statement: { name: 'ব্র্যান্ডের কথা', desc: 'স্ক্রল করলে গাঢ় হতে থাকা বড় লেখা', icon: BookOpen },
  shop_the_look: { name: 'শপ দ্য লুক (The Art of Winter)', desc: '৪টি লুকের 3D রানওয়ে ও ২×২ প্রোডাক্ট গ্রিড', icon: Layers },
  best_sellers: { name: 'সর্বাধিক বিক্রিত', desc: 'আসল বিক্রি অনুযায়ী সেরা ৬টি', icon: TrendingUp },
  promise: { name: 'আমাদের প্রতিশ্রুতি', desc: 'কালো ব্যান্ডে ৪টি সংখ্যা', icon: Newspaper },
  newsletter: { name: 'নিউজলেটার', desc: 'ইমেইল সাবস্ক্রিপশন কার্ড', icon: Mail },
};
// older section types the storefront no longer renders; kept in the database, hidden here
const LEGACY = ['favourites_carousel', 'editorial', 'category_showcase', 'brand_story', 'testimonials', 'instagram_gallery'];
const meta = (s) => TYPES[s.type] || { name: s.title || s.type, desc: s.type, icon: Square };
const NEWSLETTER_BENEFITS = ['নতুন কালেকশন সবার আগে দেখুন', 'শুধু সাবস্ক্রাইবারদের জন্য বিশেষ ছাড়', 'উৎসব ও সিজনাল অফারের খবর'];
const STAT_DEFAULTS = [['১০০%', 'প্রিমিয়াম সুতি ও ফেব্রিক'], ['২৪/৭', 'সার্বক্ষণিক গ্রাহক সেবা'], ['৭ দিন', 'সহজ এক্সচেঞ্জ সুবিধা']];

// ------------------------------------------------------------------ list
const sections = ref([]);
const loading = ref(true);
const CHROME = ['announcement', 'header', 'footer'];   // site-wide, managed in সাইট কাস্টমাইজ
const pageSections = (list) => list.filter((s) => !CHROME.includes(s.type) && !LEGACY.includes(s.type));

const fetchSections = async () => {
  try {
    const res = await api.get('/admin/homepage-builder');
    sections.value = pageSections(res.data.data || []);
  } catch {
    toast.error('সেকশন লোড হয়নি');
  } finally {
    loading.value = false;
  }
};

/** A section as it will look after publishing (draft over live). */
const eff = (s) => ({ ...s, ...(s.draft || {}) });
const draftCount = computed(() => sections.value.filter((s) => s.draft).length);

// order changes go live straight away (they are easy to undo)
const reorderTo = async (from, to) => {
  const list = [...sections.value];
  const [x] = list.splice(from, 1);
  list.splice(to, 0, x);
  sections.value = list;
  try {
    const res = await api.post('/admin/homepage-builder/reorder', { order: list.map((s, i) => ({ id: s.id, display_order: i + 3 })) });
    sections.value = pageSections(res.data.data);
    previewRef.value?.reload();
  } catch {
    toast.error('ক্রম বদলানো যায়নি');
    fetchSections();
  }
};
const move = (index, dir) => reorderTo(index, index + dir);
const drag = useDragSort(reorderTo);

const toggleActive = async (section) => {
  const next = !eff(section).is_active;
  try {
    const res = await api.put(`/admin/homepage-builder/${section.id}`, { is_active: next, draft: true });
    Object.assign(section, res.data.data);
    toast.success(`${meta(section).name} ${next ? 'চালু' : 'বন্ধ'} করা হয়েছে — প্রকাশ করলে সাইটে বদলাবে`);
    previewRef.value?.reload();
  } catch {
    toast.error('বদলানো যায়নি');
  }
};

// ------------------------------------------------------------------ publish / discard / preview / history
const publishing = ref(false);
const previewOpen = ref(false);
const previewRef = ref(null);
const historyOpen = ref(false);

const publishAll = async () => {
  publishing.value = true;
  try {
    const res = await api.post('/admin/homepage-builder/publish');
    sections.value = pageSections(res.data.data);
    toast.success(`${bnNumber(res.data.published)}টি সেকশনের পরিবর্তন সাইটে প্রকাশ হয়েছে`);
    previewRef.value?.reload();
  } catch {
    toast.error('প্রকাশ করা যায়নি');
  } finally {
    publishing.value = false;
  }
};
const discardAll = async () => {
  if (!confirm('অপ্রকাশিত সব পরিবর্তন মুছে ফেলবেন? সাইটে এখন যা আছে সেটাই থাকবে।')) return;
  publishing.value = true;
  try {
    const res = await api.post('/admin/homepage-builder/discard');
    sections.value = pageSections(res.data.data);
    toast.success('ড্রাফট বাতিল হয়েছে');
    previewRef.value?.reload();
  } catch {
    toast.error('বাতিল করা যায়নি');
  } finally {
    publishing.value = false;
  }
};
const afterRestore = async () => {
  await fetchSections();
  previewOpen.value = true;
  previewRef.value?.reload();
};

// ------------------------------------------------------------------ editor
const editOpen = ref(false);
const editing = ref(null);
const saving = ref(false);
const slideError = ref('');
const form = reactive({ title: '', is_active: true, starts_at: null, ends_at: null, content: {} });
let snapshot = '';
let slideKey = 0;
const slideDrag = useDragSort((from, to) => moveInArray(form.content.slides, from, to));

const openEdit = (section) => {
  editing.value = section;
  slideError.value = '';
  // continue from the unpublished draft if there is one
  const s = eff(section);
  form.title = section.title;
  form.is_active = Boolean(s.is_active);
  form.starts_at = s.starts_at || null;
  form.ends_at = s.ends_at || null;
  const c = JSON.parse(JSON.stringify(s.content || {}));

  const fill = (list, n, blank) => Array.from({ length: n }, (_, i) => ({ ...blank, ...((Array.isArray(list) && list[i]) || {}) }));
  if (section.type === 'hero') {
    const saved = Array.isArray(c.slides) && c.slides.length ? c.slides : HERO_DEFAULT_SLIDES;
    c.slides = saved.slice(0, 3).map((s) => ({ ...HERO_BLANK, ...s, _k: ++slideKey }));
  }
  if (section.type === 'category_grid') {
    if (!Array.isArray(c.categories)) c.categories = [];
    c.cards = fill(c.cards, 4, { name: '', subline: '', tint: '', image: '', link: '' });
  }
  if (section.type === 'marquee') c.items_text = (c.items || []).join('\n');
  if (section.type === 'spotlight') {
    c.features = [0, 1, 2].map((i) => (c.features || [])[i] || '');
    if (!Array.isArray(c.colors)) c.colors = [];
  }
  if (section.type === 'shop_the_look') {
    const existingLooks = Array.isArray(c.looks) ? c.looks : [];
    c.looks = Array.from({ length: 4 }, (_, i) => {
      const src = existingLooks[i] || {};
      const slugs = Array.isArray(src.product_slugs) ? src.product_slugs : [];
      return {
        name: src.name || '',
        tag: src.tag || '',
        model_image: src.model_image || '',
        product_slugs: [slugs[0] || '', slugs[1] || '', slugs[2] || '', slugs[3] || ''],
      };
    });
  }
  if (section.type === 'promise') c.stats = fill(c.stats, 4, { number: '', suffix: '', label: '' });

  form.content = c;
  snapshot = JSON.stringify(form);
  if (section.type === 'category_grid') loadCategories();
  if (['hero', 'spotlight', 'shop_the_look'].includes(section.type)) loadProducts();
  editOpen.value = true;
};

const closeEdit = () => {
  if (JSON.stringify(form) !== snapshot && !confirm('সেভ না করা পরিবর্তন আছে। বাদ দেবেন?')) return;
  editOpen.value = false;
};

const HERO_BLANK = { tab: '', title: '', title_2: '', subtitle: '', cta: '', link: '', tint: '', image: '', model_image: '', product_slug: '', hotspot_x: null, hotspot_y: null };
const addSlide = () => form.content.slides.push({ ...HERO_BLANK, _k: ++slideKey });
const moveIn = (list, i, d) => {
  const [x] = list.splice(i, 1);
  list.splice(i + d, 0, x);
};

const save = async () => {
  const content = JSON.parse(JSON.stringify(form.content));
  const type = editing.value.type;
  if (type === 'hero') {
    if (content.slides.some((s) => !s.image && !s.model_image)) {
      slideError.value = 'প্রতিটা স্লাইডে একটা ছবি দিন — মডেলের কাট-আউট অথবা সাধারণ ছবি।';
      return;
    }
    content.slides = content.slides.map(({ _k, ...s }) => s);
  }
  if (type === 'marquee') {
    content.items = String(content.items_text || '').split('\n').map((t) => t.trim()).filter(Boolean);
    delete content.items_text;
  }
  if (type === 'spotlight') {
    content.features = content.features.filter((f) => String(f).trim());
    content.colors = content.colors.filter((o) => o.tint || o.image);
  }
  if (type === 'shop_the_look' && Array.isArray(content.looks)) {
    content.looks = content.looks.map((lk) => ({
      name: (lk.name || '').trim(),
      tag: (lk.tag || '').trim(),
      model_image: (lk.model_image || '').trim(),
      product_slugs: (lk.product_slugs || []).filter((s) => typeof s === 'string' && s.trim() !== ''),
    }));
  }
  if (type === 'promise') content.stats = content.stats.filter((s) => String(s.number).trim());
  saving.value = true;
  try {
    if (form.starts_at && form.ends_at && new Date(form.ends_at) <= new Date(form.starts_at)) {
      toast.error('শেষের সময় শুরুর সময়ের পরে হতে হবে');
      return;
    }
    await api.put(`/admin/homepage-builder/${editing.value.id}`, {
      draft: true, is_active: form.is_active, starts_at: form.starts_at, ends_at: form.ends_at, content,
    });
    toast.success(`${meta(editing.value).name} ড্রাফটে সেভ হয়েছে — প্রিভিউ দেখে প্রকাশ করুন`);
    previewRef.value?.reload();
    snapshot = JSON.stringify(form);
    editOpen.value = false;
    fetchSections();
  } catch (err) {
    toast.error(err.response?.data?.message || 'সেভ হয়নি');
  } finally {
    saving.value = false;
  }
};

// ------------------------------------------------------------------ products (hero, spotlight, look)
const allProducts = ref([]);
const loadProducts = async () => {
  if (allProducts.value.length) return;
  try {
    const res = await api.get('/admin/products', { params: { status: 'published', per_page: 100, sort_by: 'name', sort_direction: 'asc' } });
    allProducts.value = (res.data.data || []).map((p) => ({
      slug: p.slug,
      name: p.name,
      colors: [...new Map((p.variants || []).filter((v) => v.color).map((v) => [v.color.toLowerCase(), { name: v.color, code: v.color_code }])).values()],
    }));
  } catch { /* list stays empty */ }
};
/** colours of the spotlight product, for the per-colour image/tint overrides */
const spotColors = computed(() => allProducts.value.find((p) => p.slug === form.content.product_slug)?.colors || []);
const sameName = (a, b) => String(a).toLowerCase() === String(b).toLowerCase();
// one override row per colour of the chosen product (added outside render)
watch([spotColors, () => editing.value?.type], () => {
  if (editing.value?.type !== 'spotlight' || !Array.isArray(form.content.colors)) return;
  for (const c of spotColors.value) {
    if (!form.content.colors.some((o) => sameName(o.name, c.name))) form.content.colors.push({ name: c.name, tint: '', image: '' });
  }
});
const colorOverride = (name) => form.content.colors.find((o) => sameName(o.name, name)) || { name, tint: '', image: '' };

/** Published-product dropdown. */
const ProductSelect = defineComponent({
  props: { modelValue: { type: String, default: '' }, products: { type: Array, default: () => [] }, empty: { type: String, default: '— নিজে থেকে বাছাই —' } },
  emits: ['update:modelValue'],
  setup(props, { emit }) {
    return () => h('select', {
      class: 'adm-input',
      value: props.modelValue || '',
      onChange: (e) => emit('update:modelValue', e.target.value),
    }, [
      h('option', { value: '' }, props.products.length ? props.empty : 'পণ্য লোড হচ্ছে…'),
      ...props.products.map((p) => h('option', { key: p.slug, value: p.slug, selected: p.slug === props.modelValue }, p.name)),
    ]);
  },
});

// ------------------------------------------------------------------ categories
const allCategories = ref([]);
const loadCategories = async () => {
  if (allCategories.value.length) return;
  try {
    const res = await api.get('/public/categories');
    allCategories.value = (res.data.data || []).flatMap((p) => [
      { slug: p.slug, name: p.name, is_child: false },
      ...(p.children || []).map((c) => ({ slug: c.slug, name: c.name, is_child: true })),
    ]);
  } catch { /* list stays empty */ }
};

/** Ordered category chooser shared by the grid and the showcase. */
const CategoryPicker = defineComponent({
  props: { modelValue: { type: Array, default: () => [] }, all: { type: Array, default: () => [] }, max: { type: Number, default: 8 }, emptyText: String },
  emits: ['update:modelValue'],
  setup(props, { emit }) {
    const nameOf = (slug) => props.all.find((c) => c.slug === slug)?.name || slug;
    const set = (list) => emit('update:modelValue', list);
    const move = (i, d) => { const l = [...props.modelValue]; const [x] = l.splice(i, 1); l.splice(i + d, 0, x); set(l); };
    return () => h('div', { class: 'grid sm:grid-cols-2 gap-4' }, [
      h('div', [
        h('p', { class: 'adm-label' }, `দেখানো ক্যাটাগরি (ক্রম অনুযায়ী) — ${bnNumber(props.modelValue.length)}/${bnNumber(props.max)}`),
        props.modelValue.length
          ? h('ol', { class: 'rounded-xl border border-admin-border divide-y divide-admin-border' }, props.modelValue.map((slug, i) => h('li', { key: slug, class: 'flex items-center gap-2 px-3 py-2' }, [
            h('span', { class: 'w-5 text-admin-muted tabular-nums' }, bnNumber(i + 1) + '.'),
            h('span', { class: 'flex-1' }, nameOf(slug)),
            h('button', { type: 'button', class: 'hb-icon', disabled: i === 0, onClick: () => move(i, -1), 'aria-label': 'ওপরে' }, [h(ArrowUp, { size: 14 })]),
            h('button', { type: 'button', class: 'hb-icon', disabled: i === props.modelValue.length - 1, onClick: () => move(i, 1), 'aria-label': 'নিচে' }, [h(ArrowDown, { size: 14 })]),
            h('button', { type: 'button', class: 'hb-icon hover:!text-rose-600', onClick: () => set(props.modelValue.filter((s) => s !== slug)), 'aria-label': 'সরান' }, [h(X, { size: 14 })]),
          ])))
          : h('p', { class: 'p-3 rounded-xl border border-dashed border-admin-border text-[12.5px] text-admin-muted' }, props.emptyText),
      ]),
      h('div', [
        h('p', { class: 'adm-label' }, 'ক্যাটাগরি যোগ করুন'),
        h('div', { class: 'max-h-60 overflow-y-auto rounded-xl border border-admin-border divide-y divide-admin-border' },
          props.all.length
            ? props.all.filter((c) => !props.modelValue.includes(c.slug)).map((c) => h('button', {
              key: c.slug, type: 'button', disabled: props.modelValue.length >= props.max,
              class: ['w-full text-left px-3 py-2 hover:bg-admin-bg disabled:opacity-40', c.is_child && 'pl-7 text-admin-muted'],
              onClick: () => set([...props.modelValue, c.slug]),
            }, '+ ' + c.name))
            : [h('p', { class: 'p-3 text-[12.5px] text-admin-muted' }, 'ক্যাটাগরি লোড হচ্ছে…')]),
      ]),
    ]);
  },
});

onMounted(fetchSections);
</script>

<style scoped>
.hb-icon {
  width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px;
  color: var(--color-admin-muted); transition: background .15s, color .15s;
}
.hb-icon:hover:not(:disabled) { background: var(--color-admin-bg); color: var(--color-admin-text); }
.hb-icon:disabled { opacity: .3; cursor: not-allowed; }
.hb-switch {
  appearance: none; flex-shrink: 0; width: 34px; height: 20px; border-radius: 999px; background: #D5DCD8; position: relative; cursor: pointer; transition: background .15s;
}
.hb-switch::after {
  content: ''; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 999px; background: #fff;
  box-shadow: 0 1px 2px rgba(0, 0, 0, .2); transition: transform .15s;
}
.hb-switch:checked { background: var(--color-admin-accent); }
.hb-switch:checked::after { transform: translateX(14px); }
.hb-switch:focus-visible { outline: 2px solid var(--color-admin-accent); outline-offset: 2px; }
.hb-link {
  display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; background: #EEF6F1;
  border: 1px solid #CFE3D7; color: var(--color-admin-sidebar);
}
.hb-link:hover { background: #E3F1E9; }
</style>
