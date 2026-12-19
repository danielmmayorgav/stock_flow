import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, RequireAuth } from './auth';
import Store from './pages/public/Store';
import Login from './pages/admin/Login';
import AdminLayout from './pages/admin/AdminLayout';
import Dashboard from './pages/admin/Dashboard';
import Products from './pages/admin/Products';
import Inventory from './pages/admin/Inventory';
import Sales from './pages/admin/Sales';
import Cash from './pages/admin/Cash';
import Expenses from './pages/admin/Expenses';
import Reports from './pages/admin/Reports';
import Orders from './pages/admin/Orders';
import Settings from './pages/admin/Settings';

function App() {
    return (
        <BrowserRouter>
            <AuthProvider>
                <Routes>
                    <Route path="/" element={<Store />} />
                    <Route path="/admin/login" element={<Login />} />
                    <Route path="/admin" element={<RequireAuth><AdminLayout /></RequireAuth>}>
                        <Route index element={<Dashboard />} />
                        <Route path="productos" element={<Products />} />
                        <Route path="inventario" element={<Inventory />} />
                        <Route path="ventas" element={<Sales />} />
                        <Route path="caja" element={<Cash />} />
                        <Route path="egresos" element={<Expenses />} />
                        <Route path="informes" element={<Reports />} />
                        <Route path="pedidos" element={<Orders />} />
                        <Route path="configuracion" element={<Settings />} />
                    </Route>
                    <Route path="*" element={<Navigate to="/" replace />} />
                </Routes>
            </AuthProvider>
        </BrowserRouter>
    );
}

createRoot(document.getElementById('root')).render(<App />);
