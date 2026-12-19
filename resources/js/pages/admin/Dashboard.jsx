import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../../api';
import { BarChart, Empty, Stat } from '../../components/ui';
import { fmtDate, money } from '../../utils';

const DAYS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];

export default function Dashboard() {
    const [d, setD] = useState(null);

    useEffect(() => {
        api.get('/dashboard').then((r) => setD(r.data));
    }, []);

    if (!d) return <p>Cargando…</p>;

    return (
        <>
            <div className="page-head">
                <h1>Resumen</h1>
                <Link to="/admin/ventas" className="btn btn-primary">+ Registrar venta</Link>
            </div>

            <div className="stats">
                <Stat label="Vendido hoy" value={money(d.today.sales_total)} hint={`${d.today.sales_count} venta(s)`} />
                <Stat label="Egresos hoy" value={money(d.today.expenses_total)} />
                <Stat label="Ventas del mes" value={money(d.month.sales_total)} />
                <Stat label="Ganancia del mes (ventas − egresos)" value={money(d.month.profit)} tone={d.month.profit >= 0 ? 'good' : 'bad'} />
            </div>

            <div className="grid-2">
                <section className="card">
                    <h3>Ventas de los últimos 7 días</h3>
                    <BarChart
                        data={d.last7.map((x) => {
                            const dt = new Date(x.date + 'T00:00:00');
                            return { key: x.date, value: x.total, label: fmtDate(x.date), short: DAYS[dt.getDay()] };
                        })}
                    />
                </section>

                <section className="card">
                    <h3>Más vendidos hoy</h3>
                    {d.today.top_products.length === 0 ? (
                        <Empty>Aún no hay ventas hoy.</Empty>
                    ) : (
                        <table className="table">
                            <thead><tr><th>Producto</th><th className="num">Cant.</th><th className="num">Total</th></tr></thead>
                            <tbody>
                                {d.today.top_products.map((p) => (
                                    <tr key={p.name}><td>{p.name}</td><td className="num">{p.quantity}</td><td className="num">{money(p.revenue)}</td></tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                <section className="card">
                    <div className="card-head">
                        <h3>Stock bajo</h3>
                        <Link to="/admin/inventario" className="link">Ir a inventario</Link>
                    </div>
                    {d.inventory.low_stock.length === 0 ? (
                        <Empty>Todo el inventario está por encima del mínimo.</Empty>
                    ) : (
                        <table className="table">
                            <thead><tr><th>Producto</th><th className="num">Stock</th><th className="num">Mínimo</th></tr></thead>
                            <tbody>
                                {d.inventory.low_stock.map((p) => (
                                    <tr key={p.id}><td>{p.name}</td><td className="num"><span className="pill pill-warn">⚠ {p.stock}</span></td><td className="num">{p.min_stock}</td></tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                <section className="card">
                    <h3>Inventario</h3>
                    <div className="stats stats-compact">
                        <Stat label="Productos" value={d.inventory.products} hint={`${d.inventory.active} activos en tienda`} />
                        <Stat label="Valor del inventario (costo)" value={money(d.inventory.value)} />
                        <Stat label="Pedidos web pendientes" value={d.pending_orders} hint={<Link to="/admin/pedidos" className="link">Ver pedidos</Link>} />
                    </div>
                </section>
            </div>
        </>
    );
}
