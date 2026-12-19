import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Modal } from '../../components/ui';
import { fmtDate, money, today } from '../../utils';

const TYPES = {
    entrada: 'Entrada (compra)',
    salida: 'Salida (merma / daño)',
    ajuste: 'Ajuste (conteo físico)',
    venta: 'Venta',
    anulacion: 'Anulación de venta',
};

export default function Inventory() {
    const [products, setProducts] = useState([]);
    const [movements, setMovements] = useState({ data: [] });
    const [filters, setFilters] = useState({ product_id: '', type: '', page: 1 });
    const [form, setForm] = useState(null);

    const loadProducts = () => api.get('/products').then((r) => setProducts(r.data));
    const loadMovements = () => api.get('/inventory/movements', { params: filters }).then((r) => setMovements(r.data));

    useEffect(() => { loadProducts(); }, []);
    useEffect(() => { loadMovements(); }, [filters]);

    const value = products.reduce((s, p) => s + p.stock * p.cost, 0);
    const units = products.reduce((s, p) => s + p.stock, 0);

    return (
        <>
            <div className="page-head">
                <h1>Inventario</h1>
                <button className="btn btn-primary" onClick={() => setForm({})}>+ Registrar movimiento</button>
            </div>

            <div className="grid-2 grid-wide-left">
                <section className="card no-pad">
                    <div className="card-head pad"><h3>Existencias</h3><span className="muted">{units} unidades · {money(value)} a costo</span></div>
                    <table className="table">
                        <thead><tr><th>Producto</th><th className="num">Stock</th><th className="num">Mín.</th><th className="num">Valor</th><th></th></tr></thead>
                        <tbody>
                            {products.map((p) => (
                                <tr key={p.id}>
                                    <td>{p.name}</td>
                                    <td className="num">{p.low_stock ? <span className="pill pill-warn">⚠ {p.stock}</span> : p.stock}</td>
                                    <td className="num">{p.min_stock}</td>
                                    <td className="num">{money(p.stock * p.cost)}</td>
                                    <td className="row-actions">
                                        <button className="btn btn-sm" onClick={() => setForm({ product_id: p.id, type: 'entrada' })}>+ Entrada</button>
                                        <button className="btn btn-sm btn-ghost" onClick={() => setFilters({ ...filters, product_id: p.id, page: 1 })}>Kardex</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>

                <section className="card no-pad">
                    <div className="card-head pad">
                        <h3>Movimientos</h3>
                        <div className="filters compact">
                            <select className="input" value={filters.product_id} onChange={(e) => setFilters({ ...filters, product_id: e.target.value, page: 1 })}>
                                <option value="">Todos los productos</option>
                                {products.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                            </select>
                            <select className="input" value={filters.type} onChange={(e) => setFilters({ ...filters, type: e.target.value, page: 1 })}>
                                <option value="">Todos los tipos</option>
                                {Object.entries(TYPES).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                            </select>
                        </div>
                    </div>
                    {movements.data.length === 0 ? <Empty>Sin movimientos.</Empty> : (
                        <table className="table">
                            <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th className="num">Cant.</th><th className="num">Saldo</th><th>Detalle</th></tr></thead>
                            <tbody>
                                {movements.data.map((m) => (
                                    <tr key={m.id}>
                                        <td>{fmtDate(m.date)}</td>
                                        <td>{m.product?.name}</td>
                                        <td>{TYPES[m.type]}</td>
                                        <td className={`num ${m.quantity >= 0 ? 'tone-good' : 'tone-bad'}`}>{m.quantity > 0 ? '+' : ''}{m.quantity}</td>
                                        <td className="num">{m.stock_after}</td>
                                        <td className="muted small">{[m.reference, m.notes].filter(Boolean).join(' · ')}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                    {movements.last_page > 1 && (
                        <div className="pager">
                            <button className="btn btn-sm" disabled={movements.current_page <= 1} onClick={() => setFilters({ ...filters, page: filters.page - 1 })}>‹ Anterior</button>
                            <span className="muted">Página {movements.current_page} de {movements.last_page}</span>
                            <button className="btn btn-sm" disabled={movements.current_page >= movements.last_page} onClick={() => setFilters({ ...filters, page: filters.page + 1 })}>Siguiente ›</button>
                        </div>
                    )}
                </section>
            </div>

            {form && (
                <MovementForm
                    initial={form}
                    products={products}
                    onClose={() => setForm(null)}
                    onSaved={() => { setForm(null); loadProducts(); loadMovements(); }}
                />
            )}
        </>
    );
}

function MovementForm({ initial, products, onClose, onSaved }) {
    const [form, setForm] = useState({
        product_id: initial.product_id || '',
        type: initial.type || 'entrada',
        quantity: '',
        date: today(),
        unit_cost: '',
        notes: '',
        register_expense: true,
        update_cost: false,
    });
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const set = (k) => (e) => setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });
    const product = products.find((p) => String(p.id) === String(form.product_id));

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            await api.post('/inventory/movements', form);
            onSaved();
        } catch (err) {
            setError(errorMessage(err));
            setBusy(false);
        }
    };

    return (
        <Modal title="Movimiento de inventario" onClose={onClose}>
            <form className="form" onSubmit={submit}>
                <Alert>{error}</Alert>
                <Field label="Producto">
                    <select className="input" required value={form.product_id} onChange={(e) => {
                        const p = products.find((x) => String(x.id) === e.target.value);
                        setForm({ ...form, product_id: e.target.value, unit_cost: p?.cost ?? '' });
                    }}>
                        <option value="">Selecciona…</option>
                        {products.map((p) => <option key={p.id} value={p.id}>{p.name} (stock: {p.stock})</option>)}
                    </select>
                </Field>
                <div className="row">
                    <Field label="Tipo">
                        <select className="input" value={form.type} onChange={set('type')}>
                            {['entrada', 'salida', 'ajuste'].map((t) => <option key={t} value={t}>{TYPES[t]}</option>)}
                        </select>
                    </Field>
                    <Field label="Fecha"><input className="input" type="date" required value={form.date} onChange={set('date')} /></Field>
                </div>
                <Field
                    label={form.type === 'ajuste' ? 'Stock real contado' : 'Cantidad'}
                    hint={form.type === 'ajuste' && product ? `Stock en sistema: ${product.stock}. Se registrará la diferencia.` : null}
                >
                    <input className="input" type="number" min="0" required value={form.quantity} onChange={set('quantity')} />
                </Field>
                {form.type === 'entrada' && (
                    <>
                        <Field label="Costo unitario de compra">
                            <input className="input" type="number" min="0" step="any" value={form.unit_cost} onChange={set('unit_cost')} />
                        </Field>
                        <label className="check"><input type="checkbox" checked={form.register_expense} onChange={set('register_expense')} /> Registrar la compra como egreso ({money((form.quantity || 0) * (form.unit_cost || 0))})</label>
                        <label className="check"><input type="checkbox" checked={form.update_cost} onChange={set('update_cost')} /> Actualizar el costo del producto con este valor</label>
                    </>
                )}
                <Field label="Notas"><input className="input" value={form.notes} onChange={set('notes')} /></Field>
                <div className="modal-actions">
                    <button type="button" className="btn" onClick={onClose}>Cancelar</button>
                    <button className="btn btn-primary" disabled={busy}>Guardar</button>
                </div>
            </form>
        </Modal>
    );
}
