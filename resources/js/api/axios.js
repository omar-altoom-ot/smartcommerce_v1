import axios from 'axios';

const api = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.request.use((config) => {
    config.headers['Accept-Language'] = document.documentElement.lang === 'ar' ? 'ar' : 'en';
    return config;
});

export default api;
