import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Modal } from '../../components/ui';
import { money, PAYMENT_METHODS } from '../../utils';

const STATUS = {
    pendiente: ['Pendiente', 'pill-warn'],
    confirmado: ['Confirmado', 'pill-info'],
    entregado: ['Entregado', 'pill-good'],
    cancelado: ['Cancelado', 'pill-muted'],
};

export default function Orders() {
    const [status, setStatus] = useState('');
    const [orders, setOrders] = useState({ data: [] });
    const [selected, setSelected] = useState(null);

    const load = () => api.get('/orders', { params: { status } }).then((r) => setOrders(r.data));
    useEffect(() => { load(); }, [status]);

    return (
        <>
            <div className="page-head">
                <h1>Pedidos web</h1>
                <select className="input" value={status} onChange={(e) => setStatus(e.target.value)}>
                    <option value="">Todos</option>
                    {Object.entries(STATUS).map(([k, [l]]) => <option key={k} value={k}>{l}</option>)}
                </select>
            </div>
            <p className="muted">Pedidos hechos desde la tienda. Al entregarlo se registra como venta y se descuenta del inventario.</p>
            <div className="card no-pad">
                {orders.data.length === 0 ? <Empty>No hay pedidos.</Empty> : (
                    <table className="table">
                        <thead><tr><th>Código</th><th>Fecha</th><th>Cliente</th><th>Entrega</th><th className="num">Total</th><th>Estado</th></tr></thead>
                        <tbody>
                            {orders.data.map((o) => (
                                <tr key={o.id} className="clickable" onClick={() => setSelected(o)}>
                                    <td><strong>#{o.code}</strong></td>
                                    <td>{new Date(o.created_at).toLocaleString('es-CO')}</td>
                                    <td>{o.customer_name}<div className="muted small">{o.customer_phone}</div></td>
                                    <td>{o.delivery_type === 'domicilio' ? `🛵 ${o.address}` : '🏪 Recoger'}</td>
                                    <td className="num">{money(o.total)}</td>
                                    <td><span className={`pill ${STATUS[o.status][1]}`}>{STATUS[o.status][0]}</span></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>
            {selected && <OrderDetail order={selected} onClose={() => setSelected(null)} onChange={() => { setSelected(null); load(); }} />}
        </>
    );
}

function OrderDetail({ order, onClose, onChange }) {
    const [payment, setPayment] = useState('efectivo');
    const [error, setError] = useState('');
    const phone = order.customer_phone.replace(/\D/g, '');

    const setStatus = async (status) => {
        try { await api.patch(`/orders/${order.id}/status`, { status }); onChange(); } catch (e) { setError(errorMessage(e)); }
    };
    const deliver = async () => {
        try { await api.post(`/orders/${order.id}/deliver`, { payment_method: payment }); onChange(); } catch (e) { setError(errorMessage(e)); }
    };

    return (
        <Modal title={`Pedido #${order.code}`} onClose={onClose}>
            <Alert>{error}</Alert>
            <p><strong>{order.customer_name}</strong> · <a className="link" href={`https://wa.me/${phone}`} target="_blank" rel="noreferrer">{order.customer_phone}</a></p>
            <p>{order.delivery_type === 'domicilio' ? `Domicilio: ${order.address}` : 'Recoge en el local'}</p>
            {order.notes && <p className="muted">Notas: {order.notes}</p>}
            <table className="table table-tight">
                <tbody>
                    {order.items.map((i) => (
                        <tr key={i.id}><td>{i.quantity} × {i.product_name}</td><td className="num">{money(i.subtotal)}</td></tr>
                    ))}
                    <tr className="total"><td>Total</td><td className="num">{money(order.total)}</td></tr>
                </tbody>
            </table>

            {order.status === 'entregado' ? (
                <p className="tone-good">✓ Entregado y registrado como venta #{order.sale_id}.</p>
            ) : order.status === 'cancelado' ? (
                <button className="btn" onClick={() => setStatus('pendiente')}>Reactivar pedido</button>
            ) : (
                <div className="form">
                    {order.status === 'pendiente' && <button className="btn" onClick={() => setStatus('confirmado')}>Marcar como confirmado</button>}
                    <div className="inline-form">
                        <Field label="Medio de pago">
                            <select className="input" value={payment} onChange={(e) => setPayment(e.target.value)}>
                                {Object.entries(PAYMENT_METHODS).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                            </select>
                        </Field>
                        <button className="btn btn-primary" onClick={deliver}>Entregado → registrar venta</button>
                    </div>
                    <button className="btn btn-danger-ghost" onClick={() => setStatus('cancelado')}>Cancelar pedido</button>
                </div>
            )}
        </Modal>
    );
}
