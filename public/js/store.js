/**
 * Storefront + admin UI behaviour.
 *
 * Everything here is progressive enhancement: pages remain usable when this
 * file fails to load. Hooks are declared with data-* attributes in Blade.
 */
(function () {
    'use strict';

    var body = document.body;
    var mobileQuery = window.matchMedia('(max-width: 1080px)');
    var supportsFocusOptions = (function () {
        try {
            var options = Object.defineProperty({}, 'preventScroll', { get: function () { return true; } });
            document.createElement('span').focus(options);
            return true;
        } catch (error) {
            return false;
        }
    })();

    function focusElement(element) {
        if (!element || typeof element.focus !== 'function') return;
        try {
            element.focus(supportsFocusOptions ? { preventScroll: true } : undefined);
        } catch (error) {
            element.focus();
        }
    }

    /* --------------------------------------------------------------------- */
    /* Mobile storefront navigation                                          */
    /* --------------------------------------------------------------------- */

    function initMobileNavigation() {
        var toggle = document.querySelector('[data-menu-toggle]');
        var panel = document.getElementById('mobile-nav');

        if (!toggle || !panel) return;

        function isOpen() {
            return body.classList.contains('mobile-nav-open');
        }

        function setOpen(open, restoreFocus) {
            body.classList.toggle('mobile-nav-open', open);
            panel.hidden = !open;
            panel.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');

            if (open) {
                var first = panel.querySelector('input, a, button');
                if (first) window.setTimeout(function () { focusElement(first); }, 40);
            } else if (restoreFocus) {
                focusElement(toggle);
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!isOpen(), false);
        });

        panel.addEventListener('click', function (event) {
            if (event.target.closest('a')) setOpen(false, false);
        });

        document.addEventListener('click', function (event) {
            if (!isOpen()) return;
            if (panel.contains(event.target) || toggle.contains(event.target)) return;
            setOpen(false, false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                event.preventDefault();
                setOpen(false, true);
            }
        });

        var onBreakpointChange = function () {
            if (!mobileQuery.matches && isOpen()) setOpen(false, false);
        };

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', onBreakpointChange);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(onBreakpointChange);
        }
    }

    /* --------------------------------------------------------------------- */
    /* Admin off-canvas sidebar                                              */
    /* --------------------------------------------------------------------- */

    function initAdminNavigation() {
        var toggle = document.querySelector('[data-admin-toggle]');
        var close = document.querySelector('[data-admin-close]');
        var sidebar = document.getElementById('admin-sidebar');
        var backdrop = document.querySelector('[data-admin-backdrop]');

        if (!toggle || !sidebar) return;

        function isOpen() {
            return body.classList.contains('admin-nav-open');
        }

        function setOpen(open, restoreFocus) {
            body.classList.toggle('admin-nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close admin menu' : 'Open admin menu');

            if (backdrop) {
                backdrop.hidden = !open;
                backdrop.classList.toggle('is-open', open);
            }

            if (open) {
                focusElement(close || sidebar.querySelector('a, button'));
            } else if (restoreFocus) {
                focusElement(toggle);
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!isOpen(), false);
        });

        if (close) {
            close.addEventListener('click', function () {
                setOpen(false, true);
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false, true);
            });
        }

        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a') && mobileQuery.matches) setOpen(false, false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                event.preventDefault();
                setOpen(false, true);
            }
        });

        var onBreakpointChange = function () {
            if (!mobileQuery.matches && isOpen()) setOpen(false, false);
        };

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', onBreakpointChange);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(onBreakpointChange);
        }
    }

    /* --------------------------------------------------------------------- */
    /* Account dropdown (native <details>)                                   */
    /* --------------------------------------------------------------------- */

    function initAccountMenus() {
        var menus = Array.prototype.slice.call(document.querySelectorAll('details.account-menu'));

        if (!menus.length) return;

        menus.forEach(function (menu) {
            var summary = menu.querySelector('summary');
            if (!summary) return;

            menu.addEventListener('toggle', function () {
                if (!menu.open) return;
                menus.forEach(function (other) {
                    if (other !== menu) other.open = false;
                });
            });

            if (summary) {
                summary.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && menu.open) {
                        event.preventDefault();
                        menu.open = false;
                        focusElement(summary);
                    }
                });
            }
        });

        document.addEventListener('click', function (event) {
            menus.forEach(function (menu) {
                if (menu.open && !menu.contains(event.target)) menu.open = false;
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            menus.forEach(function (menu) {
                if (!menu.open) return;
                menu.open = false;
                var summary = menu.querySelector('summary');
                if (summary) focusElement(summary);
            });
        });
    }

    function initAccountPreferences() {
        var language = document.querySelector('[data-language-select]');
        var theme = document.querySelector('[data-theme-select]');
        var root = document.documentElement;
        var translations = {
            "Bakery": "المخبوزات",
            "Dairy": "الألبان",
            "Drinks": "المشروبات",
            "Fresh": "الخضار والفواكه",
            "Frozen": "المجمّدات",
            "Meat": "اللحوم",
            "Pantry": "أساسيات المطبخ",
            "Snacks": "وجبات خفيفة",
            "Shop by aisle": "تسوّق حسب القسم",
            "Explore all categories": "تصفّح كل الأقسام",
            "Featured products": "منتجات مميزة",
            "Shop all products": "تسوّق كل المنتجات",
            "New on the shelves": "وصل حديثًا",
            "See all new arrivals": "شوف كل المنتجات الجديدة",
            "Fresh picks are coming soon.": "منتجات مميزة قريبًا.",
            "New arrivals are on their way.": "المنتجات الجديدة بالطريق.",
            "Our aisles are being prepared. Check back soon.": "عم نجهّز أقسام المتجر. ارجع قريبًا.",
            "Shopping with SmartCommerce": "التسوّق مع SmartCommerce",
            "Add the detail below and we will finish the list.": "أضف التفاصيل بالأسفل حتى نكمّل القائمة.",
            "Every aisle, in one place": "كل الأقسام بمكان واحد",
            "Eight carefully edited aisles — from the morning bakery to the freezer drawer.": "ثمانية أقسام، من المخبوزات الطازجة للمجمّدات.",
            "Cannot find something?": "مش لاقي اللي بدك إياه؟",
            "Tell us what is missing from the shelves.": "احكيلنا شو المنتج اللي بدك نوفّره.",
            "Request a product": "اطلب توفير منتج",
            "Maximum price": "أعلى سعر",
            "Minimum price": "أقل سعر",
            "Milk, rice, bread…": "حليب، رز، خبز…",
            "Name: A–Z": "الاسم أبجديًا",
            "Product filters": "تصفية المنتجات",
            "Reset": "إعادة ضبط",
            "Updating results…": "عم نحدّث النتائج…",
            "Stock is checked again at checkout, so what you see is what we can pack.": "بنتأكد من المخزون مرة ثانية عند إتمام الطلب.",
            "Almost yours": "خطوة أخيرة قبل الطلب",
            "Calculated at checkout": "يُحسب عند إتمام الطلب",
            "Change quantities or remove anything you no longer need.": "عدّل الكميات أو احذف اللي ما بتحتاجه.",
            "Delivery and tax are calculated at checkout.": "التوصيل والضريبة بيتم حسابهم عند إتمام الطلب.",
            "Estimated total": "المجموع التقديري",
            "Items in your basket": "منتجات السلة",
            "Available": "متوفر",
            "Building, street, floor or landmark": "المبنى، الشارع، الطابق أو أقرب معلم",
            "By placing this order you agree to our": "بإتمام الطلب، إنت بتوافق على",
            "Card payment": "الدفع بالبطاقة",
            "Choose how you would like to pay.": "اختَر طريقة الدفع المناسبة إلك.",
            "City": "المدينة",
            "Confirm where the order is going and how you will pay. You can review everything before placing it.": "أكّد عنوان التوصيل وطريقة الدفع. بتقدر تراجع التفاصيل قبل إرسال الطلب.",
            "Contact details": "بيانات التواصل",
            "Final step": "الخطوة الأخيرة",
            "Free": "مجاني",
            "Gate code, preferred time, or anything the driver should know.": "رمز البوابة أو الوقت المفضّل أو أي تفاصيل للسائق.",
            "Need a hand?": "بدك مساعدة؟",
            "Pay securely on Stripe Checkout.": "ادفع بأمان عبر Stripe.",
            "Pay the driver when your order arrives. Available now.": "ادفع للسائق لما يوصلك الطلب.",
            "Phone number": "رقم الهاتف",
            "Please give the driver enough detail to find the door.": "أضف تفاصيل كافية حتى يقدر السائق يوصل لعنوانك.",
            "Postal code": "الرمز البريدي",
            "Street address": "عنوان الشارع",
            "We use these only for this order and delivery updates.": "بنستخدم هالبيانات لتنسيق الطلب وإرسال تحديثات التوصيل.",
            "Your order": "طلبك",
            "terms": "الشروط",
            "privacy policy": "سياسة الخصوصية",
            "Ask a question": "اسألنا",
            "Pay cash on delivery and enjoy.": "ادفع نقدًا عند استلام الطلب.",
            "Prepared": "تم التجهيز",
            "Track this order": "تتبّع الطلب",
            "We check stock and confirm your details.": "بنتحقق من المخزون وبنأكّد تفاصيل طلبك.",
            "We have your order and will confirm it shortly. A receipt has been sent to": "وصلنا طلبك ورح نأكّده قريبًا. أرسلنا الإيصال إلى",
            "What happens next": "الخطوات التالية",
            "What you ordered": "المنتجات اللي طلبتها",
            "Your items are picked and packed.": "بنجهّز منتجاتك وبنغلّفها.",
            "On the way": "بالطريق",
            "Plan the week": "خطّط للأسبوع",
            "Shop again": "تسوّق مرة ثانية",
            "Saved for later": "محفوظ لوقت لاحق",
            "Saved for later.": "محفوظ لوقت لاحق.",
            "Your latest shops and their current status.": "آخر طلباتك وحالتها الحالية.",
            "Nothing saved yet. Tap the heart on any product to keep it here.": "لسه ما حفظت أي منتج. اضغط القلب على أي منتج ليظهر هون.",
            "Describe a meal or a shop and we will match it to real, in-stock products.": "اكتب الأكلة أو شو بدك تشتري، وبنعرض لك المنتجات المتوفرة.",
            "Every list you have built, ready to reopen, reuse or add straight to the basket.": "كل قوائمك السابقة جاهزة للمراجعة وإعادة الاستخدام أو الإضافة للسلة.",
            "Your planning, saved": "قوائمك محفوظة",
            "Updates": "التحديثات",
            "Everything in one thread": "كل التحديثات بمكان واحد",
            "Order progress and store messages, newest first.": "حالة الطلبات ورسائل المتجر، الأحدث أولًا.",
            "Delivery progress": "حالة التوصيل",
            "Method": "طريقة الدفع",
            "Need to change something?": "بدك تعدّل شي؟",
            "Contact the store with your order number and we will help where we can.": "تواصل مع المتجر واذكر رقم طلبك حتى نقدر نساعدك.",
            "Updates appear here as the store moves your order along.": "تحديثات الطلب بتظهر هون مع تقدّمه.",
            "Your order is saved. Delivery tracking will appear here once payment is confirmed.": "طلبك محفوظ. التتبّع بظهر هون بعد تأكيد الدفع.",
            "This order was cancelled and the items were returned to stock. Any payment already taken is marked for refund.": "تم إلغاء الطلب وإرجاع المنتجات للمخزون. إذا تم تحصيل دفعة، فقد سُجّلت للاسترداد.",
            "All": "الكل",
            "Deliver to": "التوصيل إلى",
            "Filter orders by status": "تصفية الطلبات حسب الحالة",
            "From basket to door": "من السلة لباب بيتك",
            "Track a delivery, check what you bought, or reorder a favourite.": "تتبّع التوصيل، راجع مشترياتك، أو اطلبها مرة ثانية.",
            "A great everyday pick": "خيار مناسب للاستخدام اليومي",
            "Bought this product?": "اشتريت هالمنتج؟",
            "Be the first to review this product.": "كن أول من يقيّم هالمنتج.",
            "Decrease quantity": "تقليل الكمية",
            "Increase quantity": "زيادة الكمية",
            "Quantity": "الكمية",
            "Rating": "التقييم",
            "Headline": "عنوان التقييم",
            "Your review": "تقييمك",
            "What did you like or not like?": "شو عجبك أو ما عجبك؟",
            "What shoppers say": "آراء المتسوّقين",
            "Every review is written by a signed-in customer and checked before it appears.": "كل تقييم بيكتبه عميل مسجّل وبيتم مراجعته قبل النشر.",
            "Goes well with": "مناسب مع",
            "Talk to us": "احكي معنا",
            "You might also like": "ممكن يعجبك كمان",
            "per pack": "للعبوة",
            "to share your experience.": "حتى تشارك تجربتك.",
            "A little inspiration": "أفكار للتسوّق",
            "A rolling shelf of new arrivals, reliable staples and products our shoppers keep coming back to.": "تشكيلة بتتجدّد من المنتجات الجديدة والأساسيات والمفضّلات عند متسوّقينا.",
            "Discover something for the week.": "اكتشف شي جديد لهالأسبوع.",
            "Everything here is active and in stock right now.": "كل المنتجات هون متوفرة حاليًا.",
            "Fresh on the shelf": "وصل حديثًا",
            "Ideas for your basket": "أفكار لسلتك",
            "Shop the most popular": "تسوّق الأكثر رواجًا",
            "How this works": "كيف بتشتغل؟",
            "Not quite right?": "بدك نتيجة أدق؟",
            "Add a little more detail — servings, brands or dietary needs — and build a fresh list.": "أضف عدد الأشخاص أو الماركات المفضّلة أو احتياجاتك الغذائية، واعمل قائمة جديدة.",
            "No AI provider is connected, so this is a local catalogue match. Only real, in-stock products are shown; nothing is invented.": "القائمة مبنية على مطابقة محلية مع كتالوج المتجر، وبتعرض المنتجات المتوفرة.",
            "Selected products are added to your basket. You can edit quantities before checkout.": "المنتجات المختارة رح تنضاف لسلتك. بتقدر تعدّل الكميات قبل إتمام الطلب.",
            "Email me a reset link": "أرسل لي رابط إعادة التعيين",
            "Forgot password": "نسيت كلمة المرور",
            "Remembered it?": "تذكّرت كلمة المرور؟",
            "Return to sign in": "ارجع لتسجيل الدخول",
            "Reset links expire after 60 minutes. If you do not see the email, check your spam folder or contact us at": "رابط إعادة التعيين صالح لمدة ٦٠ دقيقة. إذا ما وصلك الإيميل، افحص البريد غير المرغوب فيه أو تواصل معنا على",
            "Demo access": "الدخول التجريبي",
            "Looking after the store?": "بتدير المتجر؟",
            "Open the admin portal": "افتح بوابة الإدارة",
            "Shopper": "متسوّق",
            "Show password": "إظهار كلمة المرور",
            "Already shopping with us?": "عندك حساب معنا؟",
            "By joining you agree to our": "بإنشاء الحساب، إنت بتوافق على",
            "City or neighbourhood": "المدينة أو الحي",
            "Delivery area": "منطقة التوصيل",
            "Start your basket": "ابدأ التسوّق",
            "Use at least 8 characters.": "استخدم ٨ أحرف على الأقل.",
            "and": "و",
            "Set a new password": "عيّن كلمة مرور جديدة",
            "You are resetting the password for": "عم تعيّن كلمة مرور جديدة لـ",
            "Skip to form": "انتقل للنموذج",
            "Skip to content": "انتقل للمحتوى",
            "AI history": "سجل قوائم التسوّق",
            "Mobile": "قائمة الموبايل",
            "Primary": "القائمة الرئيسية",
            "Open menu": "افتح القائمة",
            "Profile": "الملف الشخصي",
            "Account": "الحساب",
            "Breadcrumb": "مسار التنقّل",
            "Home": "الرئيسية",
            "Next page": "الصفحة التالية",
            "Previous page": "الصفحة السابقة",
            "Page 1": "الصفحة الأولى",
            "Pagination": "التنقّل بين الصفحات",
            "Showing": "عرض",
            "of": "من",
            "No reviews yet": "لسه ما في تقييمات",
            "We are here to help": "إحنا هون عشان نساعدك",
            "Talk to a real person.": "تواصل مع فريق الدعم.",
            "Best for order and account questions.": "مناسب للاستفسار عن الطلبات والحساب.",
            "Call during support hours for urgent delivery issues.": "اتصل خلال ساعات الدعم لمشاكل التوصيل المستعجلة.",
            "Fill in the details and we will route it to the right team.": "عبّي التفاصيل وبنوصل رسالتك للفريق المعني.",
            "Include your order number if your question is about a delivery.": "اذكر رقم طلبك إذا استفسارك عن التوصيل.",
            "Order questions, product requests, delivery notes — send a message and we will reply within one working day.": "ابعث لنا استفسارات الطلب أو طلبات المنتجات أو ملاحظات التوصيل، وبنرد خلال يوم عمل.",
            "Storefront pickup is available on request.": "الاستلام من المتجر متاح عند الطلب.",
            "Support hours, Amman time": "ساعات الدعم بتوقيت عمّان",
            "Visit": "زورنا",
            "We never share your details.": "بياناتك بتضل خاصة.",
            "Loading": "جاري التحميل",
            "Dismiss": "إغلاق",
            "Please check the following:": "يرجى مراجعة التالي:",
            "Choose a unique password you do not use elsewhere.": "اختَر كلمة مرور خاصة بهذا الحساب.",
            "Update password": "تحديث كلمة المرور",
            "Used on your account and pre-filled at checkout where possible.": "بنعرضها بحسابك وبنعبّيها مسبقًا عند إتمام الطلب إذا أمكن.",
            "You will stay signed in on this device.": "رح تظل مسجّل دخول على هالجهاز.",
            "Keep your contact details current so orders and updates reach you.": "حدّث معلومات التواصل حتى توصلك الطلبات والتحديثات.",
            "All rights reserved.": "جميع الحقوق محفوظة.",
            "The everyday market, intelligently curated.": "أساسيات يومك، مختارة بعناية.",
            "A calmer way to shop for the things you actually need.": "تسوّق بسهوله كل اللي بتحتاجه.",
            "Your basket, lists and orders — right where you left them.": "سلتك وقوائمك وطلباتك، كلها بمكان واحد.",
            "Save your favourites, build smart lists and checkout in a few clicks whenever you are ready.": "احفظ مفضّلاتك، واعمل قوائم تسوّق، وأكمل طلبك بخطوات بسيطة.",
            "Sign in to reorder favourites, follow deliveries and keep every smart list in one place.": "سجّل دخولك لإعادة طلب مفضّلاتك، وتتبّع التوصيل، وحفظ قوائمك بمكان واحد.",
            "Personal lists and saved favourites": "قوائمك ومنتجاتك المفضّلة",
            "Live order tracking from basket to door": "تتبّع الطلب خطوة بخطوة",
            "Secure account and checkout": "حساب ودفع آمن",
            "JOIN THE MARKET": "انضم للمتجر",

            "Browse groceries": "تصفّح المنتجات",
            "Local delivery": "توصيل محلي",
            "Matched": "متوفر",
            "Search products": "ابحث عن منتجات",
            "Describe what you need": "اكتب اسم الأكلة أو المكونات",
            "Name the dish. We’ll find the ingredients.": "قلّنا شو بدك تطبخ، وإحنا بنجهّز المكونات.",
            "Tell us the dish. We’ll find its ingredients so you can choose what goes in your basket.": "من المنسف للمقلوبة، بنجهّز لك قائمة المكونات وإنت بتختار شو تضيف للسلة.",
            "Mansaf": "منسف",
            "Maqluba": "مقلوبة",
            "Musakhan": "مسخّن",
            "Molokhia": "ملوخية",
            "Popular dishes": "أكلات شائعة",
            "Dishes": "أكلات",
            "Example list": "مثال على القائمة",
            "Lamb, jameed, rice and yogurt": "لحم، جميد، رز ولبن",
            "Name your dish": "اكتب الأكلة",
            "Review your ingredients": "راجع المكونات",
            "Add to your basket": "أضف للسلة",
            "Selected total": "مجموع المنتجات المختارة",
            "Choose an alternative": "اختَر بديلاً",
            "Add all to basket": "أضف كل المختار للسلة",
            "Fresh groceries": "منتجات طازجة",
            "Sign in to build your shopping list.": "سجّل دخولك لتجهيز قائمة مشترياتك.",
            "Fewer servings": "تقليل عدد الأشخاص",
            "More servings": "زيادة عدد الأشخاص",
            "Support": "الدعم",
            "How it works": "كيف بتشتغل؟",

            'Live support': 'الدعم المباشر',
            'Store support': 'دعم المتجر',
            'Conversation': 'المحادثة',
            'Conversations': 'المحادثات',
            'Contact form messages': 'رسائل نموذج التواصل',
            'No conversations yet.': 'ما في محادثات لسه.',
            'Select a conversation to reply.': 'اختر محادثة للرد.',
            'Start the conversation with a message.': 'ابدأ المحادثة برسالة.',
            'Write a message': 'اكتب رسالة',
            'Send': 'إرسال',
            'Could not connect. Try again.': 'تعذّر الاتصال. حاول مرة ثانية.',
            "Store identity": "هوية المتجر",
            "Store name": "اسم المتجر",
            "Contact email": "البريد الإلكتروني للتواصل",
            "Tagline": "العبارة التعريفية",
            "Phone": "الهاتف",
            "Address": "العنوان",
            "Support hours": "ساعات الدعم",
            "Announcement bar": "شريط الإعلانات",
            "Pricing & delivery": "التسعير والتوصيل",
            "Currency": "العملة",
            "Tax rate (%)": "نسبة الضريبة (%)",
            "Order prefix": "بادئة رقم الطلب",
            "Delivery fee": "رسوم التوصيل",
            "Free delivery over": "توصيل مجاني للطلبات فوق",
            "Payments": "المدفوعات",
            "Cash on delivery": "الدفع عند الاستلام",
            "Card disabled": "الدفع بالبطاقة معطّل",
            "AI assistant": "مساعد الذكاء الاصطناعي",
            "Connected": "متصل",
            "Local demo mode": "وضع العرض المحلي",
            "Good to know": "معلومات مفيدة",
            "How the store introduces itself to shoppers.": "كيف يظهر المتجر للمتسوقين.",
            "Shown above the header on every storefront page.": "يظهر فوق رأس الصفحة في كل صفحات المتجر.",
            "Applied at checkout and shown in order summaries.": "يُطبّق عند الدفع ويظهر في ملخصات الطلبات.",
            "These values power the storefront header, footer, receipts and checkout totals.": "تُستخدم هذه الإعدادات في رأس المتجر وتذييله والإيصالات وإجماليات الدفع.",
            "Three-letter code, e.g. JOD.": "رمز من ثلاثة أحرف، مثل JOD.",
            "Set both fees to 0 to disable delivery charges.": "اضبط القيمتين على صفر لإلغاء رسوم التوصيل.",
            "Card payments are intentionally unavailable until a real payment provider is connected. Checkout rejects the card option.": "الدفع بالبطاقة غير متاح حتى يتم ربط مزوّد دفع. يرفض نظام الدفع خيار البطاقة حاليًا.",
            "When Gemini is not configured, smart lists use the local catalogue matcher and are clearly labelled as a demo. Provider keys are managed in the environment, not here.": "عند عدم إعداد Gemini، تُطابق القوائم الذكية المنتجات مع الكتالوج المحلي وتظهر كنسخة تجريبية. تُدار مفاتيح المزوّد عبر متغيرات البيئة.",
            "Settings are cached for one hour": "تُخزّن الإعدادات مؤقتًا لمدة ساعة",
            "Saving clears the cache immediately": "الحفظ يمسح ذاكرة التخزين المؤقت فورًا",
            "Existing orders keep their snapshots": "تحتفظ الطلبات السابقة ببياناتها الأصلية",
            "Save settings": "حفظ الإعدادات",
            "Save changes": "حفظ التغييرات",
            "Cancel": "إلغاء",
            "Edit profile": "تعديل المعلومات",
            "Change password": "تغيير كلمة المرور",
            "Delete": "حذف",
            "Edit": "تعديل",
            "Remove": "إزالة",
            "View": "عرض",
            "View all": "عرض الكل",
            "View details": "عرض التفاصيل",
            "Update": "تحديث",
            "Status": "الحالة",
            "Actions": "الإجراءات",
            "Active": "نشط",
            "Hidden": "مخفي",
            "Approved": "معتمد",
            "Pending": "قيد الانتظار",
            "Failed": "فشل",
            "New orders": "طلبات جديدة",
            "All orders": "كل الطلبات",
            "Order details": "تفاصيل الطلب",
            "Order number": "رقم الطلب",
            "Order items": "عناصر الطلب",
            "Order summary": "ملخص الطلب",
            "Order total": "إجمالي الطلب",
            "Order history": "سجل الطلبات",
            "Checkout": "إتمام الطلب",
            "Continue to checkout": "متابعة إتمام الطلب",
            "Continue payment": "متابعة الدفع",
            "Place order": "إرسال الطلب",
            "Cancel order": "إلغاء الطلب",
            "Order received": "تم استلام الطلب",
            "Payment": "الدفع",
            "Payment status": "حالة الدفع",
            "Paid": "مدفوع",
            "Refunded": "تم رد المبلغ",
            "Delivery": "التوصيل",
            "Delivery details": "تفاصيل التوصيل",
            "Delivery address": "عنوان التوصيل",
            "Delivery notes": "ملاحظات التوصيل",
            "Delivered": "تم التوصيل",
            "Subtotal": "المجموع الفرعي",
            "Tax": "الضريبة",
            "Total": "الإجمالي",
            "Price": "السعر",
            "Unit price": "سعر الوحدة",
            "Line total": "إجمالي البند",
            "Qty": "الكمية",
            "Your basket": "سلتك",
            "Basket": "السلة",
            "Items": "العناصر",
            "Add to basket": "أضف إلى السلة",
            "Add selected to basket": "أضف المحدد إلى السلة",
            "Sign in to add to basket": "سجّل الدخول للإضافة إلى السلة",
            "Continue shopping": "متابعة التسوق",
            "Keep shopping": "تابع التسوق",
            "Browse products": "تصفّح المنتجات",
            "Browse categories": "تصفّح التصنيفات",
            "Shop by category": "تسوّق حسب التصنيف",
            "Out of stock": "نفد المخزون",
            "Sold out": "نفد المخزون",
            "Low stock": "مخزون منخفض",
            "In stock": "متوفر",
            "Stock": "المخزون",
            "Availability": "التوفّر",
            "Manage stock": "إدارة المخزون",
            "Product": "المنتج",
            "Product name": "اسم المنتج",
            "Product details": "تفاصيل المنتج",
            "Product image": "صورة المنتج",
            "Add product": "إضافة منتج",
            "Add a product": "إضافة منتج",
            "Edit product": "تعديل المنتج",
            "Delete this product": "حذف هذا المنتج",
            "Category name": "اسم التصنيف",
            "Category details": "تفاصيل التصنيف",
            "Add category": "إضافة تصنيف",
            "Edit category": "تعديل التصنيف",
            "Description": "الوصف",
            "Any status": "كل الحالات",
            "Clear all": "مسح الكل",
            "Previous": "السابق",
            "Next": "التالي",
            "Updating results...": "جارٍ تحديث النتائج…",
            "Price: high to low": "السعر من الأعلى إلى الأدنى",
            "Price: low to high": "السعر من الأدنى إلى الأعلى",
            "Most popular": "الأكثر رواجًا",
            "My account": "حسابي",
            "Your account": "حسابك",
            "Your orders": "طلباتك",
            "Your wishlist": "مفضّلتك",
            "Saved items": "العناصر المحفوظة",
            "Profile & security": "الملف الشخصي والأمان",
            "Personal details": "البيانات الشخصية",
            "First name": "الاسم الأول",
            "Last name": "اسم العائلة",
            "Full name": "الاسم الكامل",
            "Email": "البريد الإلكتروني",
            "Email address": "عنوان البريد الإلكتروني",
            "Admin email": "البريد الإلكتروني للأدمن",
            "Password": "كلمة المرور",
            "Current password": "كلمة المرور الحالية",
            "New password": "كلمة المرور الجديدة",
            "Confirm new password": "تأكيد كلمة المرور الجديدة",
            "Confirm password": "تأكيد كلمة المرور",
            "Forgot password?": "نسيت كلمة المرور؟",
            "Reset your password": "إعادة تعيين كلمة المرور",
            "Keep me signed in": "أبقني مسجّل الدخول",
            "Keep me signed in on this device": "أبقني مسجّل الدخول على هذا الجهاز",
            "Create account": "إنشاء حساب",
            "Create an account": "إنشاء حساب",
            "Create my account": "إنشاء حسابي",
            "Administrator sign in": "تسجيل دخول مدير النظام",
            "Admin portal": "بوابة الإدارة",
            "Enter the workspace": "دخول لوحة الإدارة",
            "Back to the store": "العودة إلى المتجر",
            "Return to the storefront": "العودة إلى واجهة المتجر",
            "Welcome back": "أهلًا بعودتك",
            "Save details": "حفظ البيانات",
            "Save new password": "حفظ كلمة المرور الجديدة",
            "Contact us": "تواصل معنا",
            "Send us a message": "أرسل لنا رسالة",
            "Send message": "إرسال الرسالة",
            "Your name": "اسمك",
            "Subject": "الموضوع",
            "Message": "الرسالة",
            "optional": "اختياري",
            "Faster answers": "إجابات أسرع",
            "Check an order status": "تحقّق من حالة طلب",
            "Read the privacy policy": "اقرأ سياسة الخصوصية",
            "Read delivery terms": "اقرأ شروط التوصيل",
            "Privacy policy": "سياسة الخصوصية",
            "Terms of service": "شروط الخدمة",
            "Privacy": "الخصوصية",
            "Terms": "الشروط",
            "Help": "المساعدة",
            "Smart shopping": "التسوّق الذكي",
            "Smart lists": "القوائم الذكية",
            "Smart list history": "سجل القوائم الذكية",
            "What are you planning?": "لشو عم تخطّط؟",
            "Servings": "عدد الحصص",
            "Build my list": "أنشئ قائمتي",
            "Build a smart list": "أنشئ قائمة ذكية",
            "Tell us the plan. We will build the basket.": "احكِ لنا عن خطتك وسنجهّز السلة.",
            "Sign in to build your shopping list. Each account gets 3 requests per day.": "سجّل الدخول لإنشاء قائمة تسوّق. لكل حساب ٣ طلبات يوميًا.",
            "Up to 3 requests per day. Resets at midnight, Amman time. Each submitted request counts.": "حتى ٣ طلبات يوميًا. يتجدد الحد عند منتصف الليل بتوقيت عمّان. يُحتسب كل طلب ترسله.",
            "Your list is ready": "قائمتك جاهزة",
            "Try another prompt": "جرّب وصفًا آخر",
            "Open Discover": "افتح صفحة الاكتشاف",
            "Ask the team": "اسأل الفريق",
            "Shop the market": "تسوّق من المتجر",
            "Discover something new": "اكتشف شيئًا جديدًا",
            "Your weekly shop, reimagined": "تسوّقك الأسبوعي بطريقة جديدة",
            "Good food,": "طعام طيّب،",
            "thoughtfully": "بعناية",
            "gathered.": "جمعناه.",
            "Picked this morning": "قُطف هذا الصباح",
            "Fresh aisle · daily": "قسم الطازج · يوميًا",
            "Loved by local shoppers": "محبوب لدى المتسوقين المحليين",
            "Not sure where to start?": "محتار من وين تبدأ؟",
            "Let the week plan itself.": "خلّينا نخطّط لأسبوعك.",
            "Here is how the store is doing today.": "إليك أداء المتجر اليوم.",
            "Paid revenue and order volume.": "الإيرادات المدفوعة وحجم الطلبات.",
            "By units sold across all orders.": "حسب عدد الوحدات المباعة في جميع الطلبات.",
            "Unread messages": "الرسائل غير المقروءة",
            "Open inbox": "فتح صندوق الوارد",
            "Review queue": "التقييمات بانتظار المراجعة",
            "Open reviews": "عرض التقييمات",
            "No unread messages.": "ما في رسائل غير مقروءة.",
            "From the storefront contact form.": "من نموذج التواصل في المتجر.",
            "Five units or fewer.": "خمس وحدات أو أقل.",
            "Awaiting payment": "بانتظار الدفع",
            "Registered shopper accounts": "حسابات المتسوقين المسجّلة",
            "Low or out-of-stock products": "المنتجات منخفضة المخزون أو النافدة",
            "Amman, Jordan": "عمّان، الأردن",
            "Open account menu": "فتح قائمة الحساب",
            "Open admin menu": "فتح قائمة الإدارة",
            "Close menu": "إغلاق القائمة",
            "Search products": "البحث عن المنتجات",
            "Milk, rice, bread...": "حليب، أرز، خبز…",
            "A family dinner for four, or the basics for the week…": "عشاء عائلي لأربعة أشخاص أو أساسيات الأسبوع…",
            "Order, product or delivery question": "استفسار عن طلب أو منتج أو توصيل",
            'Overview': 'نظرة عامة', 'Dashboard': 'لوحة التحكم', 'Catalogue': 'الكتالوج',
            'Products': 'المنتجات', 'Sales': 'المبيعات', 'Orders': 'الطلبات', 'Customers': 'العملاء',
            'Engagement': 'التفاعل', 'Reviews': 'التقييمات', 'Messages': 'الرسائل', 'Activity': 'النشاط',
            'System': 'النظام', 'Store settings': 'إعدادات المتجر', 'My profile': 'ملفي الشخصي',
            'View store': 'عرض المتجر', 'View storefront': 'عرض واجهة المتجر', 'Administrator': 'مدير النظام',
            'Total orders': 'إجمالي الطلبات', 'Paid sales': 'المبيعات المدفوعة', 'Needs attention': 'بحاجة إلى متابعة',
            'Last seven days': 'آخر سبعة أيام', 'Top products': 'أفضل المنتجات', 'Recent orders': 'أحدث الطلبات',
            'Language and appearance': 'اللغة والمظهر',
            'Shop': 'المتجر', 'Categories': 'التصنيفات', 'Discover': 'اكتشف', 'Contact': 'تواصل معنا',
            'Search the market': 'ابحث في المتجر', 'Account overview': 'نظرة عامة على الحساب',
            'My orders': 'طلباتي', 'Wishlist': 'المفضلة', 'Notifications': 'الإشعارات',
            'Admin workspace': 'لوحة الإدارة', 'Sign out': 'تسجيل الخروج', 'Sign in': 'تسجيل الدخول',
            'Join': 'إنشاء حساب', 'Language': 'اللغة', 'Appearance': 'المظهر',
            'Light mode': 'الوضع الفاتح', 'Dark mode': 'الوضع الداكن',
            'Fresh finds, everyday essentials and free local delivery over 25 JOD.': 'منتجات طازجة واحتياجات يومية وتوصيل مجاني للطلبات فوق 25 دينار.',
            'Shop everything': 'تسوّق كل المنتجات',
            'Filter by aisle, price and availability to find exactly what belongs in your basket.': 'صفِّ المنتجات حسب القسم والسعر والتوفر لتجد ما تحتاجه.',
            'Filters': 'التصفية', 'Search': 'بحث', 'Category': 'التصنيف',
            'All categories': 'كل التصنيفات', 'Price range': 'نطاق السعر', 'Sort by': 'ترتيب حسب',
            'In stock only': 'المتوفر فقط', 'Apply filters': 'تطبيق التصفية',
            'All products': 'كل المنتجات', 'New arrival': 'وصل حديثًا', 'Add': 'أضف',
            'Min': 'الأدنى', 'Max': 'الأعلى', 'Newest first': 'الأحدث أولًا'
        };
        Object.assign(translations, {
            'Smart assistant': 'المساعد الذكي',
            'Smart shopping assistant': 'مساعد التسوق الذكي',
            'Currently unavailable items': 'أصناف غير متوفرة حالياً',
            'Remove item': 'إزالة المنتج',
            'Update quantity': 'تحديث الكمية',
            'items ready for review. Stock is confirmed again at checkout.': 'أصناف جاهزة للمراجعة. نؤكد المخزون مجدداً عند إتمام الشراء.',
            'Items ready for review:': 'الأصناف الجاهزة للمراجعة:',
            'Stock is confirmed again at checkout.': 'نؤكد المخزون مجدداً عند إتمام الشراء.',
            'Empty basket': 'إفراغ السلة',
            'Secure checkout': 'إتمام شراء آمن',
            'Arabic': 'العربية',
            'English': 'الإنجليزية',
            'Results': 'النتائج',
            'Smart list': 'قائمة ذكية',
            'available match': 'خيار متاح',
            'available matches': 'خيارات متاحة',
            'Only catalogue products with stock': 'منتجات متوفرة من المتجر فقط',
            'Quantities capped at available stock': 'الكميات ضمن المخزون المتاح',
            'Nothing is ordered until checkout': 'لا يتم تأكيد أي طلب قبل إتمام الشراء',
            'free delivery when you buy items above 25 jod': 'توصيل مجاني للمشتريات فوق 25 ديناراً',
            'Sunday – Thursday, 9:00 – 18:00': 'الأحد – الخميس، 9:00 – 18:00',
            'JOD · Amman, Jordan': 'دينار أردني · عمّان، الأردن',
            'Showing': 'عرض', 'of': 'من',
            'Filter by aisle, price and availability to find exactly what belongs in your basket.': 'صفّ المنتجات حسب القسم والسعر لتجد ما تحتاجه لسلتك.'
        });
        var originals = new WeakMap();
        function translateText(text, value) {
            var key = text.trim().replace(/\s+/g, ' ');
            var translated = Object.hasOwn(translations, key) ? translations[key] : null;
            var options = key.match(/^(\d+) options? from the catalogue$/);
            var count = key.match(/^([\d,]+) (products?|items?|available matches?|available match)$/);
            if (count) {
                var names = {product: 'منتج', products: 'منتجات', item: 'صنف', items: 'أصناف',
                    'available match': 'خيار متاح', 'available matches': 'خيارات متاحة'};
                translated = count[1] + ' ' + names[count[2]];
            }
            if (!translated && key.endsWith('All rights reserved.')) {
                translated = key.replace('All rights reserved.', 'جميع الحقوق محفوظة.');
            }
            if (options) translated = options[1] === '1' ? 'خيار واحد من المتجر' : options[1] + ' خيارات من المتجر';
            var showing = key.match(/^Showing ([\d,]+) of ([\d,]+)$/);
            if (showing) translated = 'عرض ' + showing[1] + ' من ' + showing[2];
            var stock = key.match(/^Only (\d+) left(?: in stock)?$/);
            if (stock) translated = 'متبقي ' + stock[1] + ' فقط';
            var range = key.match(/^Showing ([\d,]+)[–-]([\d,]+) of ([\d,]+)$/);
            if (range) translated = 'عرض ' + range[1] + '–' + range[2] + ' من ' + range[3];
            var include = key.match(/^Include (.+)$/);
            if (include) translated = 'تضمين ' + include[1];
            var basket = key.match(/^(Basket|Wishlist) \((\d+) items?\)$/);
            if (basket) translated = (basket[1] === 'Basket' ? 'السلة' : 'المفضلة') + ' (' + basket[2] + ')';
            var page = key.match(/^Page (\d+)$/);
            if (page) translated = 'الصفحة ' + page[1];
            var quantityLabel = key.match(/^(Decrease quantity for|Increase quantity for|Quantity for) (.+)$/);
            if (quantityLabel) translated = ({'Decrease quantity for': 'تقليل كمية', 'Increase quantity for': 'زيادة كمية', 'Quantity for': 'كمية'})[quantityLabel[1]] + ' ' + quantityLabel[2];
            var unitPrice = key.match(/^([\d.,]+) (\w+) each$/);
            if (unitPrice) translated = unitPrice[1] + ' ' + unitPrice[2] + ' للعبوة';
            return value === 'ar' && translated ? text.replace(text.trim(), translated) : text;
        }
        function applyLanguage(value) {
            root.lang = value;
            root.dir = value === 'ar' ? 'rtl' : 'ltr';
            root.dataset.language = value;
            var toggle = document.querySelector('[data-language-toggle]');
            if (toggle && toggle.textContent !== (value === 'ar' ? 'EN' : 'AR')) toggle.textContent = value === 'ar' ? 'EN' : 'AR';
            var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
            while (walker.nextNode()) {
                var node = walker.currentNode;
                if (node.parentElement.closest('script, style, svg, textarea, [translate="no"]')) continue;
                var option = node.parentElement.closest('option');
                if (option && !option.hasAttribute('value')) option.value = option.value;
                if (!originals.has(node)) originals.set(node, node.nodeValue);
                var text = translateText(originals.get(node), value);
                if (node.nodeValue !== text) node.nodeValue = text;
            }
            document.querySelectorAll('[data-local-date]').forEach(function (element) {
                var date = new Date(element.dateTime + 'T00:00:00Z');
                var text = new Intl.DateTimeFormat(value === 'ar' ? 'ar-JO' : 'en-GB', {
                    weekday: 'long', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC'
                }).format(date);
                if (element.textContent !== text) element.textContent = text;
            });
            document.querySelectorAll('[placeholder], [aria-label], [title]').forEach(function (element) {
                if (element.closest('[translate="no"]')) return;
                ['placeholder', 'aria-label', 'title'].forEach(function (attribute) {
                    var original = element.getAttribute(attribute);
                    if (original === null) return;
                    var key = 'data-original-' + attribute;
                    if (!element.hasAttribute(key)) element.setAttribute(key, original);
                    var text = translateText(element.getAttribute(key), value);
                    if (text !== original) element.setAttribute(attribute, text);
                });
            });
        }
        if (language) {
            language.value = root.lang === 'ar' ? 'ar' : 'en';
            document.querySelector('[data-language-toggle]')?.addEventListener('click', function () {
                language.value = language.value === 'ar' ? 'en' : 'ar';
                language.dispatchEvent(new Event('change'));
            });
            applyLanguage(language.value);
            new MutationObserver(function (changes) {
                if (changes.some(function (change) { return change.addedNodes.length; })) applyLanguage(language.value);
            }).observe(document.body, { childList: true, subtree: true });
            language.addEventListener('change', function () {
                try { localStorage.setItem('smartcommerce-language', language.value); } catch (error) {}
                document.cookie = 'smartcommerce-language=' + language.value + '; path=/; max-age=31536000; SameSite=Lax';
                applyLanguage(language.value);
                window.dispatchEvent(new CustomEvent('smartcommerce:language', { detail: language.value }));
                window.dispatchEvent(new Event('smartcommerce:before-language-reload'));
                location.reload();
            });
            window.addEventListener('smartcommerce:language', function (event) {
                language.value = event.detail === 'ar' ? 'ar' : 'en';
                applyLanguage(language.value);
            });
        }
        if (theme) {
            theme.value = root.dataset.theme === 'dark' ? 'dark' : 'light';
            root.dataset.theme = theme.value;
            theme.addEventListener('change', function () {
                try { localStorage.setItem('smartcommerce-theme', theme.value); } catch (error) {}
                root.dataset.theme = theme.value;
            });
        }
    }

    /* --------------------------------------------------------------------- */
    /* Flash messages                                                        */
    /* --------------------------------------------------------------------- */

    function initAlerts() {
        var alerts = document.querySelectorAll('[data-alert]');

        alerts.forEach(function (alert) {
            var close = alert.querySelector('[data-alert-close]');

            function dismiss() {
                if (!alert.isConnected) return;
                alert.classList.add('is-dismissing');
                window.setTimeout(function () {
                    if (alert.parentNode) alert.parentNode.removeChild(alert);
                }, 180);
            }

            if (close) {
                close.addEventListener('click', dismiss);
            }

            if (alert.classList.contains('alert-success')) {
                var timer = window.setTimeout(dismiss, 12000);

                var pause = function () {
                    window.clearTimeout(timer);
                };

                alert.addEventListener('mouseenter', pause);
                alert.addEventListener('focusin', pause);
            }
        });
    }

    /* --------------------------------------------------------------------- */
    /* Password visibility                                                   */
    /* --------------------------------------------------------------------- */

    function initPasswordToggles() {
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var input = null;
            var controls = button.getAttribute('aria-controls');

            if (controls) {
                input = document.getElementById(controls);
            }

            if (!input) {
                var field = button.closest('.password-field');
                input = field ? field.querySelector('input') : null;
            }

            if (!input) return;

            button.setAttribute('aria-pressed', 'false');

            button.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.classList.toggle('is-visible', show);
                var passwordIcon = button.querySelector('svg');
                var passwordSymbol = passwordIcon?.querySelector('use');
                if (passwordSymbol) {
                    var iconName = show ? 'eye-off' : 'eye';
                    passwordSymbol.setAttribute('href', passwordSymbol.getAttribute('href').split('#')[0] + '#' + iconName);
                    passwordIcon.setAttribute('data-icon', iconName);
                    passwordIcon.classList.remove('icon--eye', 'icon--eye-off');
                    passwordIcon.classList.add('icon--' + iconName);
                }
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
                var label = show ? 'Hide password' : 'Show password';
                button.setAttribute('data-original-aria-label', label);
                button.setAttribute('aria-label', document.documentElement.lang === 'ar'
                    ? (show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور')
                    : label);
                focusElement(input);
                try {
                    input.setSelectionRange(input.value.length, input.value.length);
                } catch (error) {
                    /* Some input types do not support selection ranges. */
                }
            });
        });
    }

    /* --------------------------------------------------------------------- */
    /* Quantity steppers                                                     */
    /* --------------------------------------------------------------------- */

    function initQuantitySteppers() {
        document.querySelectorAll('[data-quantity]').forEach(function (stepper) {
            var input = stepper.querySelector('input[type="number"], input[name="quantity"]');
            var down = stepper.querySelector('[data-quantity-down]');
            var up = stepper.querySelector('[data-quantity-up]');

            if (!input) return;

            function bounds() {
                var min = parseInt(input.min, 10);
                var max = parseInt(input.max, 10);
                return {
                    min: isNaN(min) ? 1 : min,
                    max: isNaN(max) ? 999 : max
                };
            }

            function sync() {
                var limit = bounds();
                var value = parseInt(input.value, 10);

                if (isNaN(value)) value = limit.min;
                value = Math.min(Math.max(value, limit.min), limit.max);

                if (down) down.disabled = value <= limit.min;
                if (up) up.disabled = value >= limit.max;

                return value;
            }

            function setValue(value) {
                var limit = bounds();
                var next = Math.min(Math.max(value, limit.min), limit.max);

                if (String(next) === input.value) {
                    sync();
                    return;
                }

                input.value = String(next);
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            }

            if (down) {
                down.addEventListener('click', function () {
                    setValue((parseInt(input.value, 10) || bounds().min) - 1);
                });
            }

            if (up) {
                up.addEventListener('click', function () {
                    setValue((parseInt(input.value, 10) || bounds().min) + 1);
                });
            }

            input.addEventListener('change', function () {
                var value = sync();
                if (String(value) !== input.value) input.value = String(value);
            });

            input.addEventListener('blur', function () {
                var value = sync();
                input.value = String(value);
            });

            sync();
        });
    }

    /* --------------------------------------------------------------------- */
    /* Image upload preview                                                  */
    /* --------------------------------------------------------------------- */

    function initImagePreviews() {
        document.querySelectorAll('[data-image-input]').forEach(function (input) {
            var preview = document.getElementById('image-preview');

            if (!preview) return;

            input.addEventListener('change', function () {
                var file = input.files && input.files[0];

                input.setCustomValidity('');

                if (!file) return;

                if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
                    input.value = '';
                    input.setCustomValidity('Choose a JPG, PNG or WebP image.');
                    input.reportValidity();
                    return;
                }

                if (file.size > 4 * 1024 * 1024) {
                    input.value = '';
                    input.setCustomValidity('The image must be 4 MB or smaller.');
                    input.reportValidity();
                    return;
                }

                if (preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                }

                var objectUrl = URL.createObjectURL(file);
                preview.dataset.objectUrl = objectUrl;
                preview.src = objectUrl;
            });
        });
    }

    /* --------------------------------------------------------------------- */
    /* Page progress + double-submit protection                              */
    /* --------------------------------------------------------------------- */

    function initPageProgress() {
        var progress = document.getElementById('page-loading');
        var currentUrl = window.location.href.split('#')[0];

        if (!progress) return;

        function show() {
            progress.hidden = false;
            progress.classList.remove('is-done');
            window.requestAnimationFrame(function () {
                progress.classList.add('is-active');
            });
        }

        function finish() {
            progress.classList.remove('is-active');
            progress.classList.add('is-done');
            window.setTimeout(function () {
                progress.classList.remove('is-done');
                progress.hidden = true;
            }, 420);
        }

        function resetButtons() {
            document.querySelectorAll('button[aria-busy="true"]').forEach(function (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            });
        }

        document.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.button !== 0) return;
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            var link = event.target.closest('a[href]');
            if (!link) return;
            if (link.target || link.hasAttribute('download')) return;

            var url = new URL(link.href, window.location.href);

            if (url.origin !== window.location.origin) return;
            if (url.protocol !== 'http:' && url.protocol !== 'https:') return;
            if (link.getAttribute('href').charAt(0) === '#') return;
            if (url.href.split('#')[0] === currentUrl) return;
            if (link.matches('[data-list-link], .pagination a') && link.closest('[data-list-region]')) return;

            show();
        });

        document.addEventListener('submit', function (event) {
            var form = event.target;

            if (event.defaultPrevented) return;
            if (!form || form.tagName !== 'FORM') return;
            if (form.hasAttribute('data-list-form')) return;
            if (form.target && form.target !== '_self') return;

            show();

            var submitter = event.submitter;
            if (submitter) {
                submitter.setAttribute('aria-busy', 'true');
                window.setTimeout(function () {
                    submitter.disabled = true;
                }, 0);
            }
        });

        window.addEventListener('pageshow', function () {
            finish();
            resetButtons();
        });

        window.addEventListener('beforeunload', function () {
            progress.classList.remove('is-active');
            progress.classList.add('is-done');
        });
    }

    /* --------------------------------------------------------------------- */
    /* Boot                                                                  */
    /* --------------------------------------------------------------------- */

    function init() {
        initMobileNavigation();
        initAdminNavigation();
        initAccountMenus();
        initAccountPreferences();
        initAlerts();
        initPasswordToggles();
        initQuantitySteppers();
        initImagePreviews();
        initPageProgress();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
