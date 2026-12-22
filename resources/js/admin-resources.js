/**
 * Small admin lists that share one page (ResourceListPage) and edit in a side
 * panel. Server rules live in app/Support/ResourceRegistry.php.
 *
 * column types: text | mono | image | rating | boolean (switch in the list) |
 *               date | money | url
 * field types:  text | slug | email | url | number | date | datetime |
 *               textarea | longtext | rating | select | relation | media | boolean
 */
export const ADMIN_RESOURCES = {
  testimonials: {
    key: 'testimonials',
    label: 'গ্রাহকের মতামত',
    singular: 'মতামত',
    description: 'হোমপেজের “গ্রাহকের মতামত” সেকশনে দেখায় — চালু আর “হোমপেজে দেখান” টিক দেওয়াগুলো, ক্রম অনুযায়ী।',
    endpoint: '/admin/resources/testimonials',
    titleKey: 'customer_name',
    defaultSort: 'display_order',
    columns: [
      { key: 'customer_image', label: 'ছবি', type: 'image' },
      { key: 'customer_name', label: 'গ্রাহক', sortable: true, sub: 'product_purchased' },
      { key: 'review', label: 'মতামত', type: 'excerpt' },
      { key: 'rating', label: 'রেটিং', type: 'rating', sortable: true },
      { key: 'display_order', label: 'ক্রম', sortable: true },
      { key: 'is_featured', label: 'হোমপেজে', type: 'boolean' },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'customer_name', label: 'গ্রাহকের নাম', type: 'text', required: true, colSpan: 6 },
      { name: 'rating', label: 'রেটিং', type: 'rating', defaultValue: 5, colSpan: 6 },
      { name: 'review', label: 'মতামত', type: 'textarea', required: true, placeholder: 'গ্রাহক যা বলেছেন', colSpan: 12 },
      { name: 'product_purchased', label: 'কোন পণ্য কিনেছেন', type: 'text', placeholder: 'যেমন: প্রিমিয়াম কটন পাঞ্জাবি', colSpan: 6 },
      { name: 'display_order', label: 'ক্রম', type: 'number', defaultValue: 0, help: 'ছোট সংখ্যা আগে দেখায়', colSpan: 6 },
      { name: 'customer_image', label: 'গ্রাহকের ছবি', type: 'media', help: 'খালি রাখলে নামের প্রথম অক্ষর দেখাবে', colSpan: 12 },
      { name: 'is_featured', label: 'হোমপেজে দেখান', type: 'boolean', defaultValue: true, colSpan: 6 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 6 },
    ],
  },

  'social-gallery-items': {
    key: 'social-gallery-items',
    label: 'ইনস্টাগ্রাম ছবি',
    singular: 'ছবি',
    description: 'হোমপেজের ইনস্টাগ্রাম সেকশনে প্রথম ৬টি চালু ছবি দেখায়। ছবিতে ক্লিক করলে “লিংক” ঘরের ঠিকানায় যাবে।',
    endpoint: '/admin/resources/social-gallery-items',
    titleKey: 'title',
    defaultSort: 'display_order',
    columns: [
      { key: 'image', label: 'ছবি', type: 'image' },
      { key: 'title', label: 'ক্যাপশন', sub: 'instagram_handle' },
      { key: 'link_url', label: 'লিংক', type: 'url' },
      { key: 'display_order', label: 'ক্রম', sortable: true },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'image', label: 'ছবি', type: 'media', required: true, colSpan: 12 },
      { name: 'title', label: 'ক্যাপশন', type: 'text', colSpan: 6 },
      { name: 'instagram_handle', label: 'ইনস্টাগ্রাম হ্যান্ডেল', type: 'text', placeholder: '@drawerclothing', colSpan: 6 },
      { name: 'link_url', label: 'ক্লিক করলে যে লিংকে যাবে', type: 'url', placeholder: 'https://instagram.com/p/…', colSpan: 12 },
      { name: 'display_order', label: 'ক্রম', type: 'number', defaultValue: 0, help: 'ছোট সংখ্যা আগে দেখায়', colSpan: 6 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 6 },
    ],
  },

  'newsletter-subscribers': {
    key: 'newsletter-subscribers',
    label: 'নিউজলেটার',
    singular: 'সাবস্ক্রাইবার',
    description: 'হোমপেজের নিউজলেটার বক্সে যারা ইমেইল দিয়েছেন। “CSV ডাউনলোড” করে Mailchimp বা অন্য ইমেইল সার্ভিসে তুলে অফার পাঠাতে পারেন। বন্ধ করা ঠিকানায় কিছু পাঠাবেন না।',
    endpoint: '/admin/resources/newsletter-subscribers',
    exportUrl: '/admin/newsletter-subscribers/export',
    searchPlaceholder: 'ইমেইল দিয়ে খুঁজুন…',
    titleKey: 'email',
    columns: [
      { key: 'email', label: 'ইমেইল', sortable: true },
      { key: 'subscribed_at', label: 'যুক্ত হয়েছেন', sortable: true, type: 'date' },
      { key: 'is_active', label: 'ইমেইল পাবেন', type: 'boolean' },
    ],
    fields: [
      { name: 'email', label: 'ইমেইল', type: 'email', required: true, colSpan: 12 },
      { name: 'is_active', label: 'চালু (ইমেইল পাবেন)', type: 'boolean', defaultValue: true, colSpan: 12 },
    ],
  },

  collections: {
    key: 'collections',
    label: 'কালেকশন',
    singular: 'কালেকশন',
    description: 'ঈদ কালেকশন, সামার কালেকশনের মতো পণ্যের দল। সাইটে “কালেকশন” পেজে দেখায়।',
    endpoint: '/admin/resources/collections',
    titleKey: 'title',
    defaultSort: 'display_order',
    columns: [
      { key: 'banner_image', label: 'ব্যানার', type: 'image' },
      { key: 'title', label: 'নাম', sortable: true, sub: 'slug' },
      { key: 'display_order', label: 'ক্রম', sortable: true },
      { key: 'is_featured', label: 'হোমপেজে', type: 'boolean' },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'title', label: 'কালেকশনের নাম', type: 'text', required: true, colSpan: 6 },
      { name: 'slug', label: 'লিংক', type: 'slug', source: 'title', placeholder: 'eid-collection', help: 'শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর -', colSpan: 6 },
      { name: 'description', label: 'বিবরণ', type: 'textarea', colSpan: 12 },
      { name: 'banner_image', label: 'বড় ব্যানার (কম্পিউটার)', type: 'media', colSpan: 12 },
      { name: 'mobile_banner', label: 'মোবাইলের ব্যানার', type: 'media', colSpan: 12 },
      { name: 'display_order', label: 'ক্রম', type: 'number', defaultValue: 0, colSpan: 4 },
      { name: 'is_featured', label: 'হোমপেজে', type: 'boolean', defaultValue: true, colSpan: 4 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 4 },
      { name: 'seo_title', label: 'গুগলে শিরোনাম', type: 'text', colSpan: 12 },
      { name: 'seo_description', label: 'গুগলে ছোট বিবরণ', type: 'textarea', colSpan: 12 },
    ],
  },

  brands: {
    key: 'brands',
    label: 'ব্র্যান্ড',
    singular: 'ব্র্যান্ড',
    description: 'পণ্যের ব্র্যান্ড। পণ্য এডিট করার সময় ব্র্যান্ড বাছাই করা যায়।',
    endpoint: '/admin/resources/brands',
    titleKey: 'name',
    columns: [
      { key: 'logo', label: 'লোগো', type: 'image' },
      { key: 'name', label: 'নাম', sortable: true, sub: 'slug' },
      { key: 'website', label: 'ওয়েবসাইট', type: 'url' },
      { key: 'is_featured', label: 'ফিচার্ড', type: 'boolean' },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'name', label: 'ব্র্যান্ডের নাম', type: 'text', required: true, colSpan: 6 },
      { name: 'slug', label: 'লিংক', type: 'slug', source: 'name', colSpan: 6 },
      { name: 'logo', label: 'লোগো', type: 'media', colSpan: 12 },
      { name: 'website', label: 'ওয়েবসাইট', type: 'url', placeholder: 'https://', colSpan: 12 },
      { name: 'description', label: 'বিবরণ', type: 'textarea', colSpan: 12 },
      { name: 'is_featured', label: 'ফিচার্ড', type: 'boolean', defaultValue: false, colSpan: 6 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 6 },
    ],
  },

  'shipping-methods': {
    key: 'shipping-methods',
    label: 'ডেলিভারি পদ্ধতি',
    singular: 'ডেলিভারি পদ্ধতি',
    description: 'সাধারণত “ডেলিভারি চার্জ” পেজ থেকেই বদলান। নতুন এলাকা যোগ করতে এখানে আসুন।',
    endpoint: '/admin/resources/shipping-methods',
    titleKey: 'name',
    defaultSort: 'rate',
    columns: [
      { key: 'name', label: 'এলাকা', sortable: true, sub: 'code' },
      { key: 'rate', label: 'চার্জ', type: 'money', sortable: true },
      { key: 'free_threshold', label: 'ফ্রি, এর বেশি অর্ডারে', type: 'money' },
      { key: 'estimated_delivery', label: 'সময়' },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'name', label: 'এলাকার নাম (গ্রাহক যা দেখবে)', type: 'text', required: true, placeholder: 'যেমন: ঢাকার ভেতরে', colSpan: 6 },
      { name: 'code', label: 'কোড', type: 'text', required: true, placeholder: 'inside_dhaka', help: 'ইংরেজিতে, একবার দিলে আর বদলাবেন না', colSpan: 6 },
      { name: 'rate', label: 'ডেলিভারি চার্জ (৳)', type: 'number', required: true, min: 0, colSpan: 4 },
      { name: 'free_threshold', label: 'ফ্রি ডেলিভারি, এর বেশি অর্ডারে (৳)', type: 'number', min: 0, colSpan: 4 },
      { name: 'estimated_delivery', label: 'ডেলিভারির সময়', type: 'text', placeholder: '১–২ দিন', colSpan: 4 },
      { name: 'description', label: 'বিবরণ', type: 'textarea', colSpan: 12 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 12 },
    ],
  },

  'blog-categories': {
    key: 'blog-categories',
    label: 'ব্লগের ক্যাটাগরি',
    singular: 'ক্যাটাগরি',
    endpoint: '/admin/resources/blog-categories',
    titleKey: 'name',
    columns: [
      { key: 'name', label: 'নাম', sortable: true, sub: 'slug' },
      { key: 'is_active', label: 'চালু', type: 'boolean' },
    ],
    fields: [
      { name: 'name', label: 'নাম', type: 'text', required: true, colSpan: 6 },
      { name: 'slug', label: 'লিংক', type: 'slug', source: 'name', colSpan: 6 },
      { name: 'is_active', label: 'চালু', type: 'boolean', defaultValue: true, colSpan: 12 },
    ],
  },
};

/** Lists that have their own dedicated admin page now. */
export const RESOURCE_REDIRECTS = {
  categories: '/admin/categories',
  coupons: '/admin/coupons',
  pages: '/admin/content',
  'contact-messages': '/admin/messages',
  returns: '/admin/returns',
  shipments: '/admin/logistics',
  'blog-posts': '/admin/blog',
};

export const getResourceConfig = (resourceKey) => ADMIN_RESOURCES[resourceKey] || null;
