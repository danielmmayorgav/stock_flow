import React, { createContext, useContext, useEffect, useState } from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import api from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(!!localStorage.getItem('sf_token'));

    useEffect(() => {
        if (!localStorage.getItem('sf_token')) return;
        api.get('/me')
            .then((r) => setUser(r.data))
            .catch(() => localStorage.removeItem('sf_token'))
            .finally(() => setLoading(false));
    }, []);

    const login = async (email, password) => {
        const { data } = await api.post('/login', { email, password });
        localStorage.setItem('sf_token', data.token);
        setUser(data.user);
    };

    const logout = async () => {
        try { await api.post('/logout'); } catch { /* token ya inválido */ }
        localStorage.removeItem('sf_token');
        setUser(null);
    };

    return <AuthContext.Provider value={{ user, loading, login, logout }}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);

export function RequireAuth({ children }) {
    const { user, loading } = useAuth();
    const location = useLocation();
    if (loading) return <div className="center-screen">Cargando…</div>;
    if (!user) return <Navigate to="/admin/login" state={{ from: location }} replace />;
    return children;
}
