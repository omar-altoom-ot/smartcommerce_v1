import api from './axios';

export async function draftTranslation(payload) {
    await api.get('/sanctum/csrf-cookie', { baseURL: '/' });
    return (await api.post('/admin/translations/draft', payload)).data;
}

export const getBootstrap = (signal) => api.get('/bootstrap', { signal }).then(({ data }) => data);
export const getHome = (signal) => api.get('/home', { signal }).then(({ data }) => data);
