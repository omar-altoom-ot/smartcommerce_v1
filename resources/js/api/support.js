import api from './axios';

export async function poll(path, after, signal) {
    return (await api.get(path, { params: { after }, signal })).data;
}

export async function send(path, body) {
    await api.get('/sanctum/csrf-cookie', { baseURL: '/' });
    await api.post(path, { body });
}
