import React, { useState } from 'react';
import { money } from '../utils';

export function Modal({ title, onClose, children, wide }) {
    return (
        <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
            <div className={`modal ${wide ? 'modal-wide' : ''}`} role="dialog" aria-modal="true">
                <div className="modal-header">
                    <h3>{title}</h3>
                    <button className="btn-icon" onClick={onClose} aria-label="Cerrar">✕</button>
                </div>
                <div className="modal-body">{children}</div>
            </div>
        </div>
    );
}

export function Alert({ type = 'error', children }) {
    if (!children) return null;
    return <div className={`alert alert-${type}`}>{children}</div>;
}

export function Stat({ label, value, hint, tone }) {
    return (
        <div className="stat">
            <div className="stat-label">{label}</div>
            <div className={`stat-value ${tone ? 'tone-' + tone : ''}`}>{value}</div>
            {hint && <div className="stat-hint">{hint}</div>}
        </div>
    );
}

export function Field({ label, children, hint }) {
    return (
        <label className="field">
            <span>{label}</span>
            {children}
            {hint && <small className="muted">{hint}</small>}
        </label>
    );
}

export function Empty({ children }) {
    return <div className="empty">{children}</div>;
}

/**
 * Gráfica de barras de una sola serie (montos por día).
 * Barras finas con extremo redondeado, eje recesivo, tooltip al pasar el cursor.
 */
export function BarChart({ data, label = 'Ventas', height = 180 }) {
    const [hover, setHover] = useState(null);
    const max = Math.max(1, ...data.map((d) => d.value));
    return (
        <div className="barchart" role="img" aria-label={`${label} por día`}>
            <div className="barchart-plot" style={{ height }}>
                {[1, 0.5].map((f) => (
                    <div key={f} className="barchart-grid" style={{ bottom: `${f * 100}%` }}>
                        <span>{money(max * f)}</span>
                    </div>
                ))}
                {data.map((d, i) => (
                    <div
                        key={d.key}
                        className="barchart-col"
                        onMouseEnter={() => setHover(i)}
                        onMouseLeave={() => setHover(null)}
                    >
                        <div className="barchart-bar" style={{ height: `${(d.value / max) * 100}%` }} />
                        {hover === i && (
                            <div className="tooltip">
                                <strong>{d.label}</strong>
                                <div>{label}: {money(d.value)}</div>
                            </div>
                        )}
                    </div>
                ))}
            </div>
            <div className="barchart-axis">
                {data.map((d, i) => (
                    <span key={d.key}>{data.length <= 10 || i % 5 === 0 ? d.short : ''}</span>
                ))}
            </div>
        </div>
    );
}
