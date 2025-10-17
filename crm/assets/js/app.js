(function() {
  const api = {
    stages: 'api/stages.php',
    leads: 'api/leads.php'
  };

  const state = {
    stages: [],
    leads: [],
    draggedLeadId: null
  };

  async function fetchJSON(url, options) {
    const res = await fetch(url, Object.assign({ headers: { 'Content-Type': 'application/json' } }, options));
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || ('HTTP ' + res.status));
    }
    return data.data;
  }

  async function loadData() {
    const [stagesData, leadsData] = await Promise.all([
      fetchJSON(api.stages),
      fetchJSON(api.leads)
    ]);
    state.stages = stagesData.stages;
    state.leads = leadsData.leads;
  }

  function stageLeads(stageId) {
    return state.leads
      .filter(l => +l.stageId === +stageId)
      .sort((a, b) => (a.position ?? 0) - (b.position ?? 0));
  }

  function formatCurrency(num) {
    try {
      return new Intl.NumberFormat('ru-RU').format(num || 0) + ' ₽';
    } catch (_) {
      return (num || 0) + ' ₽';
    }
  }

  function el(tag, attrs = {}, children = []) {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') node.className = v;
      else if (k === 'dataset') Object.assign(node.dataset, v);
      else if (k.startsWith('on') && typeof v === 'function') node.addEventListener(k.substring(2), v);
      else node.setAttribute(k, v);
    }
    for (const child of [].concat(children)) {
      if (child == null) continue;
      if (typeof child === 'string') node.appendChild(document.createTextNode(child));
      else node.appendChild(child);
    }
    return node;
  }

  function renderBoard() {
    const board = document.getElementById('board');
    board.innerHTML = '';

    for (const stage of state.stages) {
      const leads = stageLeads(stage.id);
      const header = el('div', { class: 'column-header', style: `background:${stage.color}` }, [
        el('div', { class: 'title' }, [stage.name]),
        el('div', { class: 'count' }, [`${leads.length}`])
      ]);

      const cards = el('div', { class: 'cards', dataset: { stageId: stage.id } });
      enableDnDForColumn(cards);

      for (const lead of leads) {
        cards.appendChild(renderLeadCard(lead));
      }

      const column = el('div', { class: 'column' }, [header, cards]);
      board.appendChild(column);
    }
  }

  function renderLeadCard(lead) {
    const card = el('div', { class: 'lead-card', draggable: 'true', dataset: { id: lead.id } }, [
      el('div', { class: 'lead-title' }, [lead.title]),
      el('div', { class: 'lead-meta' }, [
        el('span', {}, [lead.contact || '']),
        el('span', {}, [formatCurrency(lead.value)])
      ]),
      el('div', { class: 'lead-actions' }, [
        el('button', { class: 'button', onclick: () => onDeleteLead(lead.id) }, ['Удалить'])
      ])
    ]);

    card.addEventListener('dragstart', (e) => {
      state.draggedLeadId = lead.id;
      e.dataTransfer.setData('text/plain', String(lead.id));
    });
    card.addEventListener('dragend', () => {
      state.draggedLeadId = null;
    });

    return card;
  }

  function enableDnDForColumn(container) {
    container.addEventListener('dragover', (e) => {
      e.preventDefault();
    });
    container.addEventListener('drop', async (e) => {
      e.preventDefault();
      const stageId = +container.dataset.stageId;
      const idText = e.dataTransfer.getData('text/plain');
      const leadId = +(idText || state.draggedLeadId);
      if (!leadId || !stageId) return;
      try {
        await fetchJSON(api.leads, {
          method: 'PUT',
          body: JSON.stringify({ id: leadId, stageId })
        });
        await loadData();
        renderBoard();
      } catch (err) {
        alert('Ошибка перемещения: ' + err.message);
      }
    });
  }

  async function onDeleteLead(id) {
    if (!confirm('Удалить сделку?')) return;
    try {
      await fetchJSON(api.leads + '?id=' + encodeURIComponent(id), { method: 'DELETE' });
      await loadData();
      renderBoard();
    } catch (err) {
      alert('Ошибка удаления: ' + err.message);
    }
  }

  async function onCreateLead(e) {
    e.preventDefault();
    const form = e.target;
    const title = form.title.value.trim();
    if (!title) { alert('Введите название'); return; }
    const contact = form.contact.value.trim();
    const value = Number(form.value.value || 0);
    const stageId = Number(form.stageId.value);
    try {
      await fetchJSON(api.leads, {
        method: 'POST',
        body: JSON.stringify({ title, contact, value, stageId })
      });
      form.reset();
      await loadData();
      renderBoard();
    } catch (err) {
      alert('Ошибка создания: ' + err.message);
    }
  }

  function renderToolbar() {
    const stageSelect = document.getElementById('stageSelect');
    stageSelect.innerHTML = '';
    for (const s of state.stages) {
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = s.name;
      stageSelect.appendChild(opt);
    }
  }

  async function init() {
    await loadData();
    renderBoard();
    renderToolbar();
    document.getElementById('createLeadForm').addEventListener('submit', onCreateLead);
  }

  document.addEventListener('DOMContentLoaded', init);
})();
