<?php
require_once __DIR__.'/admin-auth.php';admin_require_login();
if(!isset($settings)){header('Location: admin.php',true,303);exit;}
$editorFields=site_page_edit_fields();
function admin_page_input($key,$fields,$rows=0,$hint='') {
    [$label,$limit]=$fields[$key];
    echo '<label class="field"><span>'.site_escape($label).'</span>';
    if($rows)echo '<textarea data-page-field="'.$key.'" rows="'.$rows.'" maxlength="'.$limit.'" placeholder="فارغ = المحتوى الأصلي"></textarea>';
    else echo '<input data-page-field="'.$key.'" maxlength="'.$limit.'" placeholder="فارغ = المحتوى الأصلي"'.(in_array($key,['hero_image','detail_image','icon_image'],true)?' list="page-image-library" dir="ltr"':'').'>';
    if($hint!=='')echo '<small>'.site_escape($hint).'</small>';
    echo '</label>';
}
?>
<section class="panel-card" id="page-editor"><div class="section-heading"><span class="section-number">08</span><div><h2>تحرير الصفحات والخدمات</h2><p>كل صفحة لها نصوص وصور وأقسام وتفاصيل مستقلة. لا تُحفظ التغييرات إلا بزر الحفظ.</p></div></div>
<input type="hidden" id="page-edits-json" name="page_edits_json" value="<?= site_escape(json_encode((object)($settings['page_edits'][$settings['activity_type']]??[]),JSON_UNESCAPED_UNICODE)) ?>">
<label class="field"><span>الصفحة التي تريد تحريرها</span><select id="page-editor-page"><option value="index">الرئيسية</option></select></label>
<div class="page-editor-actions"><button type="button" class="button button-light" id="page-copy-generated">نسخ النصوص الأصلية للتحرير</button><button type="button" class="button button-light" id="page-reset">إعادة هذه الصفحة للأصل</button></div>
<p class="field-hint">الحفظ يخص النشاط المختار وصفحاته. احفظ تعديلات النشاط قبل حفظ نشاط مختلف؛ التعديلات تبقى في النموذج فقط حتى الحفظ.</p>
<p class="field-hint" id="page-editor-status" role="status">الحقول الفارغة تستخدم المحتوى الأصلي. يمكنك مراجعة التغيير في المعاينة.</p>
<div class="page-content-audit"><button type="button" class="button button-light" id="page-audit">فحص محتوى الصفحات</button><p class="field-hint">يفحص النصوص الفعلية للنشاط المختار، بما فيها تعديلات النموذج غير المحفوظة. الملاحظات للمراجعة ولا تمنع الحفظ أو تعدّل النصوص. ليست تقييماً لترتيب نتائج البحث.</p><p id="page-audit-status" role="status" aria-live="polite"></p><ul id="page-audit-results"></ul></div>
<details class="page-editor-group" open><summary>عنوان الصفحة والمحتوى والأزرار</summary><div class="form-grid">
<?php foreach(['title','headline','meta_description','keywords','lead','about','tasks','benefit','detail','brand_tagline','contact_text','call_label','whatsapp_label'] as $field)admin_page_input($field,$editorFields,in_array($field,['about','lead','meta_description','keywords','tasks','detail','contact_text'],true)?3:0); ?>
</div></details>
<details class="page-editor-group"><summary>عناوين الأقسام والمزايا والخطوات والأسئلة</summary><div class="form-grid">
<?php foreach(['about_heading','scope_heading','features_heading','steps_heading','faq_heading','services_heading','contact_heading'] as $field)admin_page_input($field,$editorFields); ?>
</div>
<?php admin_page_input('features_text',$editorFields,5,'كل ميزة بسطر: العنوان | الوصف');admin_page_input('steps_text',$editorFields,4,'كل خطوة بسطر مستقل، حتى 12 خطوة.');admin_page_input('faq_text',$editorFields,6,'كل سؤال بسطر: السؤال | الجواب. حتى 12 سطراً لكل قسم.'); ?>
</details>
<details class="page-editor-group"><summary>الصور والأيقونة والنصوص البديلة</summary><p class="field-hint">اختر ملفاً من مكتبة الموقع أو أدخل رابط صورة HTTPS. لا يرفع هذا الحقل ملفات من الجهاز.</p><div class="form-grid">
<?php foreach(['hero_image','hero_alt','detail_image','detail_alt','icon_image'] as $field)admin_page_input($field,$editorFields); ?>
</div><datalist id="page-image-library">
<?php
$imageRoot=__DIR__.'/assets/activities';
if(is_dir($imageRoot))foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($imageRoot,FilesystemIterator::SKIP_DOTS)) as $image) {
    if(in_array(strtolower($image->getExtension()),['svg','jpg','jpeg','webp','png'],true)) {
        $relative=str_replace('\\','/',substr($image->getPathname(),strlen(__DIR__)+1));
        $assetName=pathinfo($image->getPathname(),PATHINFO_FILENAME);$isPhoto=substr($assetName,-6)==='-photo';$isIcon=substr($assetName,-5)==='-icon';
        $groupId=$isIcon?substr($assetName,0,-5):$assetName;
        if($isPhoto)$groupId=substr($assetName,0,-6);
        $definition=site_activity_group(basename(dirname($image->getPathname())),$groupId);
        $label=($definition['label']??$groupId).($isIcon?' — أيقونة':($isPhoto?' — صورة مولّدة':' — رسم توضيحي'));
        echo '<option value="'.site_escape($relative).'" label="'.site_escape($label).'"></option>';
    }
}
foreach(['assets/newdesign/image/maid.png','assets/khadimat2/hero_image.png','assets/khadimat3/image/maid.png','maidweb/image/maid.png','maidweb/image/black-houe.png'] as $image)if(is_file(__DIR__.'/'.$image))echo '<option value="'.$image.'"></option>';
?>
</datalist></details>
<details class="page-editor-group" id="cooking-gallery-editor" hidden><summary>سلايدر صور الهيدر — صور الزبون</summary>
<p class="field-hint">حتى 10 صور لهذه الصفحة. ارفع صور JPG أو PNG أو WebP من جهازك (حتى 8 ميغابايت للصورة)، أو أضف رابط صورة. رتّبها بالأسهم واكتب وصفاً لكل صورة. بعد المعاينة اضغط «حفظ التغييرات» لتظهر على الموقع. حذف الصورة من القائمة لا يحذف ملفها من المكتبة.</p>
<label class="field"><span>رفع صور من الجهاز</span><input type="file" id="cooking-gallery-files" accept="image/jpeg,image/png,image/webp" multiple></label>
<div class="form-grid"><label class="field"><span>رابط صورة أو مسار من المكتبة</span><input id="cooking-gallery-url" list="page-image-library" dir="ltr" maxlength="2000" placeholder="https://"></label><button type="button" class="button button-light" id="cooking-gallery-add">إضافة الصورة</button></div>
<p id="cooking-gallery-status" role="status" aria-live="polite"></p><ol id="cooking-gallery-list" class="cooking-gallery-list"></ol>
</details>
<details class="page-editor-group"><summary>إظهار الأقسام أو إخفاؤها وملاحظة التذييل</summary><div class="activity-group-grid">
<?php foreach(site_page_sections() as $key=>$label): ?><label class="activity-group"><input type="checkbox" data-page-section="<?= $key ?>" checked><span><?= site_escape($label) ?></span></label><?php endforeach; ?>
</div><?php admin_page_input('footer_note',$editorFields,3); ?></details>
<details class="page-editor-group" id="page-service-fields"><summary>المقابل والتوفر والشروط — اختيارية لهذه الصفحة</summary><p class="field-hint">لا يظهر أي صف فارغ، ولا تنتقل البيانات إلى مجموعة أخرى أو من الشهر إلى الساعة.</p>
<?php admin_page_input('price',$editorFields,2);admin_page_input('availability',$editorFields,2);admin_page_input('terms',$editorFields,4); ?>
</details>
</section>
