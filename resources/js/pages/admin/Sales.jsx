import React, { useEffect, useMemo, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Stat } from '../../components/ui';
import { money, PAYMENT_METHODS, today } from '../../utils';

export default function Sales() {
    const [date, setDate] = useState(today());
    const [products, setProducts] = useState([]);
    const [data, setData] = useState({ sales: [], summary: {} });

    const loadProducts = () => api.get('/products').then((r) => setProducts(r.data));
    const loadSales = () => api.get('/sales', { params: { from: date, to: date } }).then((r) => setData(r.data));

    useEffect(() => { loadProducts(); }, []);
    useEffect(() => { loadSales(); }, [date]);

    const voidSale = async (s) => {
        if (!confirm(`¿Anular la venta #${s.id}? El stock volverá al inventario.`)) return;
        await api.post(`/sales/${s.id}/void`);
        loadSales();
        loadProducts();
    };

    // Resumen por producto del día
    const byProduct = useMemo(() => {
        const map = {};
        data.sales.filter((s) => !s.voided).forEach((s) => s.items.forEach((i) => {
            map[i.product_name] ??= { qty: 0, total: 0 };
            map[i.product_name].qty += i.quantity;
            map[i.product_name].total += i.subtotal;
        }));
        return Object.entries(map).sort((a, b) => b[1].qty - a[1].qty);
    }, [data]);

    return (
        <>
            <div className="page-head">
                <h1>Ventas diarias</h1>
                <input className="input input-date" type="date" value={date} onChange={(e) => setDate(e.target.value)} />
            </div>

            <div className="grid-2 grid-wide-right">
                <NewSale date={date} products={products} onSaved={() => { loadSales(); loadProducts(); }} />

                <div>
                    <div className="stats">
                        <Stat label="Total vendido" value={money(data.summary.total)} />
                        <Stat label="Ventas" value={data.summary.count || 0} />
                        <Stat label="Unidades" value={data.summary.items || 0} />
                    </div>

                    <section className="card no-pad">
                        <div className="card-head pad"><h3>Vendido por producto</h3></div>
                        {byProduct.length === 0 ? <Empty>No hay ventas registradas en esta fecha.</Empty> : (
                            <table className="table">
                                <thead><tr><th>Producto</th><th className="num">Cantidad</th><th className="num">Total</th></tr></thead>
                                <tbody>
                                    {byProduct.map(([name, v]) => (
                                        <tr key={name}><td>{name}</td><td className="num">{v.qty}</td><td className="num">{money(v.total)}</td></tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </section>

                    <section className="card no-pad">
                        <div className="card-head pad"><h3>Detalle de ventas</h3></div>
                        {data.sales.length === 0 ? <Empty>Sin ventas.</Empty> : (
                            <table className="table">
                                <thead><tr><th>#</th><th>Productos</th><th>Pago</th><th className="num">Total</th><th></th></tr></thead>
                                <tbody>
                                    {data.sales.map((s) => (
                                        <tr key={s.id} className={s.voided ? 'voided' : ''}>
                                            <td>{s.id}</td>
                                            <td>
                                                {s.items.map((i) => `${i.quantity}× ${i.product_name}`).join(', ')}
                                                {s.customer_name && <div className="muted small">{s.customer_name}</div>}
                                                {s.notes && <div className="muted small">{s.notes}</div>}
                                            </td>
                                            <td>{PAYMENT_METHODS[s.payment_method]}</td>
                                            <td className="num">{money(s.total)}</td>
                                            <td>{s.voided ? <span className="pill pill-muted">Anulada</span> : (
                                                <button className="btn btn-sm btn-danger-ghost" onClick={() => voidSale(s)}>Anular</button>
                                            )}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

function NewSale({ date, products, onSaved }) {
    const [lines, setLines] = useState([]);
    const [productId, setProductId] = useState('');
    const [qty, setQty] = useState(1);
    const [payment, setPayment] = useState('efectivo');
    const [customer, setCustomer] = useState('');
    const [error, setError] = useState('');
    const [ok, setOk] = useState('');
    const [busy, setBusy] = useState(false);

    const available = products.filter((p) => p.stock > 0);
    const total = lines.reduce((s, l) => s + l.quantity * l.unit_price, 0);

    const addLine = (e) => {
        e.preventDefault();
        const p = products.find((x) => String(x.id) === String(productId));
        if (!p || qty < 1) return;
        setLines((ls) => {
            const existing = ls.find((l) => l.product_id === p.id);
            if (existing) return ls.map((l) => (l.product_id === p.id ? { ...l, quantity: l.quantity + Number(qty) } : l));
            return [...ls, { product_id: p.id, name: p.name, quantity: Number(qty), unit_price: p.price, stock: p.stock }];
        });
        setProductId('');
        setQty(1);
        setOk('');
    };

    const updateLine = (i, k, v) => setLines((ls) => ls.map((l, j) => (j === i ? { ...l, [k]: Number(v) } : l)));

    const save = async () => {
        setBusy(true);
        setError('');
        try {
            const { data } = await api.post('/sales', {
                date,
                payment_method: payment,
                customer_name: customer || null,
                items: lines.map(({ product_id, quantity, unit_price }) => ({ product_id, quantity, unit_price })),
            });
            setLines([]);
            setCustomer('');
            setOk(`Venta #${data.id} registrada por ${money(data.total)}.`);
            onSaved();
        } catch (err) {
            setError(errorMessage(err));
        }
        setBusy(false);
    };

    return (
        <section className="card sticky">
            <h3>Registrar venta</h3>
            <Alert>{error}</Alert>
            <Alert type="success">{ok}</Alert>
            <form className="inline-form" onSubmit={addLine}>
                <select className="input" value={productId} onChange={(e) => setProductId(e.target.value)} required>
                    <option value="">Producto…</option>
                    {available.map((p) => <option key={p.id} value={p.id}>{p.name} — {money(p.price)} ({p.stock})</option>)}
                </select>
                <input className="input input-qty" type="number" min="1" value={qty} onChange={(e) => setQty(e.target.value)} />
                <button className="btn">Añadir</button>
            </form>

            {lines.length > 0 && (
                <table className="table table-tight">
                    <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th className="num">Subtotal</th><th></th></tr></thead>
                    <tbody>
                        {lines.map((l, i) => (
                            <tr key={l.product_id}>
                                <td>{l.name}{l.quantity > l.stock && <div className="tone-bad small">Solo hay {l.stock}</div>}</td>
                                <td><input className="input input-qty" type="number" min="1" value={l.quantity} onChange={(e) => updateLine(i, 'quantity', e.target.value)} /></td>
                                <td><input className="input input-price" type="number" min="0" step="any" value={l.unit_price} onChange={(e) => updateLine(i, 'unit_price', e.target.value)} /></td>
                                <td className="num">{money(l.quantity * l.unit_price)}</td>
                                <td><button className="btn-icon" onClick={() => setLines(lines.filter((_, j) => j !== i))} aria-label="Quitar">✕</button></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}

            <div className="row">
                <Field label="Medio de pago">
                    <select className="input" value={payment} onChange={(e) => setPayment(e.target.value)}>
                        {Object.entries(PAYMENT_METHODS).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                    </select>
                </Field>
                <Field label="Cliente (opcional)"><input className="input" value={customer} onChange={(e) => setCustomer(e.target.value)} /></Field>
            </div>
            <div className="cart-total"><span>Total</span><strong>{money(total)}</strong></div>
            <button className="btn btn-primary btn-block" disabled={!lines.length || busy} onClick={save}>
                {busy ? 'Guardando…' : 'Registrar venta'}
            </button>
        </section>
    );
}
