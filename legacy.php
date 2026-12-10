<?php
$page_slug='index';
require_once __DIR__.'/site-bootstrap.php';
require_once __DIR__.'/site-render.php';
echo site_render($settings,$page_slug);
exit;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
<meta name="google-site-verification" content="<?php echo htmlspecialchars($verification); ?>" />
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta content="<?php echo htmlspecialchars($client_name); ?> | متخصصون في تأجير الخادمات في <?php echo htmlspecialchars($target_cities); ?>. نوفر خدمات موثوقة وسريعة في توفير خادمات منزليات بمواصفات عالية الجودة. اتصل بنا الآن <?php echo htmlspecialchars($phone_number); ?>." name="description"/>
<meta content="تأجير خادمات, تأجير خادمات <?php echo htmlspecialchars($target_cities); ?>, خادمات منزليات <?php echo htmlspecialchars($target_cities); ?>, تأجير خادمات <?php echo htmlspecialchars($target_cities); ?>, خدمة خادمات <?php echo htmlspecialchars($target_cities); ?>, خدمات منزلية, خادمات مضمونات, خادمات مدربات, خادمات من <?php echo htmlspecialchars($target_cities); ?>, تأجير خادمات موثوق" name="keywords"/>
<meta content="<?php echo htmlspecialchars($client_name); ?>" name="author"/>
<meta content="تأجير خادمات في <?php echo htmlspecialchars($target_cities); ?> - <?php echo htmlspecialchars($client_name); ?><?php echo htmlspecialchars($phone_number); ?>" property="og:title"/>
<meta content="شركة <?php echo htmlspecialchars($client_name); ?> تقدم خدمات تأجير الخادمات المنزليات في <?php echo htmlspecialchars($target_cities); ?>. خدمات موثوقة وسريعة مع خادمات مدربات ومؤمنات. اتصل بنا الآن <?php echo htmlspecialchars($phone_number); ?>." property="og:description"/>
<meta content="website" property="og:type"/>
<meta content="ar_SA" property="og:locale"/>
<link id="canonicalLink" href="" rel="canonical"/>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="maidweb/styles.css">
<title>تأجير خادمات بالشهر والساعة<?php echo htmlspecialchars($client_name); ?> - <?php echo htmlspecialchars($phone_number); ?></title>
</head>

<body>
  <header class="hero">
    <div class="hero__inner">
      <div class="hero__text-group">
<H5 class="hero__title">
  <a href="#features-section" class="hero-icon-link" title="عرض التفاصيل">
    <img src="maidweb/image/menu-icon.png" alt="التفاصيل" class="hero-icon">
  </a>
  <?php echo htmlspecialchars($client_name); ?>
</H5>
<p class="hero__subtitle">
          تأجير الخادمات <strong>والطباخات بالشهر والساعة</strong> في <span><?php echo htmlspecialchars($target_cities); ?>
        </p>
      </div>
      <a class="hero-call" href="tel:<?php echo htmlspecialchars($phone_number); ?>">اتصل الآن <?php echo htmlspecialchars($phone_number); ?></a>
      <img class="hero__image" src="maidweb/image/maid.png" alt="خادمة منزلية" />
    </div>
  </header>

  <main id="content">
    <section class="main-card">
      <img class="window-image" src="maidweb/image/black-houe.png" alt="نافذة" />
      <H5 class="main-title"><?php echo htmlspecialchars($address); ?></H5>
      <div class="cta-section">
        <a class="cta-button" href="tel:<?php echo htmlspecialchars($phone_number); ?>">اتصل الآن</a>
        <br>
        <a class="request-button" target="_blank" rel="noopener" href="https://wa.me/<?php echo htmlspecialchars($phone_number2); ?>">أرسل واتساب</a>
      </div>
    </section>

    <section id="features-section" class="features-section">
      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>مرونة حسب احتياجك</h3>
          <p>نقدم لك خيارات متعددة لتأجير <strong>شغالات بالشهر والساعة</strong> أو <strong>عاملات منزلية بالشهر والساعة</strong> بما يتناسب مع احتياجاتك.</p>
        </div>
      </div>

      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>أسعار تنافسية وخيارات دفع مريحة</h3>
          <p>نوفر خدماتنا بأسعار مدروسة تناسب مختلف الاحتياجات والميزانيات مع خيارات دفع مرنة.</p>
        </div>
      </div>

      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>خدمات خادمات وعاملات بالشهر والساعة بخبرة عالية</h3>
          <p>جميع <strong>خادمات بالشهر والساعة</strong> و<strong>عاملات بالشهر والساعة</strong> يخضعن لتدريبات دقيقة في أعمال التنظيف، الطبخ، والعناية المنزلية، مع إمكانية توفير <strong>شغاله بالشهر والساعة <?php echo htmlspecialchars($target_cities); ?></strong> أو <strong>خادمات بالشهر والساعة <?php echo htmlspecialchars($target_cities); ?></strong>.</p>
        </div>
      </div>

      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>إجراءات سريعة وبسيطة بدون تعقيدات</h3>
          <p>نوفر لك عملية حجز واستقدام <strong>شغالات بالشهر والساعة <?php echo htmlspecialchars($target_cities); ?></strong> أو الحصول على <strong>أرقام شغالات بالشهر والساعة</strong> بسهولة وسرعة دون الحاجة لإجراءات طويلة.</p>
        </div>
      </div>

      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>ضمان جودة الخدمة والمتابعة المستمرة</h3>
          <p>نحرص على متابعة أداء <strong>شغالات بالشهر والساعة</strong> و<strong>عاملات بالشهر والساعة</strong> بشكل دوري للتأكد من تقديم الخدمة بأعلى مستوى.</p>
        </div>
      </div>

      <div class="feature-item">
        <div class="check-icon"></div>
        <div class="feature-content">
          <h3>خدمة عملاء متاحة دائماً لخدمتك</h3>
          <p>فريق الدعم متواجد دائماً لمساعدتك والإجابة عن استفسارك بخصوص <strong>تأجير شغالات بالشهر والساعة</strong>، <strong>مكتب خادمات بالشهر والساعة</strong>، أو <strong>مكتب عاملات بالشهر والساعة</strong> حتى تجد الخدمة الأنسب لك.</p>
        </div>
      </div>
    </section>

    <footer class="footer">
      <p>
        تم التصميم بواسطة
        <a href="http://mntsher.com/" target="_blank" rel="noopener">منتشر للتسويق الالكتروني</a>
        <br>
        <a href="http://mntsher.com/" target="_blank" rel="noopener">اطلب الحملات التسويقية الآن من منتشر</a>
        <br>
        التسويق الالكتروني
        <a href="http://mntsher.com/" target="_blank" rel="noopener">منتشر</a>
        | منتشر خيارك الأفضل دائمًا لعمل الحملات التسويقية
      </p>
    </footer>
	<script src="newdesign/tracking.js" defer></script>
	
  </main>

