import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
});

// Interceptor request: sisipkan JWT token milik tab aktif ini (sessionStorage terisolasi per tab)
api.interceptors.request.use((config) => {
    const token = sessionStorage.getItem('wms_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
}, (error) => {
    return Promise.reject(error);
});

// Interceptor response: handle token expired (401) khusus untuk tab ini saja
api.interceptors.response.use((response) => {
    return response;
}, (error) => {
    const reqUrl = String(error.config?.url || '');
    if (error.response && error.response.status === 401 && !reqUrl.includes('/login')) {
        sessionStorage.removeItem('wms_token');
        sessionStorage.removeItem('wms_user');
        if (window.location.pathname !== '/login') {
            window.location.href = '/login?expired=1';
        }
    }
    return Promise.reject(error);
});

export default api;
