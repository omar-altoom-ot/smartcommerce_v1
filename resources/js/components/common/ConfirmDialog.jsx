import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import Icon from './Icon';

function successLocation(form) {
    const pathname = new URL(form.action).pathname;
    if (pathname.startsWith('/api/admin/products')) return '/admin/products';
    if (pathname.startsWith('/api/admin/categories')) return '/admin/categories';
    if (pathname.startsWith('/api/admin/reviews')) return '/admin/reviews';
    if (pathname.startsWith('/api/admin/messages')) return '/admin/messages';
    return window.location.href;
}

export default function ConfirmDialog() {
    const { t } = useTranslation();
    const [target, setTarget] = useState(null);
    const [busy, setBusy] = useState(false);
    const [toast, setToast] = useState(null);
    const cancelRef = useRef(null);
    const confirmRef = useRef(null);

    useEffect(() => {
        function intercept(event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirmKey || event.defaultPrevented) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            setTarget({ form, trigger: event.submitter || document.activeElement, key: form.dataset.confirmKey,
                name: form.dataset.confirmName || '', kind: form.dataset.confirmKind || 'delete' });
        }
        document.addEventListener('submit', intercept, true);
        return () => document.removeEventListener('submit', intercept, true);
    }, []);

    useEffect(() => { if (target) cancelRef.current?.focus(); }, [target]);

    function close() {
        if (busy) return;
        const trigger = target?.trigger;
        setTarget(null);
        requestAnimationFrame(() => trigger?.focus?.());
    }

    useEffect(() => {
        if (!target) return;
        function keys(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
            if (event.key === 'Tab') {
                const first = cancelRef.current;
                const last = confirmRef.current;
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
            }
        }
        document.addEventListener('keydown', keys);
        return () => document.removeEventListener('keydown', keys);
    }, [target, busy]);

    async function confirm() {
        if (!target || busy) return;
        setBusy(true);
        try {
            const response = await fetch(target.form.action, {
                method: 'POST',
                redirect: 'error',
                body: new FormData(target.form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            setTarget(null);
            setToast({ type: 'success', text: t(target.kind === 'cancel' ? 'dialogs.cancelSuccess' : 'dialogs.deleteSuccess') });
            const destination = successLocation(target.form);
            window.setTimeout(() => {
                if (destination === window.location.href) window.location.reload();
                else window.location.assign(destination);
            }, 1000);
        } catch {
            setToast({ type: 'error', text: t(target.kind === 'cancel' ? 'dialogs.cancelError' : 'dialogs.deleteError') });
            setBusy(false);
        }
    }

    return <>
        {target && <div className="sc-dialog-backdrop" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) close(); }}>
            <div className="sc-dialog" role="alertdialog" aria-modal="true" aria-labelledby="sc-dialog-title" aria-describedby="sc-dialog-description">
                <div className="sc-dialog-icon" aria-hidden="true"><Icon name={target.kind === 'cancel' ? 'undo' : 'trash'} size={28} /></div>
                <h2 id="sc-dialog-title">{t(target.kind === 'cancel' ? 'dialogs.cancelTitle' : 'dialogs.deleteTitle')}</h2>
                <p id="sc-dialog-description" dir="auto">{t(`dialogs.${target.key}`, { name: target.name })}</p>
                <div className="sc-dialog-actions">
                    <button ref={cancelRef} type="button" className="button button-secondary" onClick={close} disabled={busy}>{t('dialogs.cancel')}</button>
                    <button ref={confirmRef} type="button" className="button button-danger" onClick={confirm} disabled={busy}>{busy ? t('dialogs.processing') : t(target.kind === 'cancel' ? 'dialogs.confirmCancel' : 'dialogs.delete')}</button>
                </div>
            </div>
        </div>}
        {toast && <div className={`sc-delete-toast sc-delete-toast-${toast.type}`} role={toast.type === 'error' ? 'alert' : 'status'}>
            <Icon name={toast.type === 'error' ? 'circle-alert' : 'circle-check'} size={20} /> {toast.text}<button type="button" onClick={() => setToast(null)} aria-label="Dismiss"><Icon name="close" size={18} /></button>
        </div>}
    </>;
}
