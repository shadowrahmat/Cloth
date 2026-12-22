/**
 * Winter Lookbook — "The Art of Winter" catalog data.
 * Structured to mirror a Laravel API payload so it can be swapped to an API response seamlessly.
 */
export const WINTER_LOOKBOOK = {
  section: {
    eyebrow: 'WINTER EDITORIAL — STUDIO',
    title: 'THE ART OF WINTER',
    subtitle: 'Timeless layers, refined textures, and effortless silhouettes.',
    ctaLabel: 'SHOP NOW',
    currency: 'Tk',
    stageBackground: 'linear-gradient(180deg, #F5F4F0 0%, #EAE9E5 78%, #E2E1DD 100%)',
  },
  categories: [
    {
      id: 'outerwear',
      name: 'Outerwear',
      folder: '/images/winter-lookbook/products/outerwear',
    },
    {
      id: 'bottoms',
      name: 'Bottoms',
      folder: '/images/winter-lookbook/products/bottoms',
    },
    {
      id: 'footwear',
      name: 'Footwear',
      folder: '/images/winter-lookbook/products/footwear',
    },
    {
      id: 'accessories',
      name: 'Accessories',
      folder: '/images/winter-lookbook/products/accessories',
    },
  ],
  looks: [
    {
      id: 'look-01',
      index: 1,
      name: 'Flannel Plaid Winter Layer',
      tag: 'Casual Layered',
      modelImage: '/images/winter-lookbook/models/look-01-flannel-plaid.webp',
      modelAlt:
        'Full-body model wearing brown plaid flannel winter jacket over charcoal hoodie, ash sweatpants, and cream sneakers',
      products: [
        {
          sku: 'BJ-3170',
          name: 'Flannel Plaid Brown Jacket',
          category: 'outerwear',
          price: 4760,
          originalPrice: 5950,
          image: '/images/winter-lookbook/products/outerwear/flannel-plaid-brown-jacket.webp',
        },
        {
          sku: 'SP-2971',
          name: 'Ash Relaxed Fleece Sweatpants',
          category: 'bottoms',
          price: 2280,
          originalPrice: 2850,
          image: '/images/winter-lookbook/products/bottoms/ash-relaxed-sweatpants.webp',
        },
        {
          sku: 'WT-00977',
          name: 'Rose Gold Skeleton Watch',
          category: 'accessories',
          price: 11960,
          originalPrice: 14950,
          image: '/images/winter-lookbook/products/accessories/rose-gold-skeleton-watch.webp',
        },
        {
          sku: 'SN-1042',
          name: 'Cream Navy Low Court Sneakers',
          category: 'footwear',
          price: 5352,
          originalPrice: 6690,
          image: '/images/winter-lookbook/products/footwear/cream-navy-low-sneakers.webp',
        },
      ],
    },
    {
      id: 'look-02',
      index: 2,
      name: 'Chocolate Puffer Bomber Fit',
      tag: 'Street Winter',
      modelImage: '/images/winter-lookbook/models/look-02-chocolate-bomber.webp',
      modelAlt:
        'Full-body model wearing dark chocolate quilted puffer bomber jacket, cream sweatpants, and dark brown sneakers',
      products: [
        {
          sku: 'BJ-3131',
          name: 'Chocolate Quilted Puffer Bomber',
          category: 'outerwear',
          price: 4760,
          originalPrice: 5950,
          image: '/images/winter-lookbook/products/outerwear/chocolate-puffer-bomber.webp',
        },
        {
          sku: 'SP-2988',
          name: 'Ash Relaxed Fleece Sweatpants',
          category: 'bottoms',
          price: 2520,
          originalPrice: 3150,
          image: '/images/winter-lookbook/products/bottoms/ash-relaxed-sweatpants.webp',
        },
        {
          sku: 'WT-00977',
          name: 'Rose Gold Skeleton Watch',
          category: 'accessories',
          price: 11960,
          originalPrice: 14950,
          image: '/images/winter-lookbook/products/accessories/rose-gold-skeleton-watch.webp',
        },
        {
          sku: 'SN-1042',
          name: 'Cream Navy Low Court Sneakers',
          category: 'footwear',
          price: 5352,
          originalPrice: 6690,
          image: '/images/winter-lookbook/products/footwear/cream-navy-low-sneakers.webp',
        },
      ],
    },
    {
      id: 'look-03',
      index: 3,
      name: 'Charcoal Hooded Overcoat Fit',
      tag: 'Smart Tailored',
      modelImage: '/images/winter-lookbook/models/look-03-charcoal-overcoat.webp',
      modelAlt:
        'Full-body model wearing charcoal gray wool hooded overcoat, black tailored trousers, and black Chelsea boots',
      products: [
        {
          sku: 'LC-3174',
          name: 'Charcoal Hooded Wool Overcoat',
          category: 'outerwear',
          price: 4360,
          originalPrice: 5450,
          image: '/images/winter-lookbook/products/outerwear/charcoal-hooded-overcoat.webp',
        },
        {
          sku: 'SP-2977',
          name: 'Ash Relaxed Fleece Sweatpants',
          category: 'bottoms',
          price: 2520,
          originalPrice: 3150,
          image: '/images/winter-lookbook/products/bottoms/ash-relaxed-sweatpants.webp',
        },
        {
          sku: 'WT-00977',
          name: 'Rose Gold Skeleton Watch',
          category: 'accessories',
          price: 11960,
          originalPrice: 14950,
          image: '/images/winter-lookbook/products/accessories/rose-gold-skeleton-watch.webp',
        },
        {
          sku: 'SN-1042',
          name: 'Cream Navy Low Court Sneakers',
          category: 'footwear',
          price: 5352,
          originalPrice: 6690,
          image: '/images/winter-lookbook/products/footwear/cream-navy-low-sneakers.webp',
        },
      ],
    },
    {
      id: 'look-04',
      index: 4,
      name: 'Olive Utility Bomber Fit',
      tag: 'Modern Utility',
      modelImage: '/images/winter-lookbook/models/look-04-olive-bomber.webp',
      modelAlt:
        'Full-body model wearing olive green utility puffer bomber jacket over cream knit sweater and off-white sweatpants',
      products: [
        {
          sku: 'BJ-3126',
          name: 'Olive Utility Puffer Bomber',
          category: 'outerwear',
          price: 4760,
          originalPrice: 5950,
          image: '/images/winter-lookbook/products/outerwear/olive-utility-bomber.webp',
        },
        {
          sku: 'SP-2984',
          name: 'Ash Relaxed Fleece Sweatpants',
          category: 'bottoms',
          price: 2120,
          originalPrice: 2650,
          image: '/images/winter-lookbook/products/bottoms/ash-relaxed-sweatpants.webp',
        },
        {
          sku: 'WT-00977',
          name: 'Rose Gold Skeleton Watch',
          category: 'accessories',
          price: 11960,
          originalPrice: 14950,
          image: '/images/winter-lookbook/products/accessories/rose-gold-skeleton-watch.webp',
        },
        {
          sku: 'SN-1042',
          name: 'Cream Navy Low Court Sneakers',
          category: 'footwear',
          price: 5352,
          originalPrice: 6690,
          image: '/images/winter-lookbook/products/footwear/cream-navy-low-sneakers.webp',
        },
      ],
    },
  ],
};

export default WINTER_LOOKBOOK;
