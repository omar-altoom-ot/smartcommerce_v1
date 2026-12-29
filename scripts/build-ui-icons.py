"""Regenerate shared SVG assets from the canonical icon catalog (no dependencies)."""
from pathlib import Path
import json
import xml.etree.ElementTree as ET

root = Path(__file__).resolve().parent.parent
catalog = json.loads((root / 'resources/data/ui-icons.json').read_text(encoding='utf-8'))
icons = catalog['icons']
for name, markup in icons.items():
    ET.fromstring(f'<svg>{markup}</svg>')
for alias, target in catalog['aliases'].items():
    if target not in icons:
        raise ValueError(f'Unknown icon target for {alias}: {target}')
sprite = '<svg xmlns="http://www.w3.org/2000/svg">\n' + ''.join(
    f'<symbol id="{name}" viewBox="0 0 24 24">{markup}</symbol>\n' for name, markup in icons.items()
) + '</svg>\n'
(root / 'public/images/ui-icons.svg').write_text(sprite, encoding='utf-8')
for name in catalog['catalogIcons']:
    markup = icons[name].replace('var(--surface, white)', '#faf6eb')
    asset = f'<svg xmlns="http://www.w3.org/2000/svg" width="320" height="250" viewBox="0 0 96 75"><rect width="96" height="75" rx="6" fill="#faf6eb"/><ellipse cx="48" cy="65" rx="22" ry="3" fill="#dfe8d7"/><g transform="translate(24 11) scale(2)" fill="none" stroke="#3f654a" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{markup}</g></svg>\n'
    (root / f'public/images/catalog-icons/{name}.svg').write_text(asset, encoding='utf-8')
print(f'Validated and generated {len(icons)} UI icons and {len(catalog["catalogIcons"])} catalog illustrations.')
