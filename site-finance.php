<?php
/**
 * The loan and cash-advance designs: their palettes and the cost data every one of their pages must show.
 * The numbers are computed by the Mntsher panel (one place for the math); the site only checks and prints them.
 * Money is in halalas, rates in basis points.
 */
function site_finance_designs() {
    $soft = [
        'blue' => ['name' => 'الأزرق والكحلي', 'primary' => '#2563eb', 'dark' => '#102449', 'soft' => '#edf3ff'],
        'green' => ['name' => 'الأخضر الهادئ', 'primary' => '#087f65', 'dark' => '#103d35', 'soft' => '#eaf7f2'],
        'purple' => ['name' => 'البنفسجي', 'primary' => '#7546d8', 'dark' => '#291d4d', 'soft' => '#f2edff'],
        'gold' => ['name' => 'الكحلي والذهبي', 'primary' => '#866321', 'dark' => '#14253e', 'soft' => '#faf4e8'],
    ];
    return [
        'loan_card' => ['name' => 'بطاقة القرض', 'colors' => [
            'green' => ['name' => 'أخضر', 'primary' => '#1f5f51', 'dark' => '#17473d', 'soft' => '#e6f5ef'],
            'blue' => ['name' => 'أزرق', 'primary' => '#0f5ca8', 'dark' => '#0a3f7a', 'soft' => '#dcefff'],
            'gold' => ['name' => 'ذهبي', 'primary' => '#8a6207', 'dark' => '#5c3f03', 'soft' => '#f6e8c6'],
            'gray' => ['name' => 'رمادي', 'primary' => '#4b5766', 'dark' => '#263241', 'soft' => '#eaeef3'],
            'red' => ['name' => 'أحمر', 'primary' => '#9f2f2f', 'dark' => '#6f1f1f', 'soft' => '#fbe7e7'],
        ]],
        'loan_compact' => ['name' => 'البطاقة المختصرة', 'colors' => $soft],
        'loan_guide' => ['name' => 'الصفحة التعريفية', 'colors' => $soft],
    ];
}
function site_finance_is_design($design) {
    return is_string($design) && isset(site_finance_designs()[$design]);
}
function site_finance_palette($design, $color) {
    $colors = site_finance_designs()[$design]['colors'];
    return $colors[$color] ?? reset($colors);
}
/** Third-party finance companies, shown only on cash-advance pages of the guide design. */
function site_finance_providers() {
    return [
        'tabby' => ['name' => 'تابي', 'category' => 'تقسيط المشتريات', 'url' => 'https://tabby.sa/ar-SA', 'description' => 'تعرّف على خيارات تقسيم قيمة مشترياتك على دفعات لدى تابي.'],
        'tamara' => ['name' => 'تمارا', 'category' => 'تقسيط المشتريات', 'url' => 'https://tamara.co/ar-sa', 'description' => 'اطّلع على خطط تقسيط المشتريات والمتاجر المتاحة لدى تمارا.'],
        'emkan' => ['name' => 'إمكان', 'category' => 'التمويل الشخصي', 'url' => 'https://www.emkanfinance.com.sa/ar/direct-finance', 'description' => 'اطّلع على التمويل الشخصي المباشر ومتطلبات التقديم لدى إمكان.'],
    ];
}
/** @return array{0:array,1:array<int,string>} the clean cost data and what is wrong with it */
function site_finance_validate($input) {
    if (!is_array($input)) return [[], ['بيانات التكلفة والشروط غير موجودة.']];
    $product = $input['product'] ?? null;
    if (!in_array($product, ['loans', 'cash-advance'], true)) return [[], ['نوع المنتج التمويلي غير معروف.']];
    $ranges = [
        'rate_bp' => [1, 10000], 'fee_bp' => [0, 2000], 'min_months' => [3, 360], 'max_months' => [3, 360],
        'max_apr_bp' => [1, 100000], 'example_amount' => [100, 100000000000], 'example_months' => [3, 360],
        'example_profit' => [0, 100000000000], 'example_fees' => [0, 100000000000], 'example_total' => [100, 100000000000],
        'example_installment' => [1, 100000000000], 'example_apr_bp' => [1, 100000],
        'amount_min' => [0, 100000000000], 'amount_max' => [0, 100000000000],
    ];
    $clean = ['product' => $product];
    foreach ($ranges as $key => [$low, $high]) {
        $value = $input[$key] ?? (strpos($key, 'amount_') === 0 ? 0 : null);
        if (!is_int($value) || $value < $low || $value > $high) return [[], ['بيانات التكلفة ناقصة أو خارج الحدود: ' . $key . '.']];
        $clean[$key] = $value;
    }
    // Only the lowest rate is known: the page then says «starts from» and claims no ceiling.
    $clean['rate_is_minimum'] = ($input['rate_is_minimum'] ?? false) === true;
    $conditions = $input['conditions'] ?? [];
    if (!is_array($conditions) || count($conditions) > 10) return [[], ['شروط العميل حتى 10 أسطر.']];
    $clean['conditions'] = [];
    foreach ($conditions as $line) {
        $line = is_string($line) ? trim($line) : '';
        if ($line === '' || mb_strlen($line) > 120 || preg_match('/\d{7,}|https?:|www\./iu', $line)) return [[], ['كل شرط سطر قصير بلا أرقام هواتف ولا روابط.']];
        $clean['conditions'][] = $line;
    }
    $disclaimer = is_string($input['disclaimer'] ?? null) ? trim($input['disclaimer']) : '';
    if (mb_strlen($disclaimer) < 40 || mb_strlen($disclaimer) > 1500) return [[], ['إخلاء المسؤولية مطلوب (من 40 إلى 1500 حرف).']];
    $clean['disclaimer'] = $disclaimer;
    $errors = [];
    if ($clean['min_months'] > $clean['max_months']) $errors[] = 'أقل مدة أطول من أطول مدة.';
    if ($clean['example_months'] < $clean['min_months'] || $clean['example_months'] > $clean['max_months']) $errors[] = 'مدة المثال خارج مدة السداد.';
    if ($clean['example_total'] !== $clean['example_amount'] + $clean['example_profit'] + $clean['example_fees']) $errors[] = 'إجمالي المثال لا يطابق مجموع بنوده.';
    if ($clean['max_apr_bp'] < $clean['example_apr_bp']) $errors[] = 'أعلى نسبة سنوية أقل من نسبة المثال.';
    if ($product === 'cash-advance' && ($clean['amount_min'] < 1 || $clean['amount_max'] < $clean['amount_min'])) $errors[] = 'مدى مبلغ السلفة مطلوب.';
    return [$errors ? [] : $clean, $errors];
}
function site_finance_money($halalas) {
    return number_format(intdiv($halalas, 100)) . ($halalas % 100 ? '.' . str_pad((string) ($halalas % 100), 2, '0', STR_PAD_LEFT) : '');
}
function site_finance_percent($bp) {
    return rtrim(rtrim(number_format($bp / 100, 2), '0'), '.') . '%';
}
