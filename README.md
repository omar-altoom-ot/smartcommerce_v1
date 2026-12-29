# SmartCommerce

React also powers customer and administrator support threads, destructive action dialogs and the bilingual catalog editor. Draft generation uses the existing server-side OPENROUTER_API_KEY. Review the preview and save the parent form to persist it. An empty language section preserves existing translations.

For a homepage fallback, route GET / to HomeController::legacyIndex and restore the home entry in the dishes.js condition in layouts/user.blade.php. Keep both translation tables when reverting code. Restore dumps only into a separate database for comparison before switching connections.

## React migration status (December 2026)

The landing page now mounts React from `resources/js/app.jsx`, while the existing Laravel Blade pages still serve browsing, checkout, accounts, support, and administration. React Router, Axios, Context, and i18next are installed. The landing page fetches categories and products from the same-origin `/api/v1` catalog API. This is a progressive migration; the frontend is **not yet fully migrated**.

Use PHP 8.4.15 from WampServer for Artisan and Composer. The default CLI PHP 8.3.36 is too old for the installed dependencies. On this Windows workstation:

```powershell
rtk proxy npm install
rtk proxy npm run dev
rtk proxy npm run build
rtk proxy npm run test:frontend
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan test
```

Before adding translation tables to another MySQL environment, verify the connection, make a dump, then run the incremental migration and backfill:

```powershell
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan migrate:status
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan smartcommerce:backup-database
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan migrate
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan smartcommerce:backfill-catalog --dry-run
rtk proxy C:\wamp64\bin\php\php8.4.15\php.exe artisan smartcommerce:backfill-catalog
```

The backup command uses `MYSQLDUMP_BINARY` if WampServer is installed in another location. Dumps live under `storage/app/private/backups/` and are excluded from Git. The backfill copies only names with a clear Arabic or Latin script into the corresponding locale row. It does not translate missing languages or replace reviewed translations. See [API v1 documentation](docs/api-v1.md).

متجر بقالة باستخدام Laravel 12 وHTML/CSS/JavaScript بدون frontend framework.

## تنظيم الكود

- `app/Models`: الجداول والعلاقات باستخدام Eloquent.
- `app/Http/Controllers/User`: المتجر، الكارت، الطلبات، المفضلة والبروفايل.
- `app/Http/Controllers/Admin`: المنتجات، المخزون، التصنيفات، الطلبات والعملاء.
- `app/Services/OpenRouterService.php`: إرسال طلب Smart List إلى OpenRouter والتحقق من الرد.
- `resources/views/layouts`: قالب مشترك للمتجر وقالب للأدمن. حالياً التنقل بواسطة Laravel وBlade، وليس SPA.
- `public/css/pages` و`public/js/pages`: ملفات الصفحات المنفصلة، مع تنسيقات مشتركة في commerce.css.

## التشغيل

1. تثبيت الاعتماديات باستخدام `composer install` إذا لم يكن مجلد vendor موجوداً.
2. انسخ `.env.example` إلى `.env` فقط عند إعداد نسخة جديدة؛ لا تستبدل إعدادات نسخة موجودة.
3. نفّذ `php artisan key:generate` عند إعداد نسخة جديدة.
4. أنشئ قاعدة MySQL 8.0.16+ باسم smartcommerce واضبط DB_* في `.env`. المثال يستخدم MySQL. نسخة التطوير السابقة يمكن أن تستمر باستخدام SQLite.
5. نفّذ `php artisan migrate` لإضافة الجداول، بدون حذف بيانات المستخدمين.
6. اختياري: `php artisan db:seed` يضيف منتجات تجريبية بأسعار غير حقيقية، ولا يغيّر المنتجات الموجودة ويضيف حسابات تجربة محلية عبر DemoSeeder.
7. أنشئ الأدمن عبر `php artisan app:create-admin`. الأمر يسأل عن الاسم والإيميل وكلمة المرور بشكل مخفي؛ لا توجد كلمة مرور افتراضية.
8. شغّل `php artisan serve --host=127.0.0.1 --port=8026` ثم افتح http://127.0.0.1:8026.

## إعداد OpenRouter

