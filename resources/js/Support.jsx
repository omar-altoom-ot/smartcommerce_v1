import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { poll, send } from './api/support';
import Icon from './components/common/Icon';

function usePolling(path, inbox = false) {
    const [rows, setRows] = useState(null);
    const [failed, setFailed] = useState(false);
    useEffect(() => {
        const controller = new AbortController();
        let timer, after = 0;
        async function read() {
            let delay = inbox ? 6000 : 2000;
            try {
                const data = await poll(path, after, controller.signal);
                if (controller.signal.aborted) return;
                if (!Array.isArray(data)) throw Error();
                if (inbox) setRows(data);
                else {
                    const next = data.filter(row => row.id > after);
                    if (next.length) after = next.at(-1).id;
                    setRows(old => next.length ? [...(old || []), ...next] : old || []);
                    if (data.length === 200) delay = 0;
                }
                setFailed(false);
            } catch (error) {
                if (controller.signal.aborted) return;
                setFailed(true);
                if ([401,403,404].includes(error.response?.status)) return;
                delay = 10000;
            }
            timer = setTimeout(read, delay);
        }
        read();
        return () => { clearTimeout(timer); controller.abort(); };
    }, [path, inbox]);
    return { rows, failed };
}

function Inbox({ id }) {
    const { t } = useTranslation();
    const { rows, failed } = usePolling('/admin/support-chat', true);
    return <aside className="panel support-panel">
        <h2 className="support-inbox-title">{t('chat.inbox')}</h2>
        {failed ? <p role="alert">{t('chat.failed')}</p> : !rows?.length && <p>{t(rows ? 'chat.empty' : 'chat.loading')}</p>}
        <ul>{rows?.map(person => <li key={person.id}><a dir="auto" aria-current={String(person.id) === id ? 'page' : undefined} href={'/admin/support-chat/'+person.id}>{person.name}</a></li>)}</ul>
        <a className="support-archive" href="/admin/messages">{t('chat.archive')}</a>
    </aside>;
}

function Conversation({ admin, id, heading }) {
    const { t } = useTranslation();
    const path = admin ? '/admin/support-chat/'+id : '/support-chat';
    const { rows, failed } = usePolling(path);
    const [body, setBody] = useState('');
    const [pending, setPending] = useState(false);
    const [error, setError] = useState(false);
    const log = useRef(null);
    const follow = useRef(true);
    useEffect(() => {
        if (follow.current) log.current.scrollTop = log.current.scrollHeight;
    }, [rows]);
    async function submit(event) {
        event.preventDefault();
        if (pending || !body.trim()) return;
        setPending(true);
        setError(false);
        try {
            await send(path, body);
            follow.current = true;
            setBody('');
        } catch { setError(true); }
        finally { setPending(false); }
    }
    return <section className="panel support-panel">
        <header className="support-thread-head"><h2 dir="auto">{admin ? heading : t('chat.store')}</h2></header>
        <div className="support-log" role="log" ref={log} onScroll={({currentTarget: el}) => { follow.current = el.scrollHeight-el.scrollTop-el.clientHeight < 50; }}>
            {!failed && !rows?.length && <p className="support-start">{t(rows ? 'chat.start' : 'chat.loading')}</p>}
            {rows?.map(row => <p key={row.id} className={'support-bubble'+(Boolean(Number(row.from_admin)) === admin ? ' is-own' : '')}><bdi>{row.body}</bdi></p>)}
        </div>
        {(error || failed) && <p role="alert">{t(error ? 'chat.unsent' : 'chat.failed')}</p>}
        <form className="support-compose" onSubmit={submit}>
            <textarea className="textarea" dir="auto" required maxLength={3000} disabled={pending} aria-label={t('chat.write')} placeholder={t('chat.write')} value={body} onChange={e=>setBody(e.target.value)} />
            <button className="button button-primary" disabled={pending || !body.trim()}><Icon name="send" size={18} />{t('chat.send')}</button>
        </form>
    </section>;
}

export default function Support({ config }) {
    const { t } = useTranslation();
    const admin = config.admin === '1';
    const thread = <Conversation {...config} admin={admin}/>;
    const title = <h1 className="support-title">{t('chat.title')}</h1>;
    return admin ? <>{title}<div className="support-layout"><Inbox id={config.id}/>{config.id ? thread : <p className="support-empty">{t('chat.select')}</p>}</div></>
        : <section className="section container support-customer">{title}{thread}</section>;
}
