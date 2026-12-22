<template>
  <div class="content-blocks space-y-6 text-[15px] leading-8 text-[#111111]/85 font-light">
    <template v-for="(b, i) in blocks" :key="b.id || i">
      <component :is="b.level === 3 ? 'h3' : 'h2'" v-if="b.type === 'heading'" :class="b.level === 3 ? 'pt-2 font-serif text-xl sm:text-2xl text-[#111111]' : 'pt-4 font-serif text-2xl sm:text-3xl text-[#111111]'">
        {{ b.text }}
      </component>

      <p v-else-if="b.type === 'paragraph'"><RichText :text="b.text" /></p>

      <component :is="b.style === 'number' ? 'ol' : 'ul'" v-else-if="b.type === 'list'" :class="['pl-6 space-y-1.5', b.style === 'number' ? 'list-decimal' : 'list-disc marker:text-[#C5A880]']">
        <li v-for="(item, j) in b.items" :key="j"><RichText :text="item" /></li>
      </component>

      <figure v-else-if="b.type === 'image' && safe(b.url)" :class="b.width === 'full' ? 'mx-[calc(50%-50vw)] w-screen' : b.width === 'wide' ? 'sm:-mx-16' : ''">
        <img :src="b.url" :alt="b.alt || ''" loading="lazy" class="w-full h-auto object-cover border border-[#D8CCBC]/30" />
        <figcaption v-if="b.caption" class="mt-2 text-center text-xs text-[#A89B8A]">{{ b.caption }}</figcaption>
      </figure>

      <div v-else-if="b.type === 'button' && safe(b.url)" :class="b.align === 'center' ? 'text-center' : ''">
        <component
          :is="isInternal(b.url) ? 'router-link' : 'a'"
          v-bind="isInternal(b.url) ? { to: b.url } : { href: b.url, target: external(b.url) ? '_blank' : undefined, rel: external(b.url) ? 'noopener' : undefined }"
          :class="[
            'inline-block px-8 py-3.5 text-xs uppercase tracking-[0.2em] font-semibold transition-colors',
            b.style === 'outline' ? 'border border-[#111111] text-[#111111] hover:bg-[#111111] hover:text-white' : 'bg-[#111111] text-white hover:bg-black',
          ]"
        >
          {{ b.label }}
        </component>
      </div>

      <blockquote v-else-if="b.type === 'quote'" class="border-l-2 border-[#C5A880] pl-5 py-1 font-serif text-xl italic text-[#111111]">
        <RichText :text="b.text" />
        <footer v-if="b.cite" class="mt-2 not-italic font-sans text-xs uppercase tracking-[0.15em] text-[#A89B8A]">— {{ b.cite }}</footer>
      </blockquote>

      <div v-else-if="b.type === 'faq'" class="divide-y divide-[#D8CCBC]/50 border-y border-[#D8CCBC]/50">
        <details v-for="(item, j) in b.items" :key="j" class="group py-4">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium text-[#111111]">
            {{ item.q }}
            <span class="text-[#A89B8A] transition-transform group-open:rotate-45 text-xl leading-none">+</span>
          </summary>
          <p class="mt-3 text-[#111111]/75"><RichText :text="item.a" /></p>
        </details>
      </div>

      <div v-else-if="b.type === 'video' && /^[A-Za-z0-9_-]{11}$/.test(b.youtube || '')" class="aspect-video w-full overflow-hidden bg-black">
        <iframe
          :src="`https://www.youtube-nocookie.com/embed/${b.youtube}`"
          title="YouTube video"
          class="w-full h-full"
          loading="lazy"
          allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
        ></iframe>
      </div>

      <hr v-else-if="b.type === 'divider'" class="border-[#D8CCBC]/60 my-2" />
    </template>
  </div>
</template>

<script setup>
/**
 * Renders CMS blocks (see app/Support/ContentBlocks.php) on the storefront and
 * in the admin preview. Everything is built from data — no v-html — and links
 * are checked again here, so stored content can never inject markup or script.
 */
import { h, defineComponent } from 'vue';
import { RouterLink } from 'vue-router';

defineProps({ blocks: { type: Array, default: () => [] } });

const SAFE = /^(https?:\/\/|\/(?!\/)|#|mailto:|tel:)/i;
const safe = (url) => typeof url === 'string' && SAFE.test(url.trim());
const isInternal = (url) => /^\/(?!\/)/.test(url);
const external = (url) => /^https?:\/\//i.test(url);

/** Paragraph text: **bold**, [label](url) links and line breaks, built as vnodes. */
const RichText = defineComponent({
  props: { text: { type: String, default: '' } },
  setup(props) {
    return () => {
      const out = [];
      const lines = (props.text || '').split('\n');
      lines.forEach((line, li) => {
        const re = /\*\*(.+?)\*\*|\[([^\]]+)\]\(([^)\s]+)\)/g;
        let last = 0;
        let m;
        while ((m = re.exec(line))) {
          if (m.index > last) out.push(line.slice(last, m.index));
          if (m[1] !== undefined) {
            out.push(h('strong', { class: 'font-semibold text-[#111111]' }, m[1]));
          } else if (safe(m[3])) {
            const cls = 'underline underline-offset-4 decoration-[#C5A880] hover:text-[#111111]';
            out.push(isInternal(m[3])
              ? h(RouterLink, { to: m[3], class: cls }, () => m[2])
              : h('a', { href: m[3], class: cls, ...(external(m[3]) ? { target: '_blank', rel: 'noopener' } : {}) }, m[2]));
          } else {
            out.push(m[2]);
          }
          last = m.index + m[0].length;
        }
        if (last < line.length) out.push(line.slice(last));
        if (li < lines.length - 1) out.push(h('br'));
      });
      return out;
    };
  },
});
</script>
