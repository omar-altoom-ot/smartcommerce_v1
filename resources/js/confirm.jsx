import React from 'react';
import { createRoot } from 'react-dom/client';
import i18n from './i18n';
import ConfirmDialog from './components/common/ConfirmDialog';
import Support from './Support';
import CatalogEditor from './CatalogEditor';
import './styles/confirm.css';

window.addEventListener('smartcommerce:language', (event) => {
    i18n.changeLanguage(event.detail === 'ar' ? 'ar' : 'en');
});

const mount = document.getElementById('smartcommerce-confirm');
if (mount) createRoot(mount).render(<ConfirmDialog />);
const chat = document.getElementById('chat-root');
const editor = document.getElementById('catalog-editor');
if (editor) createRoot(editor).render(<CatalogEditor mount={editor}/>);
if (chat) createRoot(chat).render(<Support config={chat.dataset}/>);
