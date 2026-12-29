import catalog from '../../../data/ui-icons.json';

export default function Icon({ name, size = 20, className = '' }) {
    const resolved = catalog.aliases[name] || name;
    const icon = catalog.icons[resolved] ? resolved : 'circle-help';
    const directional = catalog.directional.includes(icon) ? 'icon--directional' : '';
    return <svg className={`icon icon--${icon} ${directional} ${className}`} data-icon={icon} width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false">
        <use href={`/images/ui-icons.svg#${icon}`} />
    </svg>;
}
