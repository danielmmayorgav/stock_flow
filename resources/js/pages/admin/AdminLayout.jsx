import React, { useState } from 'react';
import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../../auth';

const links = [
    ['/admin', 'Resumen', true],
    ['/admin/ventas', 'Ventas'],
    ['/admin/caja', 'Caja diaria'],
    ['/admin/pedidos', 'Pedidos web'],
    ['/admin/productos', 'Productos'],
    ['/admin/inventario', 'Inventario'],
    ['/admin/egresos', 'Egresos'],
    ['/admin/informes', 'Informes mensuales'],
    ['/admin/configuracion', 'Configuración'],
];

export default function AdminLayout() {
    const { user, logout } = useAuth();
    const [open, setOpen] = useState(false);

    return (
        <div className="admin">
            <aside className={`sidebar ${open ? 'open' : ''}`}>
                <div className="brand">StockFlow</div>
                <nav onClick={() => setOpen(false)}>
                    {links.map(([to, label, end]) => (
                        <NavLink key={to} to={to} end={end}>{label}</NavLink>
                    ))}
                    <a href="/" target="_blank" rel="noreferrer">Ver tienda ↗</a>
                </nav>
                <div className="sidebar-foot">
                    <div className="muted">{user?.name}</div>
                    <button className="btn btn-ghost btn-sm" onClick={logout}>Cerrar sesión</button>
                </div>
            </aside>
            <div className="admin-main">
                <header className="topbar">
                    <button className="btn-icon menu-btn" onClick={() => setOpen(!open)} aria-label="Menú">☰</button>
                </header>
                <div className="content">
                    <Outlet />
                </div>
            </div>
        </div>
    );
}
