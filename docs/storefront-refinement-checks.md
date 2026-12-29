# Storefront refinements

The existing forest/cream palette, typography, original catalog values and administration workflow are preserved. A pre-edit snapshot is saved under `storage/app/repair-backups/`.

| Request | Implementation |
| --- | --- |
| 1 | `/ai-shop` is a dedicated assistant page. The landing hero contains a compact input that carries its prompt to the full page. |
| 2 | Balanced hero, section spacing and image sizes; compact product cards in four desktop columns and two mobile columns. |
| 3 | Popular dishes appear only on the assistant page and fill the prompt without automatically submitting. |
| 4 | A shared locale cookie synchronizes Blade and React. Reviewed translation rows take precedence; legacy catalog display translations cover the existing products without rewriting their source values. In-progress assistant and hero prompts survive language changes. |
| 5 | Results use a card grid and a sticky sidebar containing both help panels on desktop; the sidebar returns to normal flow on mobile. |
| 6 | Customer basket, result groups, recent orders, orders, saved lists, order items and notifications display as cards. Administration tables are unchanged. |
| 7 | A generated transparent basket/leaf/checkmark logo replaces the brand star in the storefront, authentication pages, administration branding and footer, including the favicon. See `brand-logo.md`. |
| 8 | Meal and individual-item modes have separate examples, hints and quantity controls. English and Arabic simple grocery lists match the existing catalog. |
| 9 | Customer live support moves from the navbar to a fixed button on the right; it becomes a compact icon on mobile. |
| 10 | Hidden loading elements stay hidden after initial load, successful filtering, failure and aborted requests. |
| 11 | The stock-only checkbox is removed. Old storefront URLs cannot silently reactivate it. |
| 12 | Cart quantities save automatically, serialize rapid changes, update totals and restore the saved quantity on failure. Checkout waits for pending saves. |
| 13 | Cart and wishlist removal use labeled trash icons; existing confirmation dialogs remain. |
| 14 | The basket summary no longer contains the cash-on-delivery-only label. |

## Verification

- PHP feature/unit suite: 73 tests, 608 assertions.
- Frontend suite: 6 tests, including serialized cart saves, rejected quantities, failed list requests and out-of-order responses.
- Vite production build succeeds.
- Browser checks: English and Arabic, desktop and 390 px mobile; light and dark appearance.
- Checked hero size, prompt handoff, both assistant modes, dish selection, translated catalog, English product search, filtering completion, saved results and alternative totals, cart autosave and totals, removal dialog cancellation, support navigation, order cards/details, account cards and notification cards.
- Verified no horizontal page overflow on the checked mobile pages and no Arabic UI/catalog text in the checked English pages. Customer-entered prompts, names and messages remain as entered.
- The existing customer basket quantity was restored after the autosave check. No order, payment or chat message was submitted during browser checks.

For a newly added catalog entry, save reviewed translations through the existing editor. Source values remain intact; missing English text uses a neutral fallback rather than displaying Arabic inside the English catalog.
