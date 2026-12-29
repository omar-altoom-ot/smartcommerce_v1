# SmartCommerce API v1 (implemented subset)

These routes run under Laravel's `web` middleware and share the existing session and CSRF protection. JSON requests should send `Accept: application/json`. Catalog requests may send `Accept-Language: ar` or `en`; all other values fall back to English. Responses set `Content-Language` and `Vary: Accept-Language`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/bootstrap` | Store settings, safe session user fields, resolved locale. Store contact email is omitted for signed-in users. |
| GET | `/api/v1/home` | Categories, featured products, and new arrivals for the React landing page. |
| GET | `/api/v1/categories` | Localized categories and active product counts. |
| GET | `/api/v1/products` | Paginated localized catalog. Filters: `search`, `category`, `min_price`, `max_price`, `in_stock`, `sort`. Search matches legacy fields and both translation languages. |
| GET | `/api/v1/products/{id}` | One active localized product. |
| POST | `/api/v1/contact` | Guest contact message, validated and rate limited. Signed-in users receive 403. |

Product and category resources prefer the requested locale, then English, then the legacy value, then another available translation. IDs, prices, stock, and slugs stay on the original records. Historical order snapshots are unaffected.

Authenticated routes use Sanctum and the same-origin session. Mutations need CSRF protection. Cart and wishlist mutations and order cancellation return 204 on success.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/session` | Current account |
| GET, DELETE | `/api/v1/cart` | Read basket with server subtotal in cents, or empty it |
| POST | `/api/v1/cart/add` | Add product_id and quantity |
| PATCH, DELETE | `/api/v1/cart/items/{id}` (PATCH), `/api/v1/cart/remove/{id}` (DELETE) | Change quantity or remove an owned line |
| GET, POST | `/api/v1/wishlist` | Read favorites or add a product_id |
| DELETE | `/api/v1/wishlist/{id}` | Remove an owned favorite |
| GET | `/api/v1/orders`, `/api/v1/orders/{id}` | Own orders and historical line items |
| PATCH | `/api/v1/orders/{order}/cancel` | Cancel an eligible order |
| GET, POST | `/api/v1/support-chat` | Customer thread. GET accepts after, POST accepts body |
| GET | `/api/v1/admin/support-chat` | Administrator inbox |
| POST | `/api/v1/admin/translations/draft` | Admin only. Send type (product or category), target (ar or en), name and optional detail. Returns an editable draft without saving. |
| GET, POST | `/api/v1/admin/support-chat/{customer}` | Administrator thread with the same polling contract |
