import React, { useState } from 'react';
import { Navigate, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../../auth';
import { errorMessage } from '../../api';
import { Alert, Field } from '../../components/ui';

export default function Login() {
    const { login, user } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    if (user) return <Navigate to="/admin" replace />;

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        try {
            await login(email, password);
            navigate(location.state?.from?.pathname || '/admin', { replace: true });
        } catch (err) {
            setError(errorMessage(err));
            setBusy(false);
        }
    };

    return (
        <div className="center-screen">
            <form className="card login-card form" onSubmit={submit}>
                <h2>StockFlow</h2>
                <p className="muted">Ingresa al panel de administración</p>
                <Alert>{error}</Alert>
                <Field label="Correo">
                    <input className="input" type="email" required autoFocus value={email} onChange={(e) => setEmail(e.target.value)} />
                </Field>
                <Field label="Contraseña">
                    <input className="input" type="password" required value={password} onChange={(e) => setPassword(e.target.value)} />
                </Field>
                <button className="btn btn-primary btn-block" disabled={busy}>{busy ? 'Ingresando…' : 'Ingresar'}</button>
            </form>
        </div>
    );
}
