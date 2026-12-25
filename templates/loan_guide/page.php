<?php
/** The owner's «design2» advance page, word for word: a guide to the official finance companies. A click on one of them is recorded as "provider", never as a contact. */
return static function (array $settings, array $finance) {
    $name = site_escape($settings['client_name']);
    $providers = [
        'tabby' => ['تابي', 'tabby', 'تقسيط المشتريات', 'https://tabby.sa/ar-SA', 'تعرّف على خيارات تقسيم قيمة مشترياتك والدفع على دفعات لدى تابي.', ['خيارات دفع للمشتريات', 'تجربة عبر التطبيق والمتاجر', 'خطط بحسب الخدمة والأهلية']],
        'tamara' => ['تمارا', 'تمارا', 'تقسيط المشتريات', 'https://tamara.co/ar-sa', 'اكتشف خطط تقسيط المشتريات والمتاجر والخدمات المتاحة لدى تمارا.', ['خطط تقسيط للمشتريات', 'متاجر وخدمات متنوعة', 'التفاصيل لدى الجهة الرسمية']],
        'emkan' => ['إمكان', 'إمكان', 'التمويل الشخصي', 'https://www.emkanfinance.com.sa/ar/direct-finance', 'اطّلع على التمويل الشخصي المباشر ومتطلبات التقديم عبر إمكان.', ['تمويل شخصي مباشر', 'بدون تحويل راتب حسب المنتج', 'تقديم وتقييم لدى إمكان']],
    ];
    $check = '<span aria-hidden="true">✓</span>';
    $cards = $journey = $features = $faqs = '';
    foreach ($providers as $key => [$label, $wordmark, $category, $url, $description, $points]) {
        $journey .= '<a class="journey-option" href="#provider-' . $key . '"><span class="provider-dot ' . $key . '"></span><span>' . $label . '<small>' . $category . '</small></span><span aria-hidden="true">↗</span></a>';
        $cards .= '<article id="provider-' . $key . '" class="provider-card ' . $key . '"><div class="provider-top"><span class="wordmark">' . $wordmark . '</span><span class="category">' . $category . '</span></div>'
            . '<h3>' . ($key === 'emkan' ? 'تعرّف على التمويل الشخصي' : 'مشترياتك، على دفعات') . '</h3><p>' . $description . '</p><ul><li>' . $check . implode('</li><li>' . $check, $points) . '</li></ul>'
            . '<details class="provider-details"><summary>قبل الانتقال للجهة <span aria-hidden="true">+</span></summary><p>راجع متطلبات العمر والإقامة والدخل إن كانت مطلوبة، ومدة السداد والرسوم والتكلفة الإجمالية للمنتج المختار. توفر الخدمة والموافقة يخضعان لتقييم الجهة.</p></details>'
            . '<a class="button provider-button" data-provider="' . $key . '" href="' . $url . '" rel="nofollow">انتقل إلى ' . $label . ' <span aria-hidden="true">↗</span></a><small class="external-note">ستنتقل إلى الموقع الرسمي للجهة<br>المصدر: موقع الجهة · مراجعة 28 سبتمبر 2026</small></article>';
    }
    foreach ([['◎', 'شرح مبسّط للخدمات', 'تعرّف على نوع الخدمة قبل اختيارها.'], ['↗', 'روابط للجهات الرسمية', 'انتقل مباشرة إلى مقدم الخدمة.'], ['✓', 'وضوح قبل التقديم', 'راجع الشروط والتكلفة قبل الالتزام.']] as [$icon, $title, $text]) {
        $features .= '<article><span class="benefit-icon" aria-hidden="true">' . $icon . '</span><h3>' . $title . '</h3><p>' . $text . '</p></article>';
    }
    foreach ([
        'هل ' . $name . ' يمنح التمويل؟' => $name . ' موقع تعريفي يعرض خيارات التمويل والتقسيط ويوجّهك إلى الجهات الرسمية، ولا يمنح التمويل أو يصدر قرار الموافقة.',
        'ما الفرق بين التمويل الشخصي وتقسيط المشتريات؟' => 'التمويل الشخصي منتج لتلبية احتياجات مالية وفق عقد الجهة، أما تقسيط المشتريات فهو تقسيم قيمة شراء سلعة أو خدمة على دفعات.',
        'هل الانتقال للجهة يضمن الموافقة؟' => 'لا. تقيّم الجهة طلبك وفق شروط المنتج وأهليتك وسجلك الائتماني.',
        'هل أقدّم بياناتي المالية هنا؟' => 'لا تحتاج إلى تقديم بيانات مالية عبر ' . $name . '. يتم استكمال طلبك ومستنداتك لدى الجهة الرسمية.',
        'كيف أعرف الرسوم والأقساط؟' => 'راجع صفحة المنتج والعرض النهائي لدى الجهة؛ قد تختلف التكلفة والمدة بحسب المنتج والتقييم الائتماني.',
    ] as $question => $answer) {
        $faqs .= '<details><summary>' . $question . '<span aria-hidden="true">+</span></summary><p>' . $answer . '</p></details>';
    }
    $contacts = static function ($floating) use ($settings, $name) {
        $extra = $floating ? ' floating-btn' : '';
        return '<div class="contact-buttons ' . ($floating ? 'contact-floating' : 'contact-inline') . '" aria-label="تواصل مع إدارة ' . $name . '">'
            . '<a class="button contact-call' . $extra . '" href="tel:' . site_phone($settings['phone_number']) . '" aria-label="اتصل بإدارة ' . $name . '"><span aria-hidden="true">☎</span><span>' . ($floating ? 'اتصال' : 'اتصل بنا') . '</span>' . ($floating ? '' : '<b dir="ltr">' . site_escape($settings['phone_number']) . '</b>') . '</a>'
            . '<a class="button contact-whatsapp' . $extra . '" href="' . site_finance_whatsapp($settings) . '" target="_blank" rel="noopener" aria-label="تواصل مع إدارة ' . $name . ' على واتساب"><span aria-hidden="true">◉</span><span>واتساب</span></a></div>';
    };
    $body = <<<'HTML'
<a class="skip" href="#main">انتقل إلى المحتوى</a>
<header class="header"><div class="wrap header-inner">
<a class="brand" href="#main" aria-label="{name} — الرئيسية"><span class="brand-icon">{letter}</span><span>{name}<small>خياراتك، بوضوح</small></span></a>
<nav aria-label="القائمة الرئيسية"><a href="#options">الخيارات المتاحة</a><a href="#how">كيف تبدأ؟</a><a href="#faq">الأسئلة الشائعة</a></nav>
<a class="button compact" href="#options">اكتشف خياراتك <span aria-hidden="true">↗</span></a>
</div></header>
<main id="main">
<section class="hero"><div class="wrap hero-grid">
<div class="hero-copy"><span class="eyebrow"><i></i>اختيارات أوضح. خطوات أسهل.</span>
<h1>خيارات التمويل والتقسيط، بمكان واحد.</h1>
<p>ابدأ بفهم خياراتك. تعرّف على خدمات الجهات المعروضة، راجع مزاياها ومتطلباتها، ثم أكمل رحلتك لدى الجهة الرسمية. مبلغ السلفة من {min} لـ {max} ريال.</p>
<div class="hero-actions"><a class="button" href="#options">اكتشف خياراتك <span aria-hidden="true">←</span></a><a class="text-link" href="#how">كيف تبدأ رحلتك؟ <span aria-hidden="true">↙</span></a></div>
<div class="hero-note"><span aria-hidden="true">✓</span> التقديم والموافقة لدى الجهة المختارة</div>
<div class="hero-contact"><small>عندك استفسار؟ تواصل مع إدارة {name}</small>{inline}</div></div>
<div class="hero-visual" aria-label="رحلتك من اختيار الخدمة إلى الجهة الرسمية">
<div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
<div class="visual-label">كل رحلة تبدأ باختيار واضح <span>✦</span></div>
<div class="journey-card"><div class="journey-top"><span class="mini-brand">{letter}</span><span>خطوتك القادمة<small>اختر ما يناسب احتياجك</small></span><span class="status-dot"></span></div><div class="journey-heading">من هنا،<br><strong>تبدأ خياراتك.</strong></div>
{journey}
<div class="journey-foot"><span>اختيار</span><i></i><span>اطّلاع</span><i></i><span>تقديم لدى الجهة</span></div></div>
<div class="floating-note"><span class="check-circle">✓</span><span>خطوات رقمية<small>عبر الجهات الرسمية</small></span></div>
</div>
</div><div class="wrap trust-strip"><span>تعرّف قبل أن تقدّم</span><span>شرح واضح للخدمات</span><span>روابط رسمية مباشرة</span><span>بدون طلب بيانات مالية هنا</span></div></section>
<section id="options" class="section"><div class="wrap">
<div class="section-heading"><div><span class="kicker">خياراتك المتاحة</span><h2>احتياجات مختلفة.<br>خيارات تستحق أن تعرفها.</h2></div><p>اطّلع على طبيعة كل خدمة، ثم راجع تفاصيلها ومتطلباتها لدى الجهة الرسمية.</p></div>
<div class="provider-grid" data-count="3">
{providers}
</div>
<p class="options-note">الخدمات المعروضة خيارات مستقلة؛ عرض أكثر من جهة لا يعني دمج التمويلات في طلب واحد.</p>
</div></section>
<section class="section clarity"><div class="wrap clarity-grid"><div><span class="kicker">الوضوح أولاً</span><h2>قرارك يبدأ<br>بمعلومة واضحة.</h2><p>نرتّب لك المعلومات الأساسية، لتراجع الخيار الذي يهمّك وتكمل رحلتك وأنت تعرف أين تتجه.</p></div><div class="benefit-grid">{features}</div></div></section>
<section id="how" class="section"><div class="wrap"><div class="center-heading"><span class="kicker">رحلتك ببساطة</span><h2>ثلاث خطوات. بداية أوضح.</h2><p>من التعرف على الخدمة، إلى استكمال طلبك في المكان الصحيح.</p></div><div class="steps"><article><span>01</span><h3>اكتشف الخيارات</h3><p>حدّد إن كان احتياجك تقسيط مشتريات أو تمويلاً شخصياً.</p></article><article><span>02</span><h3>راجع التفاصيل</h3><p>اطّلع على الشروط والرسوم وخطة السداد لدى الجهة.</p></article><article><span>03</span><h3>أكمل لدى الجهة</h3><p>قدّم عبر الموقع أو التطبيق الرسمي، والجهة تقيّم طلبك.</p></article></div></div></section>
<section id="transparency" class="section"><div class="wrap transparency"><span class="transparency-icon" aria-hidden="true">◎</span><div><span class="kicker">التكلفة والشفافية</span><h2>اعرف الالتزام قبل اتخاذ القرار.</h2><p>قبل قبول أي عرض، راجع مبلغ التمويل أو الشراء، عدد الأقساط، إجمالي السداد، الرسوم ومعدل النسبة السنوي (APR) إن انطبق. الأرقام والشروط تختلف بحسب المنتج وأهليتك والعرض النهائي لدى الجهة.</p><a href="https://emkanfinance.com.sa/ar/financing-product-pricing" rel="nofollow" class="text-link">اطّلع على أمثلة تسعير إمكان <span aria-hidden="true">↗</span></a></div></div></section>
<section id="faq" class="section faq-section"><div class="wrap faq-grid"><div><span class="kicker">قبل أن تبدأ</span><h2>أسئلتك،<br>بإجابات واضحة.</h2><p>كل ما يساعدك على فهم دور الموقع وخطوتك القادمة.</p></div><div class="faqs">{faqs}</div></div></section>
<section class="section final-section"><div class="wrap final-card"><span class="kicker">خطوتك القادمة</span><h2>ابدأ بفهم خياراتك.<br>وأكمل بثقة ووضوح.</h2><a class="button" href="#options">استعرض الجهات المتاحة <span aria-hidden="true">←</span></a><span class="final-decoration" aria-hidden="true">{letter}</span></div></section>
</main>
<footer><div class="wrap footer-top"><a class="brand" href="#main"><span class="brand-icon">{letter}</span><span>{name}<small>خياراتك، بوضوح</small></span></a><div><a href="#options">الخيارات</a><a href="#transparency">الشفافية</a><a href="#privacy">الخصوصية</a></div></div><div class="wrap disclosure"><p><strong>عن دور الموقع:</strong> {name} موقع تعريفي مستقل يعرض خيارات التمويل والتقسيط ويوجّه الزائر إلى الجهات الرسمية. لا يمنح التمويل أو يصدر قرار الموافقة، ولا يُعد عرض أسماء الجهات إعلاناً عن شراكة معها. التقديم والتقييم والتعاقد لدى الجهة المختارة وفق شروطها.</p><p id="privacy"><strong>الخصوصية:</strong> لا نجمع طلبات تمويل أو مستندات مالية عبر هذه الصفحة. نسجّل الزيارات وضغطات الروابط لأغراض الإحصاء، وقد تتضمن عنوان الشبكة ومعلومات المتصفح والصفحة المحيلة. عند الانتقال إلى جهة خارجية، تسري سياسة خصوصيتها.</p><div class="copyright"><span>© {year} {name}. جميع الحقوق محفوظة.</span><span>معلومات للتعريف، والقرار لك.</span></div></div></footer>
HTML;
    return [
        'title' => $settings['client_name'] . ' | خيارات التمويل والتقسيط',
        'description' => 'دليل مبسط للتمويل وتقسيط المشتريات والتقديم لدى الجهات الرسمية.',
        'keywords' => '',
        'body' => strtr($body, ['{name}' => $name, '{letter}' => site_escape(mb_substr($settings['client_name'], 0, 1)), '{year}' => date('Y'),
            '{min}' => site_finance_money($finance['amount_min']), '{max}' => site_finance_money($finance['amount_max']),
            '{inline}' => $contacts(false), '{journey}' => $journey, '{providers}' => $cards, '{features}' => $features, '{faqs}' => $faqs]) . $contacts(true),
    ];
};
