<?php
/** One centred card over a coloured picture: advertiser, contacts, every covered city, then the terms. */
return static function (array $view) {
    $settings = $view['settings'];
    $content = $view['content'];
    return '<main class="loan-page">'
        . '<header class="hero card">'
        . '<div class="card-title"><h1>' . site_escape($content['headline']) . '</h1></div>'
        . '<span class="avatar" aria-hidden="true">' . site_escape(mb_substr($settings['client_name'], 0, 1)) . '</span>'
        . '<p class="card-name">' . site_escape($settings['client_name']) . '</p>'
        . '<p class="card-lead">' . site_escape($content['lead']) . '</p>'
        . $view['contacts']
        . '<div class="card-cities"><h2>المدن التي نخدمها</h2>' . site_finance_cities($settings) . '</div>'
        . '</header>'
        . '<div class="card">' . site_finance_features($content) . site_finance_about($content) . '</div>'
        . '<div class="card">' . $view['terms'] . '</div>'
        . '<div class="card">' . site_finance_services($settings) . site_finance_steps($content) . site_finance_faq($content) . '</div>'
        . '</main>';
};
