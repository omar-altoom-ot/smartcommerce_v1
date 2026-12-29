import React from 'react';
import { createRoot } from 'react-dom/client';
import Application from './Application';
import { AuthProvider } from './context/AuthContext';
import { LanguageProvider } from './context/LanguageContext';
import { ThemeProvider } from './context/ThemeContext';
import './i18n';
import './styles/react.css';

const mount = document.getElementById('smartcommerce-react');
if (mount) {
    createRoot(mount).render(<LanguageProvider><ThemeProvider><AuthProvider><Application mount={mount} /></AuthProvider></ThemeProvider></LanguageProvider>);
}
