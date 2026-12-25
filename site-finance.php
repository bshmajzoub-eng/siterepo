<?php
/**
 * The loan and cash-advance designs, copied from the owner's own sites: `loan_card` is his «design3» loans page,
 * `loan_compact` and `loan_guide` are the «compact» and «design2» themes of his advance sites. The Mntsher panel
 * chooses the words of a loans page from his own wordings; the site only checks and prints them. Money is in halalas.
 */
function site_finance_designs() {
    $soft = [
        'blue' => ['name' => 'الأزرق والكحلي', 'primary' => '#2563eb', 'dark' => '#102449', 'soft' => '#edf3ff'],
        'green' => ['name' => 'الأخضر الهادئ', 'primary' => '#087f65', 'dark' => '#103d35', 'soft' => '#eaf7f2'],
        'purple' => ['name' => 'البنفسجي', 'primary' => '#7546d8', 'dark' => '#291d4d', 'soft' => '#f2edff'],
        'gold' => ['name' => 'الكحلي والذهبي', 'primary' => '#866321', 'dark' => '#14253e', 'soft' => '#faf4e8'],
    ];
    return [
        'loan_card' => ['name' => 'بطاقة القرض', 'product' => 'loans', 'colors' => [
            'green' => ['name' => 'أخضر', 'primary' => '#1f5f51', 'dark' => '#17473d', 'soft' => '#e6f5ef'],
            'blue' => ['name' => 'أزرق', 'primary' => '#0f5ca8', 'dark' => '#0a3f7a', 'soft' => '#dcefff'],
            'gold' => ['name' => 'ذهبي', 'primary' => '#9b6f08', 'dark' => '#6d4a03', 'soft' => '#f6e8c6'],
            'gray' => ['name' => 'رمادي', 'primary' => '#536170', 'dark' => '#263241', 'soft' => '#e3e8ed'],
            'red' => ['name' => 'أحمر', 'primary' => '#a51f22', 'dark' => '#741216', 'soft' => '#f7ddd6'],
        ]],
        'loan_compact' => ['name' => 'بطاقة السلفة', 'product' => 'cash-advance', 'colors' => $soft],
        'loan_guide' => ['name' => 'دليل السلفة', 'product' => 'cash-advance', 'colors' => $soft],
    ];
}
function site_finance_is_design($design) {
    return is_string($design) && isset(site_finance_designs()[$design]);
}
function site_finance_palette($design, $color) {
    $colors = site_finance_designs()[$design]['colors'];
    return $colors[$color] ?? reset($colors);
}
function site_finance_line($value, $max) {
    $line = is_string($value) ? trim($value) : '';
    return $line === '' || mb_strlen($line) > $max || preg_match('/[<>\x00-\x1F]|\d{7,}|https?:|www\./iu', $line) ? null : $line;
}
/** @return array{0:array,1:array<int,string>} the clean page data and what is wrong with it */
function site_finance_validate($input, $design) {
    $product = site_finance_designs()[$design]['product'];
    if (!is_array($input) || ($input['product'] ?? null) !== $product) return [[], ['بيانات الصفحة غير موجودة أو لا تناسب هذا التصميم.']];
    if ($product === 'cash-advance') {
        [$low, $high] = [$input['amount_min'] ?? null, $input['amount_max'] ?? null];
        if (!is_int($low) || !is_int($high) || $low < 100 || $high < $low || $high > 100000000000) return [[], ['مدى مبلغ السلفة مطلوب.']];
        return [['product' => $product, 'amount_min' => $low, 'amount_max' => $high], []];
    }
    $title = site_finance_line($input['title'] ?? null, 120);
    if ($title === null) return [[], ['عنوان الصفحة مطلوب، سطر واحد بلا أرقام هواتف ولا روابط.']];
    $lines = $input['lines'] ?? null;
    if (!is_array($lines) || count($lines) < 3 || count($lines) > 25) return [[], ['قائمة الصفحة من 3 إلى 25 سطراً.']];
    $clean = [];
    foreach ($lines as $line) {
        $line = site_finance_line($line, 500);
        if ($line === null) return [[], ['كل سطر في القائمة حتى 500 حرف، بلا أرقام هواتف ولا روابط.']];
        $clean[] = $line;
    }
    return [['product' => $product, 'title' => $title, 'lines' => $clean], []];
}
function site_finance_money($halalas) {
    return number_format(intdiv($halalas, 100)) . ($halalas % 100 ? '.' . str_pad((string) ($halalas % 100), 2, '0', STR_PAD_LEFT) : '');
}
