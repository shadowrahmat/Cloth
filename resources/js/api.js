import axios from 'axios';

// Get or generate high-entropy session ID for guest carts
let sessionId = localStorage.getItem('atelier_session_id');
if (!sessionId) {
    const randomPart = typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID().replace(/-/g, '')
        : Math.random().toString(36).substring(2, 15) + Date.now().toString(36);
    sessionId = 'sess_' + randomPart;
    localStorage.setItem('atelier_session_id', sessionId);
}

const api = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Session-ID': sessionId,
    },
});

// Admin preview frame: /?preview=TOKEN shows unpublished drafts. Kept in memory
// only (not storage), so it never leaks into a normal visit of the site.
export const previewToken = (() => {
    try {
        const t = new URLSearchParams(window.location.search).get('preview') || '';
        return /^[A-Za-z0-9]{40}$/.test(t) && !window.location.pathname.startsWith('/admin') ? t : '';
    } catch {
        return '';
    }
})();

// Request interceptor: inject Sanctum token if present
api.interceptors.request.use(
    (config) => {
        if (previewToken && !config.url?.startsWith('/admin')) {
            config.headers['X-Preview-Token'] = previewToken;
        }
        // Admin token has priority for /admin endpoints
        if (config.url?.startsWith('/admin')) {
            const adminToken = localStorage.getItem('atelier_admin_token');
            if (adminToken) {
                config.headers.Authorization = `Bearer ${adminToken}`;
            }
        } else {
            // Customer or general token
            const customerToken = localStorage.getItem('atelier_customer_token');
            if (customerToken) {
                config.headers.Authorization = `Bearer ${customerToken}`;
            }
        }
        return config;
    },
    (error) => Promise.reject(error)
);

// Response interceptor: handle 401s and format errors
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            if (error.config?.url?.startsWith('/admin')) {
                localStorage.removeItem('atelier_admin_token');
                localStorage.removeItem('atelier_admin_user');
                if (window.location.pathname.startsWith('/admin') && window.location.pathname !== '/admin/login') {
                    window.location.href = '/admin/login';
                }
            } else if (error.config?.url?.startsWith('/customer')) {
                localStorage.removeItem('atelier_customer_token');
                localStorage.removeItem('atelier_customer_user');
            }
        }
        return Promise.reject(error);
    }
);

export default api;
export { sessionId };
