import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Modal } from '../../components/ui';
import { firstOfMonth, fmtDate, money, PAYMENT_METHODS, today } from '../../utils';

export default function Expenses() {
    const [range, setRange] = useState({ from: firstOfMonth(), to: today(), category: '' });
    const [data, setData] = useState({ expenses: [], total: 0, categories: [] });
    const [editing, setEditing] = useState(null);

    const load = () => api.get('/expenses', { params: range }).then((r) => setData(r.data));
    useEffect(() => { load(); }, [range]);

    const remove = async (e) => {
        if (!confirm('¿Eliminar este egreso?')) return;
        await api.delete(`/expenses/${e.id}`);
        load();
    };

    return (
        <>
            <div className="page-head">
                <h1>Egresos</h1>
                <button className="btn btn-primary" onClick={() => setEditing({})}>+ Nuevo egreso</button>
            </div>
            <div className="filters">
                <input className="input" type="date" value={range.from} onChange={(e) => setRange({ ...range, from: e.target.value })} />
                <input className="input" type="date" value={range.to} onChange={(e) => setRange({ ...range, to: e.target.value })} />
                <select className="input" value={range.category} onChange={(e) => setRange({ ...range, category: e.target.value })}>
                    <option value="">Todas las categorías</option>
                    {data.categories.map((c) => <option key={c}>{c}</option>)}
                </select>
                <div className="filters-total">Total: <strong>{money(data.total)}</strong></div>
            </div>
            <div className="card no-pad">
                {data.expenses.length === 0 ? <Empty>No hay egresos en este rango.</Empty> : (
                    <table className="table">
                        <thead><tr><th>Fecha</th><th>Categoría</th><th>Descripción</th><th>Pago</th><th className="num">Valor</th><th></th></tr></thead>
                        <tbody>
                            {data.expenses.map((e) => (
                                <tr key={e.id}>
                                    <td>{fmtDate(e.date)}</td><td>{e.category}</td><td>{e.description}</td>
                                    <td>{PAYMENT_METHODS[e.payment_method]}</td><td className="num">{money(e.amount)}</td>
                                    <td className="row-actions">
                                        <button className="btn btn-sm" onClick={() => setEditing(e)}>Editar</button>
                                        <button className="btn btn-sm btn-danger-ghost" onClick={() => remove(e)}>Eliminar</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>
            {editing && (
                <ExpenseForm expense={editing} categories={data.categories} onClose={() => setEditing(null)} onSaved={() => { setEditing(null); load(); }} />
            )}
        </>
    );
}

function ExpenseForm({ expense, categories, onClose, onSaved }) {
    const [form, setForm] = useState({
        date: expense.date || today(),
        category: expense.category || categories[0] || 'Otros',
        description: expense.description || '',
        amount: expense.amount ?? '',
        payment_method: expense.payment_method || 'efectivo',
    });
    const [error, setError] = useState('');
    const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

    const submit = async (e) => {
        e.preventDefault();
        try {
            if (expense.id) await api.put(`/expenses/${expense.id}`, form);
            else await api.post('/expenses', form);
            onSaved();
        } catch (err) { setError(errorMessage(err)); }
    };

    return (
        <Modal title={expense.id ? 'Editar egreso' : 'Nuevo egreso'} onClose={onClose}>
            <form className="form" onSubmit={submit}>
                <Alert>{error}</Alert>
                <div className="row">
                    <Field label="Fecha"><input className="input" type="date" required value={form.date} onChange={set('date')} /></Field>
                    <Field label="Categoría">
                        <select className="input" value={form.category} onChange={set('category')}>
                            {categories.map((c) => <option key={c}>{c}</option>)}
                        </select>
                    </Field>
                </div>
                <Field label="Descripción"><input className="input" required value={form.description} onChange={set('description')} /></Field>
                <div className="row">
                    <Field label="Valor"><input className="input" type="number" min="0" step="any" required value={form.amount} onChange={set('amount')} /></Field>
                    <Field label="Medio de pago">
                        <select className="input" value={form.payment_method} onChange={set('payment_method')}>
                            {Object.entries(PAYMENT_METHODS).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                        </select>
                    </Field>
                </div>
                <div className="modal-actions">
                    <button type="button" className="btn" onClick={onClose}>Cancelar</button>
                    <button className="btn btn-primary">Guardar</button>
                </div>
            </form>
        </Modal>
    );
}
