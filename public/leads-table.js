// Shared by the administrator and client tables.
function leadFormControl(lead, esc) {
  const rules = [];
  if (lead.form_id) rules.push(['id', lead.form_id]);
  if (lead.form_name && lead.form_name !== '#' + lead.form_id) rules.push(['name', lead.form_name]);
  for (const word of (lead.form_classes || '').split(' ')) if (word) rules.push(['class', word]);
  if (lead.form_path) rules.push(['path', lead.form_path]);
  if (!rules.length) return '';
  const title = lead.form_name || (lead.form_id ? '#' + lead.form_id : lead.form_classes || 'Без названия');
  return '<div class="ld-meta-form">' + esc(title) + '</div>' +
    '<button type="button" class="ld-exclude" data-exclude-form="' + esc(JSON.stringify(rules)) + '">Исключить форму…</button>';
}

function leadTable(tbody, reload, endpoint = '/api/leads.php') {
  let site = '', generation = 0;
  const box = document.createElement('details');
  box.className = 'ld-settings-details ld-exclusions';
  box.hidden = true;
  box.innerHTML = [
    '<summary class="ld-settings-summary"><span>Исключения форм</span><small></small></summary>',
    '<div class="ld-settings-body">',
    '<div class="ld-help">Исключите форму здесь или нажмите «Исключить форму…» в строке заявки. Старые записи скроются из отчётов, новые не попадут в заявки, Telegram и Метрику. Правила видны в коде счётчика. Не вводите контактные данные.</div>',
    '<div class="ld-btn-row" data-suggestions></div>',
    '<form class="ld-btn-row"><select aria-label="По какому признаку исключить"></select>',
    '<input class="ld-search" aria-label="Значение исключения" required maxlength="500" autocomplete="off">',
    '<button type="submit" class="ld-tbtn ld-tbtn-primary">Исключить</button></form>',
    '<div class="ld-help" role="status"></div><div data-rules></div></div>'
  ].join('');
  tbody.closest('#leads-panel').querySelector('.ld-summary').after(box);
  const form = box.querySelector('form');
  const [kind, value] = form.elements;
  const status = box.querySelector('[role=status]');
  const list = box.querySelector('[data-rules]');
  const suggestions = box.querySelector('[data-suggestions]');
  const labels = {id:'ID формы', class:'Класс формы', name:'Название формы', path:'Путь страницы'};
  const examples = {id:'callback-form', class:'auth-form', name:'Личный кабинет', path:'/online/login'};
  for (const key in labels) kind.add(new Option(labels[key], key));
  kind.onchange = () => { value.placeholder = examples[kind.value]; value.value = ''; };
  kind.onchange();

  function displayRules(rules) {
    box.querySelector('small').textContent = 'Активных правил — ' + rules.length;
    list.replaceChildren();
    for (const rule of rules) {
      const line = document.createElement('div');
      line.className = 'ld-btn-row';
      const text = document.createElement('span');
      text.textContent = labels[rule.kind] + ' · ' + rule.value;
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'ld-btn-sm';
      remove.textContent = 'Вернуть';
      remove.onclick = () => change(rule, false);
      line.append(text, remove);
      list.append(line);
    }
  }

  async function change(rule, exclude) {
    if (!site || box.inert) return;
    const current = generation;
    if (exclude && rule.kind === 'path' && !confirm('Исключить все формы по пути ' + rule.value + ' на этом сайте?')) return;
    box.inert = true;
    status.textContent = 'Сохраняем…';
    try {
      const response = await fetch(endpoint, {
        method:'POST', headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action:'form_exclusion', site, exclude, ...rule}),
      });
      const data = await response.json();
      if (current !== generation) return;
      if (!response.ok || !data.ok) throw new Error(data.error || 'Не удалось изменить исключения');
      displayRules(data.exclusions);
      value.value = '';
      suggestions.replaceChildren();
      status.textContent = exclude ? 'Совпадающие формы исключены.' : 'Правило снято. Старые записи снова доступны.';
      offset = 0;
      await reload();
    } catch (error) {
      if (current === generation) status.textContent = error.message;
    } finally {
      if (current === generation) box.inert = false;
    }
  }
  form.onsubmit = event => {
    event.preventDefault();
    change({kind:kind.value, value:value.value.trim()}, true);
  };
  tbody.addEventListener('click', event => {
    const trigger = event.target.closest('[data-exclude-form]');
    if (!trigger || !site || box.inert) return;
    const options = JSON.parse(trigger.dataset.excludeForm);
    suggestions.replaceChildren('Выберите признак этой формы');
    for (const [key, text] of options) {
      const pick = document.createElement('button');
      pick.type = 'button';
      pick.className = 'ld-btn-sm';
      pick.textContent = labels[key] + ' · ' + text;
      pick.onclick = () => { kind.value = key; kind.onchange(); value.value = text; value.focus(); };
      suggestions.append(pick);
    }
    box.open = true;
    status.textContent = '';
    suggestions.querySelector('button').click();
    box.scrollIntoView({block:'center'});
  });

  const pager = document.createElement('nav');
  pager.className = 'ld-btn-row';
  pager.setAttribute('aria-label', 'Страницы заявок');
  pager.innerHTML = '<button type="button" class="ld-tbtn">Назад</button><span aria-live="polite"></span><button type="button" class="ld-tbtn">Далее</button>';
  tbody.closest('.ld-table-wrap').after(pager);
  const [prev, label, next] = pager.children;
  pager.hidden = true;
  const drafts = new Map();
  let offset = 0, query = '', limit = 200;
  prev.onclick = () => { offset = Math.max(0, offset - limit); reload(); };
  next.onclick = () => { offset += limit; reload(); };

  function changes(row) {
    const patch = { version: Number(row.dataset.version) };
    for (const name of ['comment', 'price']) {
      const field = row.querySelector('.ld-' + name + '-input');
      if (field.value !== field.defaultValue) patch[name] = field.value;
    }
    return patch;
  }
  tbody.addEventListener('input', event => {
    const row = event.target.closest('tr[data-lead-id]');
    if (!row) return;
    const patch = changes(row);
    if (Object.keys(patch).length > 1) drafts.set(row.dataset.leadId, patch);
    else drafts.delete(row.dataset.leadId);
  });
  return {
    changes,
    reset() {
      generation++;
      site = query = '';
      drafts.clear();
      pager.hidden = box.hidden = true;
      box.open = box.inert = false;
      form.reset();
      kind.onchange();
      suggestions.replaceChildren();
      list.replaceChildren();
      status.textContent = '';
    },
    saved(id) { drafts.delete(String(id)); },
    params(filter, reusePatterns) {
      if (query !== filter) { query = filter; offset = 0; }
      return '&offset=' + offset + (reusePatterns ? '&patterns=0' : '');
    },
    render(data) {
      site = data.site.id;
      box.hidden = false;
      displayRules(data.exclusions);
      const page = data.page;
      limit = page.limit;
      if (offset >= page.total && offset) {
        offset = Math.max(0, Math.ceil(page.total / limit) - 1) * limit;
        reload();
        return;
      }
      pager.hidden = page.total === 0;
      prev.disabled = !offset;
      next.disabled = offset + limit >= page.total;
      label.textContent = (offset + 1) + '–' + Math.min(offset + limit, page.total) + ' из ' + page.total;
      for (const row of tbody.rows) {
        const draft = drafts.get(row.dataset.leadId);
        if (!draft) continue;
        row.dataset.version = draft.version;
        for (const name of ['comment', 'price']) {
          if (name in draft) row.querySelector('.ld-' + name + '-input').value = draft[name];
        }
      }
    },
  };
}
