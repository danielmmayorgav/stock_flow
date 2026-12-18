import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('sf_token');
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
});

api.interceptors.response.use(
    (r) => r,
    (error) => {
        if (error.response?.status === 401 && window.location.pathname.startsWith('/admin') && !window.location.pathname.endsWith('/login')) {
            localStorage.removeItem('sf_token');
            window.location.href = '/admin/login';
        }
        return Promise.reject(error);
    },
);

/** Extrae un mensaje legible de un error de Laravel. */
export function errorMessage(error) {
    const data = error?.response?.data;
    if (data?.errors) return Object.values(data.errors).flat().join(' ');
    return data?.message || error?.message || 'Ocurrió un error inesperado.';
}

export default api;
