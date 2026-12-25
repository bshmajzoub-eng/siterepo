<?php
/** The owner's «compact» advance page, word for word: one card with the amounts and the contacts. */
return static function (array $settings, array $finance) {
    $name = site_escape($settings['client_name']);
    $phone = site_escape($settings['phone_number']);
    [$min, $max] = [site_finance_money($finance['amount_min']), site_finance_money($finance['amount_max'])];
    $call = 'tel:' . site_phone($settings['phone_number']);
    $chat = site_finance_whatsapp($settings);
    return [
        'title' => $settings['client_name'] . ' | سلف من ' . $min . ' إلى ' . $max . ' ريال',
        'description' => 'نعطي سلف من ' . $min . ' إلى ' . $max . ' ريال. تواصل معنا لمعرفة التفاصيل وشروط الخدمة.',
        'keywords' => '',
        'body' => '<div class="ambient ambient-one" aria-hidden="true"></div><div class="ambient ambient-two" aria-hidden="true"></div>'
            . '<header class="compact-header"><span class="brand-symbol" aria-hidden="true">' . site_escape(mb_substr($settings['client_name'], 0, 1)) . '</span><strong>' . $name . '</strong><span class="header-tag">ببساطة، أقرب لك</span></header>'
            . '<main class="compact-main"><section class="loan-card" aria-labelledby="loan-title">'
            . '<div class="card-top"><span class="eyebrow"><i></i>خطوة صغيرة، تفرق معك.</span><span class="spark" aria-hidden="true">✦</span></div>'
            . '<div class="loan-icon" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><rect x="6" y="12" width="36" height="27" rx="7" stroke="currentColor" stroke-width="2.4"/><path d="M10 12V9a4 4 0 0 1 4-4h22" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M42 22H32a4 4 0 0 0 0 8h10" stroke="currentColor" stroke-width="2.4"/><circle cx="33" cy="26" r="1.5" fill="currentColor"/></svg></div>'
            . '<h1 id="loan-title">سلفة بسيطة لاحتياجاتك اليومية</h1>'
            . '<div class="amount-range" aria-label="من ' . $min . ' إلى ' . $max . ' ريال"><div><small>من</small><strong>' . $min . '</strong><span>ريال</span></div><span class="range-line" aria-hidden="true"><i></i></span><div><small>حتى</small><strong>' . $max . '</strong><span>ريال</span></div></div>'
            . '<p class="loan-description">نعطي سلف من ' . $min . ' لـ ' . $max . ' ريال. تواصل معنا لمعرفة التفاصيل وشروط الخدمة.</p>'
            . '<div class="contact-group contact-inline">'
            . '<a class="contact-button call-button" href="' . $call . '"><span aria-hidden="true">☎</span><span>اتصل بنا<small dir="ltr">' . $phone . '</small></span><b aria-hidden="true">↗</b></a>'
            . '<a class="contact-button whatsapp-button" href="' . $chat . '" target="_blank" rel="noopener"><span aria-hidden="true">◉</span><span>واتساب<small>نسعد باستفسارك</small></span><b aria-hidden="true">↗</b></a></div>'
            . '<div class="card-bottom"><span aria-hidden="true">✓</span> التفاصيل وشروط الخدمة عبر التواصل</div></section></main>'
            . '<footer>© ' . date('Y') . ' ' . $name . '<span>خطوة صغيرة، تفرق معك.</span></footer>'
            . '<div class="contact-group contact-floating" aria-label="طرق التواصل">'
            . '<a class="contact-button call-button floating-btn" href="' . $call . '" aria-label="اتصال ' . $phone . '"><span aria-hidden="true">☎</span><span>اتصال</span></a>'
            . '<a class="contact-button whatsapp-button floating-btn" href="' . $chat . '" target="_blank" rel="noopener" aria-label="واتساب"><span aria-hidden="true">◉</span><span>واتساب</span></a></div>',
    ];
};
