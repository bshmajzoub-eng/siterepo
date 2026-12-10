document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('settings-form');
  const frame = document.getElementById('site-preview');
  const status = document.getElementById('preview-status');
  const picker = document.getElementById('city-picker');
  const chips = document.getElementById('city-chips');
  const results = document.getElementById('city-results');
  const selected = new Set([...chips.querySelectorAll('input')].map(input=>input.value));
  let cityData = {cities:[],regions:[]}, timer, controller, requestNumber=0;
  const activitySelect = document.getElementById('activity-type');
  const contentData = JSON.parse(document.getElementById('activity-content-banks').textContent);
  const activityFields = [...document.querySelectorAll('[data-activity]')];
  const previewGroup = document.getElementById('preview-group');
  let lastActivity = activitySelect.value;
  function updateActivity() {
    const changed = lastActivity !== activitySelect.value;
    if (changed) {
      // Changing activity starts with explicit choices; no previous activity's copy or groups.
      activityFields.forEach(fieldset => {
        fieldset.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = false; });
        fieldset.querySelectorAll('input:not([type="checkbox"])').forEach(input => { input.value = ''; });
        fieldset.querySelectorAll('select:not(.primary-group)').forEach(select => { select.value = select.dataset.default; });
      });
      ['about', 'address', 'meta_name'].forEach(name => { form.elements[name].value = ''; });
      form.elements.content_mode.value = 'generated';
      form.elements.content_selection.value = 'auto';
      const variants = form.elements.content_selection;
      const currentVariant = contentData.states[activitySelect.value]?.content_variant || 1;
      variants.replaceChildren(new Option('تلقائي — الصيغة الحالية ' + currentVariant, 'auto'));
      Object.entries(contentData.banks[activitySelect.value]).forEach(([id, name]) => variants.add(new Option(id + ' — ' + name, id)));
      lastActivity = activitySelect.value;
      frame.srcdoc = '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><p>اختر مجموعات النشاط الجديد لمراجعة ملخصها. لم تُحفظ التغييرات.</p></html>';
      previewGroup.value='index';
    }
    activityFields.forEach(fieldset => {
      const active = fieldset.dataset.activity === activitySelect.value;
      fieldset.hidden = !active; fieldset.disabled = !active;
      if (!active) return;
      if(activitySelect.value==='used_furniture') {
        const intent=fieldset.querySelector('[name="activity_options[ad_intent]"]').value;
        const prefix={buy:'شراء',sell:'بيع',move:'نقل',dispose:'التخلص من'}[intent];
        fieldset.querySelectorAll('input[type="checkbox"]').forEach(input=>{
          input.nextElementSibling.textContent=prefix+' '+input.nextElementSibling.textContent.replace(/^(شراء|بيع|نقل|التخلص من)\s+/u,'');
        });
      }
      const groups = [...fieldset.querySelectorAll('input[type="checkbox"]:checked')];
      const primary = fieldset.querySelector('.primary-group');
      const previous = primary.value;
      primary.replaceChildren(new Option('اختر المجموعة الأساسية', ''));
      groups.forEach(input => primary.add(new Option(input.nextElementSibling.textContent, input.value)));
      primary.value = groups.length === 1 ? groups[0].value : (groups.some(input => input.value === previous) ? previous : '');
      primary.required = groups.length > 1;
      document.getElementById('service-summary').textContent = groups.length
        ? 'المجموعات المختارة: ' + groups.map(input => input.nextElementSibling.textContent).join('، ')
        : 'اختر مجموعة إعلانية واحدة على الأقل.';
      const previousPage=previewGroup.value;
      previewGroup.replaceChildren(new Option('الرئيسية','index'));
      groups.forEach(input=>{
        if(activitySelect.value==='domestic_services') {
          const period=fieldset.querySelector('[name="service_period"]').value;
          const periods=period==='both'?['month','hour']:[period==='monthly'?'month':'hour'];
          periods.forEach(suffix=>previewGroup.add(new Option(input.nextElementSibling.textContent+(suffix==='month'?' بالشهر':' بالساعة'),input.value+'-'+suffix)));
        } else previewGroup.add(new Option(input.nextElementSibling.textContent,input.value));
      });
      previewGroup.add(new Option('سياسة الخصوصية','privacy'));
      previewGroup.value=[...previewGroup.options].some(option=>option.value===previousPage)?previousPage:'index';
    });
  }
  function renderChips() {
    chips.replaceChildren();
    selected.forEach(name => {
      const chip=document.createElement('span'); chip.className='city-chip';
      const text=document.createElement('span'); text.textContent=name;
      const input=document.createElement('input'); input.type='hidden';input.name='cities[]';input.value=name;
      const button=document.createElement('button');button.type='button';button.textContent='×';button.setAttribute('aria-label','حذف '+name);
      button.addEventListener('click',()=>{selected.delete(name);renderChips();renderCities();schedulePreview();});
      chip.append(text,input,button);chips.appendChild(chip);
    });
    document.getElementById('city-count').textContent=`المدن المختارة: ${selected.size}`;
  }
  function renderCities() {
    const search=document.getElementById('city-search').value.trim();
    const region=document.getElementById('region-filter').value;
    const matches=cityData.cities.filter(city=>(!search||city.name.includes(search))&&(!region||String(city.region)===region));
    results.replaceChildren();
    for(const city of matches.slice(0,60)) {
      const button=document.createElement('button');button.type='button';button.setAttribute('aria-pressed',String(selected.has(city.name)));button.textContent=city.name;
      const subtitle=document.createElement('small');subtitle.textContent=cityData.regions.find(region=>region.id===city.region)?.name||'';button.appendChild(subtitle);
      button.addEventListener('click',()=>{selected.has(city.name)?selected.delete(city.name):selected.add(city.name);renderChips();renderCities();schedulePreview();});
      results.appendChild(button);
    }
    if(!matches.length){const p=document.createElement('p');p.textContent='لا توجد نتيجة. يمكنك إضافة المدينة في الحقل أدناه.';results.appendChild(p);}
  }
  function updateControls() {
    updateActivity();
    const domestic = activitySelect.value === 'domestic_services';
    const generated=form.elements.content_mode.value==='generated';
    document.getElementById('manual-content').hidden=generated;
    document.getElementById('manual-scope-note').hidden=domestic;
    document.getElementById('domestic-content-example').hidden=!domestic;
    document.getElementById('activity-stage-note').hidden=domestic;
    const activeFields=activityFields.find(fieldset=>!fieldset.disabled);
    const validGroups=activeFields.querySelectorAll('input[type="checkbox"]:checked').length>0 && Boolean(activeFields.querySelector('.primary-group').value);
    document.getElementById('save-settings-button').disabled=!validGroups;
    document.getElementById('new-content-button').disabled=!validGroups||!generated||form.elements.content_selection.value!=='auto';
    window.sitePageEditor?.sync(activitySelect.value,[...previewGroup.options]);
    picker.classList.toggle('is-all',form.elements.all_cities.checked);
  }
  async function preview() {
    if(controller) controller.abort();
    controller=new AbortController();const number=++requestNumber;
    const data=new FormData(form);data.set('action','preview');
    data.set('preview_group',previewGroup.value);
    status.textContent='جاري تحديث المعاينة…';
    try {
      const response=await fetch('admin.php',{method:'POST',body:data,signal:controller.signal});
      const html=await response.text();if(number!==requestNumber)return;
      if(response.redirected && response.url.includes('admin-login.php')){location.href='admin-login.php';return;}
      if(!response.ok){frame.srcdoc=html;status.textContent='أكملي البيانات الصحيحة للمعاينة';return;}
      frame.srcdoc=html;status.textContent='معاينة التغييرات قبل الحفظ';
    } catch(error) {if(error.name!=='AbortError')status.textContent='تعذر تحميل المعاينة';}
  }
  function schedulePreview(){updateControls();clearTimeout(timer);if(controller)controller.abort();requestNumber++;status.textContent='بانتظار تحديث المعاينة…';timer=setTimeout(preview,550);}
  form.addEventListener('input',schedulePreview);
  form.addEventListener('change',schedulePreview);
  form.addEventListener('submit',()=>{clearTimeout(timer);if(controller)controller.abort();});
  previewGroup.addEventListener('change',()=>{window.sitePageEditor?.selectPage(previewGroup.value);schedulePreview();});
  window.addEventListener('message',event=>{
    if(event.source!==frame.contentWindow || event.origin!==location.origin || event.data?.type!=='site-preview-group')return;
    if([...previewGroup.options].some(option=>option.value===event.data.group)) {previewGroup.value=event.data.group;window.sitePageEditor?.selectPage(previewGroup.value);schedulePreview();}
  });
  document.getElementById('city-search').addEventListener('input',renderCities);
  document.getElementById('region-filter').addEventListener('change',renderCities);
  document.querySelectorAll('[data-device]').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('[data-device]').forEach(item=>item.setAttribute('aria-pressed',String(item===button)));frame.parentNode.classList.toggle('mobile',button.dataset.device==='mobile');}));
  renderChips();updateControls();
  fetch('data/saudi-cities.json').then(response=>{if(!response.ok)throw new Error();return response.json();}).then(data=>{
    cityData=data; const regions=document.getElementById('region-filter');
    data.regions.forEach(region=>{const option=document.createElement('option');option.value=region.id;option.textContent=region.name;regions.appendChild(option);});
    renderCities();
  }).catch(()=>{results.textContent='تعذر تحميل المدن. يمكنك إدخالها في حقل إضافة المدن.';});
});
