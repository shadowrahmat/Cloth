/*
 * The admin language choice on its own, so the header and login page can show
 * the switch without pulling the whole phrase book into the storefront bundle.
 * The translation layer (./index.js) loads only on /admin pages and listens for
 * the "admin-lang" event to re-translate the screen.
 */
import { ref } from 'vue';

const STORAGE_KEY = 'drawer_admin_lang';

function readLang() {
  try {
    return localStorage.getItem(STORAGE_KEY) === 'en' ? 'en' : 'bn';
  } catch {
    return 'bn';
  }
}

export const adminLang = ref(readLang());

/** Switch language; everything on screen updates immediately. */
export function setAdminLang(lang) {
  adminLang.value = lang === 'en' ? 'en' : 'bn';
  try {
    localStorage.setItem(STORAGE_KEY, adminLang.value);
  } catch {
    /* private mode: the choice just isn't remembered */
  }
  document.documentElement.lang = adminLang.value;
  window.dispatchEvent(new CustomEvent('admin-lang', { detail: adminLang.value }));
}
