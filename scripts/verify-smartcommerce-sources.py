"""Compare incoming SQL catalog identities with JSON without executing SQL."""
import json
import re
import sys
from pathlib import Path

data = json.loads(Path(sys.argv[1]).read_text(encoding='utf-8-sig'))
sql = Path(sys.argv[2]).read_text(encoding='utf-8-sig')
rows = re.findall(r"^\('((?:''|[^'])*)','((?:''|[^'])*)','((?:''|[^'])*)',", sql, re.M)
actual = {tuple(field.replace("''", "'") for field in row) for row in rows}
hex_rows = re.findall(r"^\('((?:''|[^'])*)',CONVERT\(0x([0-9a-fA-F]+) USING utf8mb4\),'((?:''|[^'])*)',", sql, re.M)
actual.update((category.replace("''", "'"), bytes.fromhex(name).decode('utf-8'), slug.replace("''", "'"))
              for category, name, slug in hex_rows)
row_count = len(rows) + len(hex_rows)
expected = {(p['category_slug'], p['name'], p['slug']) for p in data['products']}
if row_count != len(data['products']) or actual != expected:
    print('Counts:', row_count, len(data['products']))
    print('SQL only:', list(actual - expected)[:6])
    print('JSON only:', list(expected - actual)[:6])
    raise SystemExit('SQL/JSON catalog mismatch')
print(f'SQL and JSON match: {row_count} product identities and category assignments.')
