<?php
/** A short page: one card with the offer and the contacts, the amount range when there is one, then the terms. */
return static function (array $view) {
    $settings = $view['settings'];
    $content = $view['content'];
    $finance = $view['finance'];
    $range = '';
    if ($finance['amount_max']) {
        $range = '<div class="amount-range"><div><small>من</small><strong>' . site_finance_money($finance['amount_min']) . '</strong><span>ريال</span></div>'
            . '<span class="range-line" aria-hidden="true"></span>'
            . '<div><small>حتى</small><strong>' . site_finance_money($finance['amount_max']) . '</strong><span>ريال</span></div></div>';
    }
    return '<header class="compact-header"><span class="brand-symbol" aria-hidden="true">' . site_escape(mb_substr($settings['client_name'], 0, 1)) . '</span>'
        . '<strong>' . site_escape($settings['client_name']) . '</strong></header>'
        . '<main class="loan-page">'
        . '<header class="hero loan-card">'
        . '<span class="eyebrow">' . site_escape($content['service']) . '</span>'
        . '<h1>' . site_escape($content['headline']) . '</h1>'
        . $range
        . '<p class="loan-description">' . site_escape($content['lead']) . '</p>'
        . $view['contacts']
        . '<a class="card-terms" href="#terms">التكلفة والشروط</a>'
        . '</header>'
        . '<div class="panel">' . site_finance_about($content) . site_finance_features($content) . '</div>'
        . '<div class="panel">' . $view['terms'] . '</div>'
        . '<div class="panel">' . site_finance_services($settings) . site_finance_steps($content) . site_finance_faq($content) . '</div>'
        . '</main>';
};
