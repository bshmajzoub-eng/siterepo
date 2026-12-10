<meta name="google-site-verification" content="<?= site_escape($verification) ?>">
<meta name="keywords" content="<?= site_escape($meta_name) ?>">
<meta name="author" content="<?= site_escape($client_name) ?>">
<meta property="og:title" content="<?= site_escape($page_title) ?>">
<meta property="og:description" content="<?= site_escape($page_description) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="ar_SA">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'LocalBusiness',
    'name' => $client_name, 'description' => $page_description,
    'telephone' => $phone_number, 'areaServed' => $target_cities,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => $target_cities, 'addressCountry' => 'SA']
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php
$palette = ['red' => '#aa4545', 'blue' => '#3f6d9d', 'green' => '#49815a', 'purple' => '#785498', 'pink' => '#ad6585'];
if (isset($palette[$colorpage])): ?>
<style>.hero {background: <?= $palette[$colorpage] ?>;} .hero-call,.cta-button {background-color: <?= $palette[$colorpage] ?>;}</style>
<?php endif; ?>
<style>.office-about {line-height:1.9;margin:16px auto 24px;max-width:850px;white-space:normal;overflow-wrap:anywhere;}</style>
