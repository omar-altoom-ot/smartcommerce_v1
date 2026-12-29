# Semantic icon system

The storefront, admin, authentication and React dialogs share a 24-unit SVG icon set with consistent strokes. The project logo and uploaded product images are preserved.

| Meaning | Icon |
| --- | --- |
| Basket | Shopping basket |
| Wishlist | Heart |
| Order history / saved shopping lists | Clipboard / checklist |
| Notifications / admin activity | Bell |
| Live support | Headset |
| Conversations | Chat bubble |
| Categories | Group of shapes |
| Reviews | Review bubble with star |
| AI assistant | Robot |
| Store settings | Gear |
| Appearance preferences | Sliders |
| Low stock | Package with minus sign |
| Send | Paper plane |
| Delete / cancel | Trash / undo |
| Success / failure feedback | Circle check / circle alert |

Source: `resources/data/ui-icons.json`. Run `python scripts/build-ui-icons.py` after editing the catalog to validate and regenerate `public/images/ui-icons.svg` and the catalog SVG illustrations.

Blade renders through `components.icon` and React through `components/common/Icon.jsx`. Navigation arrows mirror in Arabic; objects such as the basket, truck and clock keep their orientation. Decorative SVGs stay hidden from assistive technology; existing button labels remain.

Legacy demo thumbnails are resolved by product name through `ProductVisual`, so a chocolate bar no longer shows a pantry bag, and courgettes no longer show apples. Only the known built-in demo image paths and missing images use this fallback. Uploaded paths and external images are returned unchanged; database values are never rewritten.

Verification: 77 PHP tests (813 assertions), 6 frontend tests and the Vite production build pass. All 59 current catalog products resolve to available matching illustrations. Browser checks cover shared SVG rendering, cart/dialog icons, password icon toggling, RTL navigation arrows, mobile layout, and preservation of the existing basket.
