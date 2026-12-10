document.addEventListener('DOMContentLoaded',()=>{
  const form=document.getElementById('settings-form');
  const parsed=JSON.parse(document.getElementById('page-editor-data').textContent);
  const state=Array.isArray(parsed)?{}:parsed;
  Object.keys(state).forEach(id=>{if(Array.isArray(state[id]))state[id]={};});
  const hidden=document.getElementById('page-edits-json');
  const select=document.getElementById('page-editor-page');
  const fields=[...document.querySelectorAll('[data-page-field]')];
  const sections=[...document.querySelectorAll('[data-page-section]')];
  const status=document.getElementById('page-editor-status');
  const galleryPanel=document.getElementById('cooking-gallery-editor');
  const galleryList=document.getElementById('cooking-gallery-list');
  const galleryStatus=document.getElementById('cooking-gallery-status');
  const galleryFiles=document.getElementById('cooking-gallery-files');
  const galleryURL=document.getElementById('cooking-gallery-url');
  let gallery=[];
  let activity=null,page=null,revision=0;
  const auditStatus=document.getElementById('page-audit-status');
  const auditResults=document.getElementById('page-audit-results');
  let auditedRevision=null;
  function changed(event){if(['page-editor-page','preview-group'].includes(event.target?.id))return;revision++;if(auditedRevision!==null){auditStatus.textContent='تغيرت البيانات؛ أعد الفحص لتحديث الملاحظات.';auditResults.replaceChildren();auditedRevision=null;}}
  form.addEventListener('input',changed);
  form.addEventListener('change',changed);
  function flush(){
    if(!activity||!page)return;
    const edit={};
    fields.forEach(input=>{if(!input.disabled&&input.value.trim())edit[input.dataset.pageField]=input.value.trim();});
    if(activity==='event_cooking'&&page!=='privacy'&&gallery.length)edit.hero_gallery=gallery.map(slide=>({...slide}));
    const visibility={};sections.forEach(input=>{if(!input.checked)visibility[input.dataset.pageSection]=false;});
    if(Object.keys(visibility).length)edit.sections=visibility;
    state[activity]??={};
    if(Object.keys(edit).length)state[activity][page]=edit;else delete state[activity][page];
    hidden.value=JSON.stringify(state[activity]);
  }
  function load(){
    const edit=state[activity]?.[page]||{};
    gallery=(edit.hero_gallery||[]).map(slide=>({...slide}));
    galleryPanel.hidden=activity!=='event_cooking'||page==='privacy';
    galleryStatus.textContent='';galleryURL.value='';renderGallery();
    fields.forEach(input=>{input.value=edit[input.dataset.pageField]||'';input.disabled=page==='privacy'&&['price','availability','terms'].includes(input.dataset.pageField);});
    sections.forEach(input=>{input.checked=edit.sections?.[input.dataset.pageSection]!==false;});
    document.getElementById('page-service-fields').hidden=page==='privacy';
    status.textContent='تعديل هذه الصفحة مستقل؛ الحقول الفارغة تستخدم المحتوى الأصلي.';
    hidden.value=JSON.stringify(state[activity]||{});
  }
  function sync(nextActivity,options){
    const before=activity,previous=page;flush();activity=nextActivity;
    const target=before===activity&&options.some(option=>option.value===previous)?previous:'index';
    const signature=options.map(option=>option.value+'|'+option.text).join('\n');
    if(select.dataset.signature!==signature){select.replaceChildren();options.forEach(option=>select.add(new Option(option.text,option.value)));select.dataset.signature=signature;}
    select.value=target;page=target;
    if(before!==activity||previous!==page)load();
    hidden.value=JSON.stringify(state[activity]||{});
  }
  select.addEventListener('change',()=>{
    flush();page=select.value;load();
    const preview=document.getElementById('preview-group');preview.value=page;preview.dispatchEvent(new Event('change',{bubbles:true}));
  });
  document.getElementById('page-editor').addEventListener('input',event=>{if(event.target.matches('[data-page-field],[data-page-section]')){flush();status.textContent='تغييرات غير محفوظة؛ راجع المعاينة ثم احفظ.';}});
  document.getElementById('page-editor').addEventListener('change',flush);
  form.addEventListener('submit',flush);
  form.addEventListener('submit',event=>{if(galleryFiles.disabled){event.preventDefault();galleryStatus.textContent='انتظر اكتمال رفع الصور، ثم احفظ التغييرات.';}});
  document.getElementById('page-reset').addEventListener('click',()=>{
    if(state[activity])delete state[activity][page];load();flush();
    status.textContent='أعيدت الصفحة للأصل في النموذج؛ اضغط حفظ لتطبيق ذلك.';
    form.dispatchEvent(new Event('input',{bubbles:true}));
  });
  document.getElementById('page-copy-generated').addEventListener('click',async()=>{
    flush();const requestedActivity=activity,requestedPage=page,requestedRevision=revision;
    const data=new FormData(form);data.set('action','editor_defaults');data.set('preview_group',page);
    status.textContent='جاري قراءة النصوص الحالية…';
    try{
      const response=await fetch('admin.php',{method:'POST',body:data});
      if(response.redirected&&response.url.includes('admin-login.php')){location.href='admin-login.php';return;}
      const result=await response.json();if(!response.ok)throw Error(result.error||'أكمل البيانات الصحيحة أولاً.');
      if(activity!==requestedActivity||page!==requestedPage)return;
      if(revision!==requestedRevision){status.textContent='تغيرت البيانات أثناء القراءة؛ أعد نسخ النصوص عند الحاجة.';return;}
      Object.entries(result.fields).forEach(([key,value])=>{const input=fields.find(input=>input.dataset.pageField===key);if(input&&!input.disabled)input.value=value;});
      flush();status.textContent='نُسخت النصوص إلى هذه الصفحة فقط، دون حفظ.';form.dispatchEvent(new Event('input',{bubbles:true}));
    }catch(error){status.textContent=error.message||'تعذر قراءة النصوص.';}
  });
  function selectPage(next){if(![...select.options].some(option=>option.value===next))return;flush();page=next;select.value=next;load();}
  function galleryChanged(){flush();form.dispatchEvent(new Event('input',{bubbles:true}));status.textContent='صور السلايدر تغيّرت في النموذج؛ راجع المعاينة ثم احفظ.';}
  function renderGallery(){
    galleryList.replaceChildren();
    gallery.forEach((slide,index)=>{
      const item=document.createElement('li');
      const image=document.createElement('img');image.src=slide.src;image.alt=slide.alt||`الصورة ${index+1}`;image.loading='lazy';
      const label=document.createElement('label');label.className='field';const caption=document.createElement('span');caption.textContent=`وصف الصورة ${index+1}`;
      const alt=document.createElement('input');alt.value=slide.alt;alt.maxLength=300;alt.addEventListener('input',()=>{slide.alt=alt.value;galleryChanged();});label.append(caption,alt);
      const actions=document.createElement('div');actions.className='page-editor-actions';
      [['للأعلى',-1],['للأسفل',1],['إزالة',0]].forEach(([text,delta])=>{const button=document.createElement('button');button.type='button';button.className='button button-light';button.textContent=text;button.setAttribute('aria-label',`${text} — الصورة ${index+1}`);button.disabled=delta!==0&&(index+delta<0||index+delta>=gallery.length);button.addEventListener('click',()=>{if(delta===0)gallery.splice(index,1);else [gallery[index],gallery[index+delta]]=[gallery[index+delta],gallery[index]];renderGallery();galleryChanged();galleryList.children[Math.min(index+delta,gallery.length-1)]?.querySelector('button')?.focus();});actions.append(button);});
      item.append(image,label,actions);galleryList.append(item);
    });
  }
  document.getElementById('cooking-gallery-add').addEventListener('click',()=>{
    const src=galleryURL.value.trim();
    if(gallery.length>=10){galleryStatus.textContent='الحد الأقصى 10 صور.';return;}
    if(!src||!(/^(https:\/\/|assets\/|maidweb\/image\/)/.test(src))){galleryStatus.textContent='أدخل رابط HTTPS أو اختر صورة من المكتبة.';return;}
    gallery.push({src,alt:''});galleryURL.value='';renderGallery();galleryChanged();galleryStatus.textContent='أضيفت الصورة إلى القائمة؛ احفظ بعد المعاينة.';
  });
  galleryFiles.addEventListener('change',async()=>{
    const files=[...galleryFiles.files];if(!files.length)return;
    if(gallery.length+files.length>10){galleryStatus.textContent='اختر صوراً بحيث لا يتجاوز المجموع 10 صور.';galleryFiles.value='';return;}
    const targetActivity=activity,targetPage=page;
    galleryFiles.disabled=true;
    try{
      for(const file of files){
        if(file.size>8*1024*1024){galleryStatus.textContent=`لم تُرفع ${file.name}: الحد الأقصى 8 ميغابايت.`;break;}
        galleryStatus.textContent=`جاري رفع ${file.name}…`;
        const data=new FormData();data.set('csrf',form.querySelector('[name="csrf"]').value);data.set('image',file);
        const response=await fetch('admin-cooking-upload.php',{method:'POST',body:data});
        if(response.redirected&&response.url.includes('admin-login.php')){location.href='admin-login.php';return;}
        const result=await response.json();if(!response.ok)throw Error(result.error||'تعذر رفع الصورة.');
        if(activity===targetActivity&&page===targetPage){
          if(gallery.length>=10){galleryStatus.textContent='وصلت القائمة إلى 10 صور.';break;}
          gallery.push({src:result.src,alt:''});renderGallery();galleryChanged();
        }else{
          state[targetActivity]??={};state[targetActivity][targetPage]??={};
          const saved=state[targetActivity][targetPage].hero_gallery??=[];if(saved.length<10)saved.push({src:result.src,alt:''});
        }
        galleryStatus.textContent='تم الرفع؛ الصور محفوظة في القائمة الخاصة بالصفحة المختارة عند بدء الرفع. احفظ التغييرات لنشرها.';
      }
    }catch(error){galleryStatus.textContent=error.message||'تعذر رفع الصورة؛ حاول مجدداً.';}
    finally{galleryFiles.disabled=false;galleryFiles.value='';}
  });
  window.sitePageEditor={sync,flush,selectPage};
  document.getElementById('page-audit').addEventListener('click',async event=>{
    flush();const requestedRevision=revision,requestedActivity=activity;const button=event.currentTarget;
    const data=new FormData(form);data.set('action','content_audit');
    button.disabled=true;auditResults.replaceChildren();auditStatus.textContent='جاري فحص صفحات النشاط…';
    try {
      const response=await fetch('admin.php',{method:'POST',body:data});
      if(response.redirected&&response.url.includes('admin-login.php')){location.href='admin-login.php';return;}
      const result=await response.json();if(!response.ok)throw Error(result.error||'تعذر فحص المحتوى.');
      if(revision!==requestedRevision||activity!==requestedActivity){auditStatus.textContent='تغيرت البيانات أثناء الفحص؛ أعد الفحص للحصول على النتائج الحالية.';return;}
      auditedRevision=revision;
      auditStatus.textContent=`فُحصت ${result.page_count} صفحة: ${result.issue_count} ملاحظة للمراجعة. `+(result.issue_count?'':'لم تظهر ملاحظات ضمن الفحوص المتاحة.');
      result.issues.forEach(issue=>{
        const item=document.createElement('li');
        const open=document.createElement('button');open.type='button';open.className='audit-page-link';open.textContent=issue.label;
        open.addEventListener('click',()=>{select.value=issue.page;select.dispatchEvent(new Event('change',{bubbles:true}));const input=fields.find(input=>input.dataset.pageField===issue.field);if(input){const details=input.closest('details');if(details)details.open=true;input.focus();}});
        const text=document.createElement('span');text.textContent=issue.field_label+': '+issue.message+' '+issue.suggestion;
        item.append(open,text);
        issue.related_pages.forEach(slug=>{
          const related=document.createElement('button');related.type='button';related.className='audit-page-link';
          related.textContent='مراجعة الصفحة المطابقة';related.addEventListener('click',()=>{select.value=slug;select.dispatchEvent(new Event('change',{bubbles:true}));});item.append(related);
        });
        auditResults.append(item);
      });
    }catch(error){auditStatus.textContent=error.message||'تعذر فحص المحتوى.';}
    finally{button.disabled=false;}
  });
});
