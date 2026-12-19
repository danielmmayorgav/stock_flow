import React, { useEffect, useState } from 'react';
import api, { errorMessage } from '../../api';
import { Alert, Field } from '../../components/ui';

export default function Settings() {
    const [form, setForm] = useState(null);
    const [msg, setMsg] = useState({});
    const [pw, setPw] = useState({ current_password: '', password: '', password_confirmation: '' });

    useEffect(() => { api.get('/settings').then((r) => setForm(r.data)); }, []);
    const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

    const save = async (e) => {
        e.preventDefault();
        try {
            const { data } = await api.put('/settings', form);
            setForm(data);
            setMsg({ ok: 'Configuración guardada.' });
        } catch (err) { setMsg({ error: errorMessage(err) }); }
    };

    const changePw = async (e) => {
        e.preventDefault();
        try {
            await api.put('/me/password', pw);
            setPw({ current_password: '', password: '', password_confirmation: '' });
            setMsg({ ok: 'Contraseña actualizada.' });
        } catch (err) { setMsg({ error: errorMessage(err) }); }
    };

    if (!form) return <p>Cargando…</p>;

    return (
        <>
            <div className="page-head"><h1>Configuración</h1></div>
            <Alert>{msg.error}</Alert>
            <Alert type="success">{msg.ok}</Alert>
            <div className="grid-2">
                <form className="card form" onSubmit={save}>
                    <h3>Datos del emprendimiento</h3>
                    <Field label="Nombre"><input className="input" required value={form.business_name} onChange={set('business_name')} /></Field>
                    <Field label="Número de WhatsApp" hint="Con indicativo de país, sin + ni espacios. Ej: 573001234567. Aquí llegan los pedidos.">
                        <input className="input" required value={form.whatsapp_number} onChange={set('whatsapp_number')} />
                    </Field>
                    <Field label="Dirección del negocio (para recoger)"><input className="input" required value={form.business_address} onChange={set('business_address')} /></Field>
                    <Field label="Horario"><input className="input" value={form.business_hours || ''} onChange={set('business_hours')} /></Field>
                    <Field label="Nota de domicilios"><input className="input" value={form.delivery_note || ''} onChange={set('delivery_note')} /></Field>
                    <button className="btn btn-primary">Guardar</button>
                </form>
                <form className="card form" onSubmit={changePw}>
                    <h3>Cambiar contraseña</h3>
                    <Field label="Contraseña actual"><input className="input" type="password" required value={pw.current_password} onChange={(e) => setPw({ ...pw, current_password: e.target.value })} /></Field>
                    <Field label="Nueva contraseña"><input className="input" type="password" minLength="8" required value={pw.password} onChange={(e) => setPw({ ...pw, password: e.target.value })} /></Field>
                    <Field label="Confirmar contraseña"><input className="input" type="password" required value={pw.password_confirmation} onChange={(e) => setPw({ ...pw, password_confirmation: e.target.value })} /></Field>
                    <button className="btn btn-primary">Actualizar contraseña</button>
                </form>
            </div>
        </>
    );
}
