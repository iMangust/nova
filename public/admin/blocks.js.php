<script>
/* Визуальный редактор блоков страницы. */
const FIELDS = {
  masthead:      [['h1','Заголовок H1'],['sub2','Подзаголовок 1'],['sub','Подзаголовок 2']],
  visitka:       [],
  tariffs:       [['seg','Сегмент (mkd/private/biz)']],
  tariffnotes:   [],
  ktvprices:     [],
  ktvtables:     [],
  iptv:          [],
  iptvband:      [],
  tvchoose:      [],
  coverage:      [],
  covteaser:     [],
  vacancy:       [],
  newsfilter:    [],
  newslist:      [['limit','Сколько показывать (0 = все)','num']],
  article:       [],
  contacts:      [],
  faq:           [],
  instructions:  [],
  docs:          [],
  paymethods:    [],
  steps:         [],
  form:          [['title','Заголовок формы'],['note','Примечание под формой']],
  max:           [],
  gis:           [],
  text:          [['h','Заголовок блока'],['p','Текст (пустые строки = перенос абзацев)','area']],
  html:          [['h','Заголовок блока'],['p','HTML-разметка','area']],
  image:         [['src','URL картинки (или выберите ниже)'],['alt','Описание alt'],['cap','Подпись']],
  list:          [['h','Заголовок'],['items','Пункты, каждый с новой строки','area']],
  table:         [['h','Заголовок таблицы'],['rows','Строки через | (например: Пакет «Базовый» | 35 каналов | 450 ₽)','area']],
  linkcards:     [['h','Заголовок секции'],['items','Карточки: Название | href | описание (по строке на карточку)','area']],
  cta:           [['h','Заголовок'],['p','Текст'],['btn_label','Текст кнопки'],['btn_href','Ссылка кнопки']],
};
const DATA_BLOCKS = new Set(['visitka','tariffnotes','ktvprices','ktvtables','iptv','iptvband','tvchoose','coverage','covteaser','vacancy','newsfilter','article','contacts','gis','faq','instructions','docs','paymethods','steps','max']);

let mediaList = <?= json_encode(array_map(
    static fn(array $m): array => ['id' => (int)$m['id'], 'url' => '/uploads/' . rawurlencode($m['filename']),
        'title' => $m['title'] ?: $m['filename'], 'kind' => $m['kind']],
    Db::all("SELECT id,filename,title,kind FROM media ORDER BY id DESC LIMIT 400")), JSON_UNESCAPED_UNICODE) ?>;

function fldHtml(key, label, type, val) {
  const v = val === undefined || val === null ? '' : String(val);
  if (type === 'area') return `<div><label>${esc(label)}</label><textarea data-k="${key}" rows="6">${esc(v)}</textarea></div>`;
  if (type === 'num')  return `<div class="f1"><label>${esc(label)}</label><input type="number" data-k="${key}" value="${esc(v)}"></div>`;
  return `<div class="f1"><label>${esc(label)}</label><input type="text" data-k="${key}" value="${esc(v)}"></div>`;
}
function esc(s){return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')}

function renderForm() {
  const t = document.getElementById('bType').value;
  const block = curBlock || {};
  let h = '';
  for (const [k,label,type] of (FIELDS[t]||[])) h += fldHtml(k,label,type||'text',block[k]);
  if (t === 'image') {
    const opts = mediaList.filter(m=>m.kind==='image').map(m=>`<option value="${esc(m.url)}">${esc(m.title)}</option>`).join('');
    h += `<div class="f1"><label>Из медиатеки</label><select onchange="document.querySelector('[data-k=src]').value=this.value"><option value="">— выбрать —</option>${opts}</select></div>`;
  }
  if (DATA_BLOCKS.has(t)) h += `<p class="mut">ℹ Этот блок наполняется из специальных разделов админки (тарифы, новости, зона покрытия, тексты…) и вставляется на любую страницу как виджет.</p>`;
  document.getElementById('bForm').innerHTML = h;
}

let curBlock = null;
function editBlock(i) {
  curBlock = BLOCKS[i];
  document.getElementById('bType').value = curBlock.t;
  document.getElementById('bIndex').value = i;
  document.getElementById('beTitle').textContent = 'Редактирование блока №' + (i+1) + ' (' + curBlock.t + ')';
  renderForm();
  document.getElementById('blockEditor').scrollIntoView({behavior:'smooth'});
}
function resetEditor() {
  curBlock = null;
  document.getElementById('bIndex').value = -1;
  document.getElementById('beTitle').textContent = 'Добавить блок';
  renderForm();
}
function collectJson() {
  const t = document.getElementById('bType').value;
  const o = {t};
  for (const el of document.querySelectorAll('#bForm [data-k]')) {
    let v = el.value;
    if (el.type === 'number') { o[el.dataset.k] = parseInt(v||'0',10); continue; }
    if (el.dataset.k === 'items' && (t==='list')) o[el.dataset.k] = v.split('\n').map(s=>s.trim()).filter(Boolean);
    else if (el.dataset.k === 'items' && t==='linkcards') {
      o[el.dataset.k] = v.split('\n').map(s=>s.trim()).filter(Boolean).map(line=>{
        const p = line.split('|').map(x=>x.trim());
        return {n:p[0]||'', href:p[1]||'#', d:p.slice(2).join(' — ')||''};
      });
    }
    else if (el.dataset.k === 'rows') o[el.dataset.k] = v.split('\n').map(s=>s.trim()).filter(Boolean).map(line=>line.split('|').map(x=>x.trim()));
    else o[el.dataset.k] = v;
  }
  return o;
}
async function saveBlock() {
  const idx = parseInt(document.getElementById('bIndex').value,10);
  const fd = new FormData();
  fd.append('_csrf', CSRF);
  fd.append('id', PID);
  fd.append('block_index', idx);
  fd.append('block_json', JSON.stringify(collectJson()));
  const r = await fetch('/admin/?a=block-save', {method:'POST', body:fd});
  const j = await r.json().catch(()=>({ok:false}));
  document.getElementById('bMsg').textContent = j.ok ? 'Сохранено ✓ Страница перезагрузится…' : 'Ошибка сохранения';
  if (j.ok) setTimeout(()=>location.reload(), 500);
}
renderForm();
</script>
