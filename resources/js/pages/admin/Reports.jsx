import React, { useEffect, useState } from 'react';
import api from '../../api';
import { BarChart, Empty, Stat } from '../../components/ui';
import { fmtDate, money, MONTHS, PAYMENT_METHODS } from '../../utils';

export default function Reports() {
    const now = new Date();
    const [period, setPeriod] = useState({ year: now.getFullYear(), month: now.getMonth() + 1 });
    const [report, setReport] = useState(null);
    const [list, setList] = useState([]);
    const [busy, setBusy] = useState(false);

    const load = () => {
        setReport(null);
        api.get(`/reports/${period.year}/${period.month}`).then((r) => setReport(r.data));
        api.get('/reports').then((r) => setList(r.data));
    };
    useEffect(() => { load(); }, [period]);

    const regenerate = async () => {
        setBusy(true);
        const { data } = await api.post(`/reports/${period.year}/${period.month}`);
        setReport(data);
        setBusy(false);
    };

    const years = Array.from({ length: 5 }, (_, i) => now.getFullYear() - i);
    const isCurrent = period.year === now.getFullYear() && period.month === now.getMonth() + 1;

    return (
        <>
            <div className="page-head no-print">
                <h1>Informe mensual</h1>
                <div className="actions">
                    <select className="input" value={period.month} onChange={(e) => setPeriod({ ...period, month: Number(e.target.value) })}>
                        {MONTHS.map((m, i) => <option key={m} value={i + 1}>{m}</option>)}
                    </select>
                    <select className="input" value={period.year} onChange={(e) => setPeriod({ ...period, year: Number(e.target.value) })}>
                        {years.map((y) => <option key={y}>{y}</option>)}
                    </select>
                    <button className="btn" onClick={regenerate} disabled={busy}>↻ Regenerar</button>
                    <button className="btn" onClick={() => window.print()}>🖨 Imprimir / PDF</button>
                </div>
            </div>

            {!report ? <p>Generando informe…</p> : (
                <div className="report">
                    <h2 className="print-only">Informe de {MONTHS[report.month - 1]} {report.year}</h2>
                    <p className="muted">
                        {isCurrent ? 'Mes en curso (parcial). ' : ''}
                        El informe se genera automáticamente el día 1 de cada mes. Generado: {new Date(report.generated_at).toLocaleString('es-CO')}.
                    </p>

                    <div className="stats">
                        <Stat label="Ventas del mes" value={money(report.sales_total)} hint={`${report.sales_count} ventas · ${report.items_sold} unidades`} />
                        <Stat label="Egresos del mes" value={money(report.expenses_total)} />
                        <Stat label="Ganancia (ventas − egresos)" value={money(report.net_profit)} tone={report.net_profit >= 0 ? 'good' : 'bad'} />
                        <Stat
                            label="Margen bruto de productos"
                            value={money(report.gross_profit)}
                            hint={`Ventas − costo de lo vendido (${money(report.cost_of_goods)})`}
                        />
                    </div>

                    <section className="card">
                        <h3>Ventas por día</h3>
                        <BarChart
                            data={report.data.days.map((d) => ({ key: d.date, value: d.sales, label: fmtDate(d.date), short: d.date.slice(8) }))}
                        />
                    </section>

                    <div className="grid-2">
                        <section className="card no-pad">
                            <div className="card-head pad"><h3>Ventas por producto</h3></div>
                            {report.data.products.length === 0 ? <Empty>Sin ventas en el mes.</Empty> : (
                                <table className="table">
                                    <thead><tr><th>Producto</th><th className="num">Cant.</th><th className="num">Ingreso</th><th className="num">Costo</th><th className="num">Ganancia</th></tr></thead>
                                    <tbody>
                                        {report.data.products.map((p) => (
                                            <tr key={p.name}><td>{p.name}</td><td className="num">{p.quantity}</td><td className="num">{money(p.revenue)}</td><td className="num">{money(p.cost)}</td><td className="num">{money(p.profit)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </section>

                        <div>
                            <section className="card no-pad">
                                <div className="card-head pad"><h3>Egresos por categoría</h3></div>
                                {report.data.expenses_by_category.length === 0 ? <Empty>Sin egresos.</Empty> : (
                                    <table className="table">
                                        <tbody>
                                            {report.data.expenses_by_category.map((e) => (
                                                <tr key={e.category}><td>{e.category}</td><td className="num">{money(e.total)}</td></tr>
                                            ))}
                                            <tr className="total"><td>Total egresos</td><td className="num">{money(report.expenses_total)}</td></tr>
                                        </tbody>
                                    </table>
                                )}
                            </section>
                            <section className="card no-pad">
                                <div className="card-head pad"><h3>Ventas por medio de pago</h3></div>
                                <table className="table">
                                    <tbody>
                                        {report.data.payment_methods.map((p) => (
                                            <tr key={p.payment_method}><td>{PAYMENT_METHODS[p.payment_method]}</td><td className="num">{money(p.total)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </section>
                        </div>
                    </div>

                    <section className="card no-pad">
                        <div className="card-head pad"><h3>Detalle diario</h3></div>
                        <table className="table">
                            <thead><tr><th>Fecha</th><th className="num">N° ventas</th><th className="num">Ventas</th><th className="num">Egresos</th><th className="num">Resultado</th></tr></thead>
                            <tbody>
                                {report.data.days.filter((d) => d.sales || d.expenses).map((d) => (
                                    <tr key={d.date}>
                                        <td>{fmtDate(d.date)}</td><td className="num">{d.sales_count}</td><td className="num">{money(d.sales)}</td>
                                        <td className="num">{money(d.expenses)}</td>
                                        <td className={`num ${d.sales - d.expenses < 0 ? 'tone-bad' : ''}`}>{money(d.sales - d.expenses)}</td>
                                    </tr>
                                ))}
                                <tr className="total">
                                    <td>Total</td><td className="num">{report.sales_count}</td><td className="num">{money(report.sales_total)}</td>
                                    <td className="num">{money(report.expenses_total)}</td><td className="num">{money(report.net_profit)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                </div>
            )}

            {list.length > 0 && (
                <section className="card no-pad no-print">
                    <div className="card-head pad"><h3>Informes generados</h3></div>
                    <table className="table">
                        <thead><tr><th>Mes</th><th className="num">Ventas</th><th className="num">Egresos</th><th className="num">Ganancia</th></tr></thead>
                        <tbody>
                            {list.map((r) => (
                                <tr key={r.id} className="clickable" onClick={() => setPeriod({ year: r.year, month: r.month })}>
                                    <td>{MONTHS[r.month - 1]} {r.year}</td><td className="num">{money(r.sales_total)}</td>
                                    <td className="num">{money(r.expenses_total)}</td>
                                    <td className={`num ${r.net_profit < 0 ? 'tone-bad' : 'tone-good'}`}>{money(r.net_profit)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>
            )}
        </>
    );
}