1. أنشئ مفتاح API في [OpenRouter](https://openrouter.ai/settings/keys).
2. أضف المفتاح إلى `.env` ثم نفّذ `php artisan config:clear`. تستخدم Smart List المسار المجاني `openrouter/free`.

```dotenv
OPENROUTER_API_KEY=
OPENROUTER_TIMEOUT=90
OPENROUTER_MAX_CATALOG=100
```

تستخدم Smart List واجهة OpenRouter Chat Completions مع وضع JSON. يرسل Laravel نص الطلب وبيانات المنتجات المتاحة إلى OpenRouter ويستخدم أسعار قاعدة البيانات بعد التحقق من الرد. إذا احتاجت الوصفة عدد أشخاص، يظهر سؤال قبل النتائج.

عند ترك `OPENROUTER_API_KEY` فارغًا، تعمل المطابقة التجريبية المحلية. [تفاصيل المسار المجاني](https://openrouter.ai/openrouter/free)

## دورة الشراء

تصفح/Smart List ← اختيارات وكميات ← كارت ← Checkout ← طلب جديد ← تجهيز ← إتمام التسليم.

الكارت محفوظ لكل مستخدم. الأسعار تحسب من السيرفر بوحدة صحيحة للأجزاء النقدية. عند إكمال الطلب تستخدم transaction مع قفل الكارت والمنتجات للتحقق من المخزون وخصمه، وحفظ snapshots للأسماء والأسعار وبيانات التواصل. يمنع الطلب المكرر بعد تفريغ الكارت. رفض الطلب يعيد المخزون مرة واحدة فقط. تفاصيل الطلب تحدث الحالة تلقائياً كل 20 ثانية.

السكيما تحتوي 11 جدول أعمال حسب الملخص، بالإضافة لجداول Laravel مثل sessions وcache وjobs. قيود CHECK الإضافية تعمل على MySQL؛ اختبارات SQLite تعتمد على validation للكميات والأسعار.

## المتاح وحدود هذه المرحلة

المتاح: التسجيل والدخول، حماية الأدمن، استعادة كلمة المرور، البروفايل، كتالوج وبحث وفلترة، منتجات ومخزون وتصنيفات، كارت، Wishlist، إنشاء طلب ومتابعته، إدارة الطلبات والعملاء، إحصائيات أولية، Smart List وسجل القوائم.

- الدفع النقدي فقط. الدفع بالكرت معطّل حتى ربط provider؛ لا نخزن بيانات بطاقات ولا نعتبر طلباً مدفوعاً بلا دليل دفع.
- الضريبة ورسوم التوصيل صفر حالياً بشكل صريح، حتى تحديد قواعد المتجر.
- حالات السكيما محفوظة، لكن لا يوجد دور أو صفحة أو نظام لعامل التوصيل.
- واجهات المحفظة والوصفات المحفوظة وإدارة الوصفات والإشعارات وإعدادات المتجر لم تربط بجداول جديدة؛ ليست ضمن السكيما المرفقة.
- location عنوان افتراضي واحد؛ لا يوجد جدول عناوين متعددة في السكيما الحالية.
- البريد يحتاج إعداد MAIL_* لإرسال روابط reset فعلياً؛ mailer الافتراضي log للتطوير.
- التعريب الكامل وRTL، التحميل الجزئي داخل shell، الإلغاء من الزبون وأسبابه، الكوبونات والتقييمات ليست منفذة في هذه المرحلة.
- الخصوصية والشروط تحتاج نص المتجر النهائي قبل الإطلاق.

## الاختبارات

`php artisan test`

قاعدة الاختبار SQLite بالذاكرة، منفصلة عن قاعدة المشروع. تغطي الصلاحيات، ملكية البيانات، حدود المخزون، snapshots، التراجع عند الفشل، المفضلة، OpenRouter المحاكى واستعادة كلمة المرور. اختبارات الأقفال المتزامنة وقيود CHECK على MySQL تحتاج بيئة MySQL منفصلة قبل النشر.

## معاينة الفرونت والبيانات التجريبية

تم توحيد الألوان والكروت والنماذج ولوحة الأدمن. صفحة المتجر وDiscover تدعمان الباجينيشن والفلترة بالـfetch بدون إعادة تحميل، مع دائرة تحميل أثناء الطلب ورسالة عند الفشل. القوائم والروابط تعمل أيضاً عند تعطيل JavaScript. تحترم الحركات prefers-reduced-motion.

تشغيل البيانات التجريبية: php artisan db:seed --class=DemoSeeder

يضيف DemoSeeder محلياً 48 منتجاً في 8 تصنيفات، و36 طلباً، و12 عميلاً، وحساب أدمن. حساب العميل الرئيسي لديه 18 طلباً وكارت ومفضلة وسجل AI. مع الكتالوج السابق يصبح المجموع 59 منتجاً. إعادة التشغيل لا تكرر السجلات ولا تخصم المخزون ثانية. الرسومات التوضيحية محلية في public/images/demo. الأسعار والبيانات للتجربة فقط.

| الحساب | البريد | كلمة المرور |
| --- | --- | --- |
| زبون تجريبي | demo.customer@example.test | DemoShop2026! |
| أدمن تجريبي | demo.admin@example.test | DemoShop2026! |

حسابات التجربة تنشأ فقط في local/testing. لا يتم تغيير كلمة مرور حساب موجود عند إعادة الـseeding. لتجربة التحميل ومعالجة الفشل والنقرات المتتالية: node --test tests/Frontend/lists.test.cjs.
