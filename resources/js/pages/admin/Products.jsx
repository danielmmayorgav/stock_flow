import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Empty, Field, Modal } from '../../components/ui';
import { money } from '../../utils';

export default function Products() {
    const [products, setProducts] = useState([]);
    const [categories, setCategories] = useState([]);
    const [filters, setFilters] = useState({ q: '', category_id: '', status: '' });
    const [editing, setEditing] = useState(null); // null | {} (nuevo) | producto
    const [showCats, setShowCats] = useState(false);
    const [msg, setMsg] = useState('');

    const load = () => api.get('/products', { params: filters }).then((r) => setProducts(r.data));
    const loadCats = () => api.get('/categories').then((r) => setCategories(r.data));

    useEffect(() => { loadCats(); }, []);
    useEffect(() => { load(); }, [filters]);

    const toggle = async (p) => {
        await api.patch(`/products/${p.id}/toggle`);
        load();
    };

    const remove = async (p) => {
        if (!confirm(`¿Eliminar "${p.name}"?`)) return;
        const r = await api.delete(`/products/${p.id}`);
        setMsg(r.data?.message || 'Producto eliminado.');
        load();
    };

    return (
        <>
            <div className="page-head">
                <h1>Productos</h1>
                <div className="actions">
                    <button className="btn" onClick={() => setShowCats(true)}>Categorías</button>
                    <button className="btn btn-primary" onClick={() => setEditing({})}>+ Nuevo producto</button>
                </div>
            </div>
            <Alert type="info">{msg}</Alert>

            <div className="filters">
                <input className="input" placeholder="Buscar por nombre o código…" value={filters.q} onChange={(e) => setFilters({ ...filters, q: e.target.value })} />
                <select className="input" value={filters.category_id} onChange={(e) => setFilters({ ...filters, category_id: e.target.value })}>
                    <option value="">Todas las categorías</option>
                    {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
                <select className="input" value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })}>
                    <option value="">Activos e inactivos</option>
                    <option value="active">Solo activos</option>
                    <option value="inactive">Solo inactivos</option>
                </select>
            </div>

            <div className="card no-pad">
                {products.length === 0 ? <Empty>No hay productos. Crea el primero.</Empty> : (
                    <table className="table">
                        <thead>
                            <tr><th></th><th>Producto</th><th>Categoría</th><th className="num">Precio</th><th className="num">Costo</th><th className="num">Stock</th><th>Tienda</th><th></th></tr>
                        </thead>
                        <tbody>
                            {products.map((p) => (
                                <tr key={p.id}>
                                    <td>{p.image_url ? <img className="thumb" src={p.image_url} alt="" /> : <div className="thumb thumb-empty" />}</td>
                                    <td><strong>{p.name}</strong>{p.sku && <div className="muted small">{p.sku}</div>}</td>
                                    <td>{p.category?.name || '—'}</td>
                                    <td className="num">{money(p.price)}</td>
                                    <td className="num">{money(p.cost)}</td>
                                    <td className="num">{p.low_stock ? <span className="pill pill-warn">⚠ {p.stock}</span> : p.stock}</td>
                                    <td>
                                        <button className={`pill ${p.active ? 'pill-good' : 'pill-muted'}`} onClick={() => toggle(p)} title="Activar / desactivar en la tienda">
                                            {p.active ? '● Activo' : '○ Inactivo'}
                                        </button>
                                    </td>
                                    <td className="row-actions">
                                        <button className="btn btn-sm" onClick={() => setEditing(p)}>Editar</button>
                                        <button className="btn btn-sm btn-danger-ghost" onClick={() => remove(p)}>Eliminar</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>

            {editing && (
                <ProductForm
                    product={editing}
                    categories={categories}
                    onClose={() => setEditing(null)}
                    onSaved={() => { setEditing(null); load(); }}
                />
            )}
            {showCats && <Categories categories={categories} onClose={() => setShowCats(false)} onChange={loadCats} />}
        </>
    );
}

function ProductForm({ product, categories, onClose, onSaved }) {
    const isNew = !product.id;
    const [form, setForm] = useState({
        name: product.name || '',
        sku: product.sku || '',
        category_id: product.category_id || '',
        description: product.description || '',
        price: product.price ?? '',
        cost: product.cost ?? '',
        stock: '',
        min_stock: product.min_stock ?? 0,
        active: product.active ?? true,
    });
    const [image, setImage] = useState(null);
    const [removeImage, setRemoveImage] = useState(false);
    const [preview, setPreview] = useState(product.image_url || null);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const set = (k) => (e) => setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });

    const pickImage = (e) => {
        const f = e.target.files[0];
        if (!f) return;
        setImage(f);
        setRemoveImage(false);
        setPreview(URL.createObjectURL(f));
    };

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        const fd = new FormData();
        Object.entries(form).forEach(([k, v]) => {
            if (k === 'active') fd.append(k, v ? '1' : '0');
            else if (v !== '' && v !== null) fd.append(k, v);
        });
        if (image) fd.append('image', image);
        if (removeImage) fd.append('remove_image', '1');
        try {
            await api.post(isNew ? '/products' : `/products/${product.id}`, fd);
            onSaved();
        } catch (err) {
            setError(errorMessage(err));
            setBusy(false);
        }
    };

    return (
        <Modal title={isNew ? 'Nuevo producto' : `Editar: ${product.name}`} onClose={onClose} wide>
            <form className="form product-form" onSubmit={submit}>
                <Alert>{error}</Alert>
                <div className="product-form-grid">
                    <div className="image-picker">
                        {preview ? <img src={preview} alt="" /> : <div className="no-img">Sin foto</div>}
                        <label className="btn btn-sm">
                            {preview ? 'Cambiar foto' : 'Subir foto'}
                            <input type="file" accept="image/*" hidden onChange={pickImage} />
                        </label>
                        {preview && (
                            <button type="button" className="btn btn-sm btn-ghost" onClick={() => { setPreview(null); setImage(null); setRemoveImage(true); }}>
                                Quitar foto
                            </button>
                        )}
                    </div>
                    <div className="form">
                        <Field label="Nombre"><input className="input" required value={form.name} onChange={set('name')} /></Field>
                        <div className="row">
                            <Field label="Código / SKU (opcional)"><input className="input" value={form.sku} onChange={set('sku')} /></Field>
                            <Field label="Categoría">
                                <select className="input" value={form.category_id} onChange={set('category_id')}>
                                    <option value="">Sin categoría</option>
                                    {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                                </select>
                            </Field>
                        </div>
                        <Field label="Detalle / descripción">
                            <textarea className="input" rows="3" value={form.description} onChange={set('description')} />
                        </Field>
                        <div className="row">
                            <Field label="Precio de venta"><input className="input" type="number" min="0" step="any" required value={form.price} onChange={set('price')} /></Field>
                            <Field label="Costo unitario" hint="Para calcular margen"><input className="input" type="number" min="0" step="any" value={form.cost} onChange={set('cost')} /></Field>
                        </div>
                        <div className="row">
                            {isNew ? (
                                <Field label="Stock inicial"><input className="input" type="number" min="0" value={form.stock} onChange={set('stock')} /></Field>
                            ) : (
                                <Field label="Stock actual" hint="Se modifica desde Inventario"><input className="input" disabled value={product.stock} /></Field>
                            )}
                            <Field label="Stock mínimo (alerta)"><input className="input" type="number" min="0" value={form.min_stock} onChange={set('min_stock')} /></Field>
                        </div>
                        <label className="check">
                            <input type="checkbox" checked={form.active} onChange={set('active')} /> Mostrar en la tienda pública
                        </label>
                    </div>
                </div>
                <div className="modal-actions">
                    <button type="button" className="btn" onClick={onClose}>Cancelar</button>
                    <button className="btn btn-primary" disabled={busy}>{busy ? 'Guardando…' : 'Guardar'}</button>
                </div>
            </form>
        </Modal>
    );
}

function Categories({ categories, onClose, onChange }) {
    const [name, setName] = useState('');
    const [error, setError] = useState('');

    const add = async (e) => {
        e.preventDefault();
        try {
            await api.post('/categories', { name });
            setName('');
            setError('');
            onChange();
        } catch (err) {
            setError(errorMessage(err));
        }
    };
    const remove = async (c) => {
        if (!confirm(`¿Eliminar la categoría "${c.name}"? Los productos quedarán sin categoría.`)) return;
        await api.delete(`/categories/${c.id}`);
        onChange();
    };

    return (
        <Modal title="Categorías" onClose={onClose}>
            <form className="inline-form" onSubmit={add}>
                <input className="input" placeholder="Nueva categoría" required value={name} onChange={(e) => setName(e.target.value)} />
                <button className="btn btn-primary">Agregar</button>
            </form>
            <Alert>{error}</Alert>
            <ul className="list">
                {categories.map((c) => (
                    <li key={c.id}>
                        <span>{c.name} <small className="muted">({c.products_count})</small></span>
                        <button className="btn btn-sm btn-danger-ghost" onClick={() => remove(c)}>Eliminar</button>
                    </li>
                ))}
            </ul>
        </Modal>
    );
}
