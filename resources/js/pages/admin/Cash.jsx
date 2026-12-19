import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Stat } from '../../components/ui';
import { fmtDate, money, PAYMENT_METHODS, today } from '../../utils';

export default function Cash() {
    const [date, setDate] = useState(today());
    const [data, setData] = useState(null);
    const [history, setHistory] = useState([]);
    const [opening, setOpening] = useState('');
    const [counted, setCounted] = useState('');
    const [notes, setNotes] = useState('');
    const [error, setError] = useState('');

    const load = async () => {
        const { data } = await api.get(`/cash/${date}`);
        setData(data);
        setOpening(data.closing.opening_cash);
        setCounted(data.closing.counted_cash ?? '');
        setNotes(data.closing.notes ?? '');
        api.get('/cash').then((r) => setHistory(r.data));
    };

    useEffect(() => { load(); }, [date]);

    const saveOpening = async () => {
        try {
            await api.put(`/cash/${date}`, { opening_cash: opening || 0 });
            load();
        } catch (err) { setError(errorMessage(err)); }
    };

    const close = async (e) => {
        e.preventDefault();
        setError('');
        try {
            await api.post(`/cash/${date}/close`, { counted_cash: counted, opening_cash: opening || 0, notes });
            load();
        } catch (err) { setError(errorMessage(err)); }
    };

    const reopen = async () => {
        await api.post(`/cash/${date}/reopen`);
        load();
    };

    if (!data) return <p>Cargando…</p>;
    const c = data.closing;

    return (
        <>
            <div className="page-head">
                <h1>Caja diaria</h1>
                <div className="actions">
                    <input className="input input-date" type="date" value={date} onChange={(e) => setDate(e.target.value)} />
                    <button className="btn" onClick={load}>↻ Recalcular</button>
                </div>
            </div>
            <p className="muted">
                El cálculo del día se ejecuta automáticamente cada noche y cada vez que abres esta pantalla.
                {c.calculated_at && ` Última actualización: ${new Date(c.calculated_at).toLocaleString('es-CO')}.`}
            </p>

            <div className="stats">
                <Stat label="Ventas del día" value={money(c.sales_total)} hint={`${c.sales_count} ventas · ${c.items_sold} unidades`} />
                <Stat label="Costo de lo vendido" value={money(c.cost_of_goods)} hint={`Margen bruto ${money(c.sales_total - c.cost_of_goods)}`} />
                <Stat label="Egresos del día" value={money(c.expenses_total)} />
                <Stat label="Resultado del día" value={money(c.sales_total - c.expenses_total)} tone={c.sales_total - c.expenses_total >= 0 ? 'good' : 'bad'} />
            </div>

            <div className="grid-2">
                <section className="card">
                    <div className="card-head">
                        <h3>Arqueo de caja (efectivo)</h3>
                        {c.closed ? <span className="pill pill-good">✓ Cerrada</span> : <span className="pill pill-muted">Abierta</span>}
                    </div>
                    <Alert>{error}</Alert>
                    <table className="table table-tight ledger">
                        <tbody>
                            <tr>
                                <td>Base / apertura de caja</td>
                                <td className="num">
                                    {c.closed ? money(c.opening_cash) : (
                                        <span className="inline-form">
                                            <input className="input input-price" type="number" min="0" step="any" value={opening} onChange={(e) => setOpening(e.target.value)} />
                                            <button className="btn btn-sm" onClick={saveOpening}>OK</button>
                                        </span>
                                    )}
                                </td>
                            </tr>
                            <tr><td>+ Ventas en efectivo</td><td className="num tone-good">{money(c.sales_cash)}</td></tr>
                            <tr><td>− Egresos pagados en efectivo</td><td className="num tone-bad">{money(c.expenses_cash)}</td></tr>
                            <tr className="total"><td>= Efectivo esperado en caja</td><td className="num">{money(c.expected_cash)}</td></tr>
                            <tr><td className="muted">Ventas por otros medios (transferencia, tarjeta…)</td><td className="num muted">{money(c.sales_other)}</td></tr>
                            {c.closed && (
                                <>
                                    <tr><td>Efectivo contado</td><td className="num">{money(c.counted_cash)}</td></tr>
                                    <tr className="total">
                                        <td>Diferencia</td>
                                        <td className={`num ${c.difference === 0 ? '' : c.difference > 0 ? 'tone-good' : 'tone-bad'}`}>
                                            {c.difference > 0 ? '+' : ''}{money(c.difference)} {c.difference === 0 ? '✓ cuadra' : c.difference > 0 ? '(sobrante)' : '(faltante)'}
                                        </td>
                                    </tr>
                                </>
                            )}
                        </tbody>
                    </table>

                    {c.closed ? (
                        <>
                            {c.notes && <p className="muted">Notas: {c.notes}</p>}
                            <button className="btn btn-ghost btn-sm" onClick={reopen}>Reabrir caja</button>
                        </>
                    ) : (
                        <form className="form" onSubmit={close}>
                            <Field label="Efectivo contado al cierre">
                                <input className="input" type="number" min="0" step="any" required value={counted} onChange={(e) => setCounted(e.target.value)} />
                            </Field>
                            <Field label="Notas"><input className="input" value={notes} onChange={(e) => setNotes(e.target.value)} /></Field>
                            <button className="btn btn-primary">Cerrar caja del {fmtDate(date)}</button>
                        </form>
                    )}
                </section>

                <section className="card no-pad">
                    <div className="card-head pad"><h3>Control de inventario del día</h3><span className="muted">Valor inventario: {money(c.inventory_value)}</span></div>
                    {(c.products || []).length === 0 ? <Empty>Sin productos vendidos.</Empty> : (
                        <table className="table">
                            <thead><tr><th>Producto</th><th className="num">Vendidos</th><th className="num">Ingreso</th><th className="num">Ganancia</th><th className="num">Stock actual</th></tr></thead>
                            <tbody>
                                {c.products.map((p) => (
                                    <tr key={p.name}>
                                        <td>{p.name}</td><td className="num">{p.quantity}</td><td className="num">{money(p.revenue)}</td>
                                        <td className="num">{money(p.profit)}</td><td className="num">{p.stock ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                    {c.low_stock_count > 0 && <p className="pad tone-warn">⚠ {c.low_stock_count} producto(s) con stock bajo.</p>}
                </section>

                <section className="card no-pad">
                    <div className="card-head pad"><h3>Egresos del día</h3></div>
                    {data.expenses.length === 0 ? <Empty>Sin egresos.</Empty> : (
                        <table className="table">
                            <tbody>
                                {data.expenses.map((e) => (
                                    <tr key={e.id}><td>{e.description}<div className="muted small">{e.category} · {PAYMENT_METHODS[e.payment_method]}</div></td><td className="num">{money(e.amount)}</td></tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                <section className="card no-pad">
                    <div className="card-head pad"><h3>Historial de cierres</h3></div>
                    <table className="table">
                        <thead><tr><th>Fecha</th><th className="num">Ventas</th><th className="num">Egresos</th><th className="num">Diferencia</th></tr></thead>
                        <tbody>
                            {history.map((h) => (
                                <tr key={h.id} className="clickable" onClick={() => setDate(h.date)}>
                                    <td>{fmtDate(h.date)} {h.closed && '✓'}</td>
                                    <td className="num">{money(h.sales_total)}</td>
                                    <td className="num">{money(h.expenses_total)}</td>
                                    <td className={`num ${h.difference < 0 ? 'tone-bad' : ''}`}>{h.difference === null ? '—' : money(h.difference)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>
            </div>
        </>
    );
}
