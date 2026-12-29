"""Build the item-by-item classification manifest for the supplied CTown export."""
import collections
import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
source = json.loads((root / 'database/data/ctown-catalog.json').read_text(encoding='utf-8-sig'))
reviewed = {}
for product in source['products']:
    membership = product['categoryMemberships'][0]
    reviewed[product['id']] = {
        'title': product['title'],
        'categorySlug': membership['categorySlug'],
        'subcategorySlug': membership['subcategorySlug'],
    }

def assign(indices, category, subcategory):
    for index in indices:
        reviewed[source['products'][index]['id']].update(
            categorySlug=category, subcategorySlug=subcategory)

# Fresh produce, herbs, preserved fruit and pantry ingredients.
assign([50, 57, 58, 59, 68, 73, 81, 134, 135], 'fruit-veg', 'herbs-leafy-greens')
assign([135], 'fruit-veg', 'fresh-vegetables')
assign([75], 'frozen-food', 'fruit-and-veg')
assign([80], 'cooking-baking', 'pizza-pasta-sauces')
assign([83], 'canned-jarred', 'canned-vegetables')
assign([120], 'coffee-tea', 'tea')
assign([121], 'canned-jarred', 'canned-fruit')
assign([1202], 'fruit-veg', 'fresh-vegetables')

# Bread stays in bakery; confectionery and cookies have their own aisles.
assign([168], 'bakery', 'buns-rolls')
assign([180, 279], 'bakery', 'gluten-free')
assign([227, 278], 'bakery', 'toast')
assign([226, 228, 229], 'bakery', 'sweet-bakes')
assign([230, 280], 'bakery', 'buns-rolls')
assign([236, 239, 241, 242], 'snacks-chocolate', 'candy-gums')
assign([264, 342], 'snacks-chocolate', 'biscuits-wafers')
assign([273], 'bakery', 'gluten-free')
assign([467], 'snacks-chocolate', 'rice-cakes-others')
assign([477, 1296], 'protein-special-diet', 'protein')

# All cheese and labneh belong to dairy, including items previously under deli.
for index in range(319, 370):
    product = source['products'][index]
    name = product['title'].lower()
    if index == 342:
        continue
    subcategory = 'yoghurts-labneh' if any(word in name for word in ['labneh', 'labaneh', 'labane']) else 'cheese'
    assign([index], 'dairy-eggs', subcategory)
assign([302], 'poultry-meat-seafood', 'lamb-goat')
assign([304], 'deli', 'deli-cuts')
assign([313], 'poultry-meat-seafood', 'beef-veal')
assign([315], 'frozen-food', 'meat')
assign([436, 437, 463, 464, 465, 466, 476], 'canned-jarred', 'canned-meat')
assign(range(504, 515), 'breakfast-food', 'spreads')
assign([515], 'condiments', 'spices-seasonings')
assign([743], 'personal-care', 'skin-body-care')
assign([862], 'milk', 'long-life-milk')
assign([870], 'ice-cream', 'cups-tubs')
assign([883, 884, 885], 'dairy-eggs', 'chilled-desserts')
assign([909, 912, 913, 915, 928, 931, 953, 960], 'cooking-baking', 'baking-ingredients')

# Frozen foods: separate uncooked poultry/meat from mixed prepared meals,
# pastry sheets, vegetables and seafood. Canned and chilled items are excluded.
assign([1005, 1013, 1017], 'ready-to-eat', 'starters-sides')
assign([1015], 'ready-to-eat', 'starters-sides')
assign([1019, 1020, 1022, 1033, 1041, 1054, 1083, 1086, 1096, 1101,
        1103, 1107, 1109, 1114, 1124, 1128, 1156, 1161, 1163, 1174, 1175], 'deli', 'deli-cuts')
assign([1108, 1129, 1130, 1131, 1132, 1133, 1183], 'frozen-food', 'bakery-desserts')
assign([1162, 1166], 'cooking-baking', 'pastas')
assign([1208, 1214, 1218, 1222, 1225, 1246], 'canned-jarred', 'canned-vegetables')
assign([1254], 'canned-jarred', 'canned-fruit')
assign([1264, 1265, 1266, 1267, 1268, 1269, 1270, 1275], 'frozen-food', 'ready-meals')
assign([1306, 1307], 'poultry-meat-seafood', 'fish-seafood')

valid = {category['slug']: {sub['slug'] for sub in category['subCategories']}
         for category in source['categories']}
for entry in reviewed.values():
    assert entry['subcategorySlug'] in valid[entry['categorySlug']], entry
assert len(reviewed) == len(source['products'])

output = root / 'database/data/ctown-classification.json'
output.write_text(json.dumps(reviewed, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
changes = sum(reviewed[p['id']]['categorySlug'] != p['categoryMemberships'][0]['categorySlug']
              or reviewed[p['id']]['subcategorySlug'] != p['categoryMemberships'][0]['subcategorySlug']
              for p in source['products'])
print(f'Reviewed {len(reviewed)} items; corrected {changes} category/subcategory assignments.')
print(json.dumps(collections.Counter(entry['categorySlug'] for entry in reviewed.values()), indent=2))
