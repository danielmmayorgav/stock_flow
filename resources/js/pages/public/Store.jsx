import React, { useEffect, useMemo, useState } from 'react';
import api, { errorMessage } from '../../api';
import { money } from '../../utils';
import { Alert, Field, Modal } from '../../components/ui';

const CART_KEY = 'sf_cart';

export default function Store() {
    const [settings, setSettings] = useState(null);
    const [products, setProducts] = useState([]);
    const [categories, setCategories] = useState([]);
    const [category, setCategory] = useState('');
    const [q, setQ] = useState('');
    const [cart, setCart] = useState(() => JSON.parse(localStorage.getItem(CART_KEY) || '{}'));
    const [showCart, setShowCart] = useState(false);
    const [checkout, setCheckout] = useState(false);
    const [detail, setDetail] = useState(null);

    useEffect(() => {
        api.get('/public/settings').then((r) => {
            setSettings(r.data);
            document.title = r.data.business_name;
        });
        api.get('/public/products').then((r) => {
            setProducts(r.data.products);
            setCategories(r.data.categories);
        });
    }, []);

    useEffect(() => localStorage.setItem(CART_KEY, JSON.stringify(cart)), [cart]);

    const byId = useMemo(() => Object.fromEntries(products.map((p) => [p.id, p])), [products]);
    const cartLines = Object.entries(cart)
        .filter(([id]) => byId[id])
        .map(([id, qty]) => ({ product: byId[id], qty }));
    const cartCount = cartLines.reduce((s, l) => s + l.qty, 0);
    const cartTotal = cartLines.reduce((s, l) => s + l.qty * l.product.price, 0);

    const setQty = (id, qty) =>
        setCart((c) => {
            const next = { ...c };
            if (qty <= 0) delete next[id];
            else next[id] = qty;
            return next;
        });
    const add = (p) => setQty(p.id, (cart[p.id] || 0) + 1);

    const visible = products.filter(
        (p) => (!category || String(p.category_id) === category) && p.name.toLowerCase().includes(q.toLowerCase()),
    );

    return (
        <div className="store">
            <header className="store-header">
                <div className="store-header-inner">
                    <div>
                        <h1>{settings?.business_name || '…'}</h1>
                        {settings && <p className="muted">{settings.business_address} · {settings.business_hours}</p>}
                    </div>
                    <button className="btn btn-primary cart-btn" onClick={() => setShowCart(true)}>
                        🛒 Carrito {cartCount > 0 && <span className="badge">{cartCount}</span>}
                    </button>
                </div>
            </header>

            <main className="store-main">
                <div className="toolbar">
                    <input className="input" placeholder="Buscar productos…" value={q} onChange={(e) => setQ(e.target.value)} />
                    <div className="chips">
                        <button className={`chip ${!category ? 'active' : ''}`} onClick={() => setCategory('')}>Todos</button>
                        {categories.map((c) => (
                            <button key={c.id} className={`chip ${category === String(c.id) ? 'active' : ''}`} onClick={() => setCategory(String(c.id))}>
                                {c.name}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="product-grid">
                    {visible.map((p) => (
                        <article key={p.id} className="product-card">
                            <button className="product-img" onClick={() => setDetail(p)}>
                                {p.image_url ? <img src={p.image_url} alt={p.name} loading="lazy" /> : <span className="no-img">Sin foto</span>}
                                {!p.available && <span className="soldout">Agotado</span>}
                            </button>
                            <div className="product-info">
                                <h3>{p.name}</h3>
                                {p.description && <p className="muted clamp">{p.description}</p>}
                                <div className="product-foot">
                                    <strong>{money(p.price)}</strong>
                                    {cart[p.id] ? (
                                        <Qty value={cart[p.id]} onChange={(v) => setQty(p.id, v)} />
                                    ) : (
                                        <button className="btn btn-primary btn-sm" disabled={!p.available} onClick={() => add(p)}>Agregar</button>
                                    )}
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
                {products.length > 0 && visible.length === 0 && <p className="empty">No hay productos que coincidan.</p>}
            </main>

            {cartCount > 0 && !showCart && (
                <button className="floating-cart" onClick={() => setShowCart(true)}>
                    Ver pedido ({cartCount}) · {money(cartTotal)}
                </button>
            )}

            {detail && (
                <Modal title={detail.name} onClose={() => setDetail(null)}>
                    {detail.image_url && <img className="detail-img" src={detail.image_url} alt={detail.name} />}
                    <p style={{ whiteSpace: 'pre-line' }}>{detail.description}</p>
                    <div className="product-foot">
                        <strong className="big">{money(detail.price)}</strong>
                        <button className="btn btn-primary" disabled={!detail.available} onClick={() => { add(detail); setDetail(null); }}>
                            {detail.available ? 'Agregar al pedido' : 'Agotado'}
                        </button>
                    </div>
                </Modal>
            )}

            {showCart && (
                <Modal title="Tu pedido" onClose={() => setShowCart(false)}>
                    {cartLines.length === 0 ? (
                        <p className="empty">Tu carrito está vacío.</p>
                    ) : (
                        <>
                            {cartLines.map(({ product, qty }) => (
                                <div key={product.id} className="cart-line">
                                    <div>
                                        <div>{product.name}</div>
                                        <small className="muted">{money(product.price)} c/u</small>
                                    </div>
                                    <Qty value={qty} onChange={(v) => setQty(product.id, v)} />
                                    <strong>{money(product.price * qty)}</strong>
                                </div>
                            ))}
                            <div className="cart-total">
                                <span>Total</span>
                                <strong>{money(cartTotal)}</strong>
                            </div>
                            <button className="btn btn-primary btn-block" onClick={() => { setShowCart(false); setCheckout(true); }}>
                                Continuar con el pedido
                            </button>
                        </>
                    )}
                </Modal>
            )}

            {checkout && (
                <Checkout
                    lines={cartLines}
                    total={cartTotal}
                    settings={settings}
                    onClose={() => setCheckout(false)}
                    onDone={() => setCart({})}
                />
            )}

            <footer className="store-footer">
                <a href="/admin" className="muted">Administración</a>
            </footer>
        </div>
    );
}

function Qty({ value, onChange }) {
    return (
        <div className="qty">
            <button onClick={() => onChange(value - 1)} aria-label="Quitar uno">−</button>
            <span>{value}</span>
            <button onClick={() => onChange(value + 1)} aria-label="Agregar uno">+</button>
        </div>
    );
}

function Checkout({ lines, total, settings, onClose, onDone }) {
    const saved = JSON.parse(localStorage.getItem('sf_customer') || '{}');
    const [form, setForm] = useState({
        customer_name: saved.customer_name || '',
        customer_phone: saved.customer_phone || '',
        delivery_type: saved.delivery_type || 'domicilio',
        address: saved.address || '',
        notes: '',
    });
    const [error, setError] = useState('');
    const [sending, setSending] = useState(false);
    const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

    const submit = async (e) => {
        e.preventDefault();
        setSending(true);
        setError('');
        try {
            const { data } = await api.post('/public/orders', {
                ...form,
                items: lines.map((l) => ({ product_id: l.product.id, quantity: l.qty })),
            });
            const { notes, ...customer } = form;
            localStorage.setItem('sf_customer', JSON.stringify(customer));
            onDone();
            // Redirección automática al WhatsApp del emprendimiento con el pedido escrito
            window.location.href = data.whatsapp_url;
        } catch (err) {
            setError(errorMessage(err));
            setSending(false);
        }
    };

    return (
        <Modal title="Datos para tu pedido" onClose={onClose}>
            <form onSubmit={submit} className="form">
                <Alert>{error}</Alert>
                <Field label="Nombre completo">
                    <input className="input" required value={form.customer_name} onChange={set('customer_name')} />
                </Field>
                <Field label="Número de contacto">
                    <input className="input" required type="tel" value={form.customer_phone} onChange={set('customer_phone')} placeholder="300 123 4567" />
                </Field>
                <fieldset className="field">
                    <span>¿Cómo quieres recibirlo?</span>
                    <div className="radio-cards">
                        <label className={form.delivery_type === 'domicilio' ? 'active' : ''}>
                            <input type="radio" name="delivery" value="domicilio" checked={form.delivery_type === 'domicilio'} onChange={set('delivery_type')} />
                            🛵 Entrega a domicilio
                        </label>
                        <label className={form.delivery_type === 'recoger' ? 'active' : ''}>
                            <input type="radio" name="delivery" value="recoger" checked={form.delivery_type === 'recoger'} onChange={set('delivery_type')} />
                            🏪 Recoger en el local
                        </label>
                    </div>
                </fieldset>
                {form.delivery_type === 'domicilio' ? (
                    <Field label="Dirección de entrega" hint={settings?.delivery_note}>
                        <input className="input" required value={form.address} onChange={set('address')} placeholder="Calle, número, barrio, referencias" />
                    </Field>
                ) : (
                    <p className="muted">Recoge tu pedido en: <strong>{settings?.business_address}</strong></p>
                )}
                <Field label="Notas (opcional)">
                    <textarea className="input" rows="2" value={form.notes} onChange={set('notes')} />
                </Field>
                <div className="cart-total">
                    <span>Total</span>
                    <strong>{money(total)}</strong>
                </div>
                <button className="btn btn-whatsapp btn-block" disabled={sending}>
                    {sending ? 'Enviando…' : 'Enviar pedido por WhatsApp'}
                </button>
            </form>
        </Modal>
    );
}
