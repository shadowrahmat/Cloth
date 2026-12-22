// Shared pieces for the homepage sections: scroll reveal, add-to-cart, tints, numbers.
import { reactive } from 'vue';
import { useCartStore } from '../../../stores/cart';
import { useWishlistStore } from '../../../stores/wishlist';
import { useToastStore } from '../../../stores/toast';
import { bnNumber, taka } from '../../../utils/bn';

export { bnNumber, taka };

export const reduceMotion = () => typeof window !== 'undefined' && !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
const scrollDriven = () => typeof CSS !== 'undefined' && CSS.supports?.('animation-timeline: view()');

/** Neutral tints from the site palette, used when the admin has not set one. */
export const TINTS = ['#EFEBE4', '#EAE5DC', '#F2EEE7', '#E5DED3'];
/** A soft background from a colour code (e.g. a variant colour), mixed into the site's cream. */
export const tintOf = (code, i = 0) => (code ? `color-mix(in srgb, ${code} 22%, #F7F5F0)` : TINTS[i % TINTS.length]);

/** ০১, ০২ … */
export const pad2 = (n) => bnNumber(String(n).padStart(2, '0'));
/** "১,২৯০" or "1290" → 1290 */
export const parseNum = (v) => Number(String(v ?? '').replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/[^\d.]/g, '')) || 0;

/**
 * v-hm-reveal / v-hm-reveal="{ i: 2, zoom: true }"
 * Uses CSS scroll-driven animation when the browser has it (see home.css).
 * Otherwise hides the element only once JS and IntersectionObserver are known
 * to work, and shows it when it enters the screen. Content is never left hidden.
 */
let io = null;
const observer = () => {
  if (io || typeof IntersectionObserver === 'undefined') return io;
  io = new IntersectionObserver((entries) => {
    for (const e of entries) {
      if (e.isIntersecting) {
        e.target.classList.add('hm-in');
        io.unobserve(e.target);
      }
    }
  }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });
  return io;
};
export const vHmReveal = {
  mounted(el, { value }) {
    const o = value || {};
    el.classList.add('hm-r');
    if (o.zoom) el.classList.add('hm-rz');
    el.style.setProperty('--i', String(Math.min(o.i || 0, 6)));
    if (reduceMotion() || scrollDriven()) return;
    const obs = observer();
    if (!obs) return;
    el.classList.add('hm-pending');
    obs.observe(el);
  },
  unmounted(el) { io?.unobserve(el); },
};

/** The first in-stock variant matching size/colour, or null. */
export const pickVariant = (product, { size, color } = {}) => (product?.variants || [])
  .find((v) => v.stock > 0 && (!size || v.size === size) && (!color || (v.color || '') === (color || ''))) || null;

export const isInCart = (cart, id) => cart.items.some((i) => Number(i.product_id) === Number(id));

/** Add-to-cart with a short "added" state per product, using the site's cart and toast. */
export function useHomeCart() {
  const cart = useCartStore();
  const toast = useToastStore();
  const wishlist = useWishlistStore();
  const added = reactive({});
  const busy = reactive({});

  const add = async (product, variant, { silent = false } = {}) => {
    const hasVariants = (product.variants || []).length > 0;
    const v = variant === undefined ? pickVariant(product) : variant;
    if ((hasVariants && !v) || (!hasVariants && product.in_stock === false)) {
      if (!silent) toast.error(`${product.name} — স্টক শেষ`);
      return false;
    }
    busy[product.id] = true;
    try {
      await cart.addToCart(product.id, v?.id ?? null, 1, v?.color || null, v?.size || null, { openDrawer: false });
      added[product.id] = true;
      setTimeout(() => { added[product.id] = false; }, 2600);
      if (!silent) toast.success(`${product.name} কার্টে যোগ হয়েছে`);
      return true;
    } catch (e) {
      if (!silent) toast.error(e.response?.data?.message || 'কার্টে যোগ করা যায়নি');
      return false;
    } finally {
      busy[product.id] = false;
    }
  };

  const wished = (p) => wishlist.isInWishlist(p.id);
  // the wishlist page reads featured_image, so pass the card in that shape
  const toggleWish = async (p) => {
    const was = wished(p);
    const res = await wishlist.toggleWishlist({ ...p, featured_image: p.image });
    if (res) toast.success(was ? 'উইশলিস্ট থেকে সরানো হয়েছে' : 'উইশলিস্টে রাখা হয়েছে');
  };

  return { cart, added, busy, add, wished, toggleWish, inCart: (id) => isInCart(cart, id), toast };
}