<!-- واتساب: يمين -->
<div class="fab-wrap fab-wrap--right">
  <a class="fab fab--wa" target="_blank" rel="noopener"
     href="https://wa.me/<?php echo htmlspecialchars($phone_number2); ?>" aria-label="واتساب">
    <!-- ✅ SVG جديد ونظيف -->
    <svg class="fab-svg" viewBox="0 0 24 24" aria-hidden="true" role="img" focusable="false">
      <defs>
        <filter id="waGlow" x="-50%" y="-50%" width="200%" height="200%">
          <feDropShadow dx="0" dy="1" stdDeviation="1.2" flood-opacity="0.25"/>
        </filter>
      </defs>
      <path filter="url(#waGlow)" fill="#FFFFFF"
        d="M20.52 3.48A11.9 11.9 0 0 0 12.06 0C5.66 0 .45 5.21.45 11.62c0 2.05.54 4.04 1.57 5.8L0 24l6.75-1.98a11.58 11.58 0 0 0 5.31 1.32h.01c6.4 0 11.61-5.21 11.61-11.62 0-3.1-1.21-6.01-3.16-8.24zM12.07 21.3c-1.68 0-3.33-.45-4.77-1.31l-.34-.2-4 .12 1.14-3.9-.22-.35a9.6 9.6 0 0 1-1.46-5.04c0-5.31 4.32-9.63 9.64-9.63 2.57 0 4.98 1 6.8 2.82a9.54 9.54 0 0 1 2.83 6.81c0 5.32-4.32 9.63-9.64 9.63zm5.55-7.18c-.3-.15-1.77-.87-2.05-.97-.28-.1-.48-.15-.68.15-.2.3-.78.98-.96 1.17-.18.2-.35.22-.64.08-.78-.39-2.96-1.37-4.22-3.26-.32-.44.32-.41.93-1.37.1-.15.05-.28-.02-.4-.08-.1-.68-1.63-.93-2.23-.24-.58-.49-.5-.68-.5h-.58c-.2 0-.4.06-.6.28-.2.22-.78.77-.78 1.87 0 1.1.8 2.16.92 2.31.11.15 1.58 2.41 3.83 3.38 1.31.57 1.82.62 2.47.52.39-.06 1.77-.72 2.02-1.41.25-.7.25-1.29.17-1.41-.08-.12-.28-.2-.58-.35z"/>
    </svg>
    <span class="fab-label">خادمتك من هنا</span>
  </a>
</div>

<!-- اتصال: يسار -->
<div class="fab-wrap fab-wrap--left">
  <a class="fab fab--call" href="tel:<?php echo htmlspecialchars($phone_number); ?>" aria-label="اتصال">
    <!-- سماعة الهاتف SVG -->
    <svg class="fab-svg" viewBox="0 0 24 24" aria-hidden="true" role="img" focusable="false">
      <path fill="#FFFFFF"
        d="M6.62 10.79a15.053 15.053 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1v3.5a1 1 0 0 1-1 1C10.3 21.01 2.99 13.7 2.99 4.99a1 1 0 0 1 1-1H7.5a1 1 0 0 1 1 1c0 1.23.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.21z"/>
    </svg>
    <span hidden class="fab-label"></span>
  </a>
</div>
