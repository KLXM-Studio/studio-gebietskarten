/*
 * Gebietskarten – Editor in der Verwaltung (seit 0.10.0 mit Reitern Gebiete · Beschriftungen · Aussehen · Einstellungen und einer
 * gemeinsamen Speicherleiste; Zuordnen über Farbtöpfe, Klick oder Malen, Pipette mit Umschalt, Freigeben mit Alt, Rückgängig ⌘Z):
 *  - Flächen per Klick auf die Karte oder per Liste (Tastatur) dem gewählten Gebiet zuordnen, speichern (JSON, CSRF).
 *    Eigene Karte: Gebiete der Erweiterung. Datentabelle: das Feld der Einträge (Server: Core-Regeln je Eintrag); Flächen
 *    gesperrter Einträge (kein Recht, fremd, veröffentlicht ohne Veröffentlichungsrecht) bleiben unverändert.
 *  - Reihenfolge der eigenen Gebiete: ziehen, Pfeil-Knöpfe oder Alt+Pfeil auf/ab (POST …/reihenfolge, Ansage per Live-Region).
 *  - Vorschau hell/dunkel umschalten und nach dem Speichern neu zeichnen.
 *  - Beschriftungen (labelEditor): ziehen (Maus, Stift, Finger) oder Pfeiltasten (Umschalt = große Schritte), Text, Größe, Stil,
 *    Großbuchstaben, Hinweislinie mit eigenem Ankerpunkt, „Lage zurücksetzen“. Jede Änderung zeichnet die Karte als Entwurf neu
 *    (POST …/beschriftung, draft) – Größe „automatisch“, Ton hell/dunkel und Kontrast rechnet der Server wie auf der Website.
 *  - Darstellung (lookEditor, seit 0.4.0): Hover-Effekt, Schatten, automatische Farben, Stil der Beschriftungen – jede Änderung
 *    zeichnet die Vorschau sofort als Entwurf neu (POST …/darstellung, draft); den Hover-Effekt zeigt die Vorschau beim Überfahren
 *    (Skript der Website). Nach dem Speichern zeichnet der Beschriftungs-Editor seine Karte mit seinem Entwurf neu.
 */
(() => {
  const data = (() => { try { return JSON.parse(document.getElementById('gk-ed-data')?.textContent || 'null'); } catch { return null; } })();
  const preview = document.querySelector('[data-gk-preview]:not([data-gk-labbox]):not([data-gk-basebox])');
  const csrf = () => document.getElementById('adm-csrf')?.value || '';
  const post = async (url, body) => {
    const res = await fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf() },
      body: JSON.stringify(body),
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok && !json.message && !json.error) throw new Error(String(res.status));
    return json;
  };
  const tx = (k, p = {}) => ((data?.t || {})[k] || k).replace(/\{(\w+)\}/g, (_, n) => p[n] ?? '');

  // Vorschau und Beschriftungen: Farbschema (Dunkel: Kit-Variablen + Dunkel-Werte eigener Farben über --gk-d) – beide Schalter gemeinsam
  document.querySelectorAll('[data-gk-scheme]').forEach(btn => btn.addEventListener('click', () => {
    const dark = btn.dataset.gkScheme === 'dark';
    document.querySelectorAll('[data-gk-preview]').forEach(box => {
      box.setAttribute('style', dark ? box.dataset.dark : box.dataset.light);
      box.dataset.scheme = dark ? 'dark' : 'light';
    });
    document.querySelectorAll('[data-gk-darknote]').forEach(n => { n.hidden = !dark; });
    document.querySelectorAll('[data-gk-scheme]').forEach(b => { const on = b.dataset.gkScheme === btn.dataset.gkScheme; b.setAttribute('aria-pressed', String(on)); b.classList.toggle('adm-btn--primary', on); });
  }));
  const setPreview = html => { if (preview && html) preview.innerHTML = html; };

  // ---------------------------------------------------------------- Reiter und gemeinsame Speicherleiste
  // Jeder Teil meldet sich an (bar.add) und meldet „ungespeichert“ (bar.dirty); „Speichern“ speichert alle geänderten Teile
  // nacheinander – Einstellungen zuletzt (Formular, lädt die Seite neu). Ohne JavaScript: alle Abschnitte untereinander mit eigenen Knöpfen.
  const bar = (() => {
    const el = document.querySelector('[data-gk-bar]');
    const bd = (() => { try { return JSON.parse(document.getElementById('gk-bar-data')?.textContent || 'null'); } catch { return null; } })();
    const parts = new Map();
    const dirty = new Set();
    if (!el || !bd) return { add() {}, dirty() {}, on: false, pending: () => false, save() {}, flush: async () => true };
    document.documentElement.classList.add('gk-js');
    const tb = (k, p = {}) => (bd.t[k] || k).replace(/\{(\w+)\}/g, (_, n) => p[n] ?? '');
    const msg = el.querySelector('[data-gk-bar-msg]');
    const saveBtn = el.querySelector('[data-gk-bar-save]');
    const show = () => {
      el.hidden = dirty.size === 0;
      if (dirty.size) msg.textContent = tb('changes', { list: [...parts.keys()].filter(k => dirty.has(k)).map(k => tb(k, parts.get(k).label ? { list: parts.get(k).label() } : {})).join(', ') });
    };
    // alle geänderten Teile außer den Einstellungen (Formular) speichern
    const saveParts = async () => {
      let ok = true;
      for (const [k, p] of parts) {
        if (!dirty.has(k) || k === 'einstellungen') continue;
        try { if (await p.save()) dirty.delete(k); else ok = false; } catch { ok = false; }
      }
      return ok;
    };
    // andere Formulare der Seite (Neues Gebiet, Veröffentlichen, Gebiet löschen, Kartendaten …) laden die Seite neu – vorher sichern
    document.addEventListener('submit', async e => {
      const f = e.target;
      if (f.matches('[data-gk-settings], [data-gk-detform]') || ((f.dataset.confirm || e.submitter?.dataset.confirm) && !f.dataset.confirmed) || f.dataset.gkSaved || ![...dirty].some(k => k !== 'einstellungen')) return;
      e.preventDefault();
      msg.textContent = tb('saving');
      if (await saveParts()) { f.dataset.gkSaved = '1'; if (f.dataset.confirm) f.dataset.confirmed = '1'; dirty.delete('einstellungen'); show(); f.requestSubmit(); }
      else { show(); msg.textContent = tb('failed') + ' ' + msg.textContent; }
    });
    saveBtn.addEventListener('click', async () => {
      saveBtn.disabled = true;
      msg.textContent = tb('saving');
      const ok = await saveParts();
      if (ok && dirty.has('einstellungen')) { dirty.clear(); parts.get('einstellungen').save(); return; }
      saveBtn.disabled = false;
      show();
      if (ok) { msg.textContent = tb('saved'); el.hidden = false; setTimeout(() => { if (!dirty.size) el.hidden = true; }, 2500); }
      else msg.textContent = tb('failed') + ' ' + msg.textContent;
    });
    el.querySelector('[data-gk-bar-discard]').addEventListener('click', () => {
      if (!window.confirm(tb('discard'))) return;
      dirty.clear();
      window.location.reload();
    });
    window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = tb('discard'); } });
    document.addEventListener('keydown', e => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's' && dirty.size) { e.preventDefault(); saveBtn.click(); }
    });
    const flush = async () => { msg.textContent = tb('saving'); const ok = await saveParts(); show(); if (!ok) msg.textContent = tb('failed') + ' ' + msg.textContent; return ok; };
    return { on: true, pending: () => dirty.size > 0, save: () => { if (dirty.size && !saveBtn.disabled) saveBtn.click(); }, flush, add: (k, p) => parts.set(k, p), dirty: (k, on) => { if (on) dirty.add(k); else dirty.delete(k); show(); } };
  })();

  // Reiter: Gebiete · Beschriftungen · Aussehen · Einstellungen (Adresse #gebiete …; alte Anker #gk-… führen zum passenden Reiter)
  (() => {
    const list = document.querySelector('[data-gk-tabs]');
    const panels = [...document.querySelectorAll('[data-gk-panel]')];
    if (!list || !panels.length) return;
    const tabs = [...list.querySelectorAll('[data-gk-tab]')];
    const alias = { 'gk-gebiete': 'gebiete', 'gk-gebiet': 'gebiete', 'gk-beschriftung': 'darstellung', beschriftung: 'darstellung', 'gk-darstellung': 'darstellung' };
    const select = (name, focus, push) => {
      if (!panels.some(p => p.dataset.gkPanel === name)) name = 'gebiete';
      tabs.forEach(t => { const on = t.dataset.gkTab === name; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; if (on && focus) t.focus(); });
      panels.forEach(p => { p.hidden = p.dataset.gkPanel !== name; });
      document.dispatchEvent(new CustomEvent('gk:tab', { detail: name }));
      if (push) {
        history.replaceState(null, '', '#' + name);
        // vom Ende eines langen Reiters (z. B. Flächenliste) nicht ins Leere des nächsten schauen: Reiterleiste nach oben holen
        if (list.getBoundingClientRect().top < 0) list.scrollIntoView({ block: 'start', behavior: 'instant' });
      }
    };
    list.hidden = false;
    list.addEventListener('click', e => { const t = e.target.closest('[data-gk-tab]'); if (t) select(t.dataset.gkTab, false, true); });
    list.addEventListener('keydown', e => {
      const i = tabs.indexOf(document.activeElement);
      if (i < 0) return;
      const n = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
      if (n === undefined) return;
      e.preventDefault();
      select(tabs[(n + tabs.length) % tabs.length].dataset.gkTab, true, true);
    });
    const fromHash = () => { const h = location.hash.slice(1); select(alias[h] || h || 'gebiete', false, false); if (h === 'gk-gebiet') document.getElementById('gk-gebiet')?.scrollIntoView(); };
    window.addEventListener('hashchange', fromHash);
    fromHash();
  })();

  // Einstellungen (Formular): Änderungen melden, Speichern schickt das Formular ab
  (() => {
    const form = document.querySelector('[data-gk-settings]');
    if (!form || !bar.on) return;
    const mark = () => bar.dirty('einstellungen', true);
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    bar.add('einstellungen', { save: () => { form.requestSubmit(); return true; } });
  })();

  // offene Farben des Reiters „Farben“ für die Vorschau unter „Aussehen“ (wird vom Zuordnen-Teil gesetzt)
  let paintDraft = () => null;
  labelEditor(post);
  lookEditor(post);

  if (!data) return;
  const regions = new Map(data.regions.map(r => [String(r.id), r]));
  const keyToId = new Map(data.regions.map(r => [r.key, String(r.id)]));
  let repaintAll = null;

  // ---------------------------------------------------------------- Reihenfolge (nur eigene Gebiete)
  const sortList = document.querySelector('[data-gk-sort]');
  const sortStatus = document.querySelector('[data-gk-sort-status]');
  if (data.own && sortList && sortList.children.length > 1) {
    const items = () => [...sortList.querySelectorAll(':scope > li[data-id]')];
    const buttons = () => items().forEach((li, i, all) => {
      li.querySelector('[data-gk-move="-1"]')?.toggleAttribute('disabled', i === 0);
      li.querySelector('[data-gk-move="1"]')?.toggleAttribute('disabled', i === all.length - 1);
    });
    let pending = null;
    const persist = async (li, focusSel) => {
      buttons();
      const all = items();
      const pos = all.indexOf(li) + 1;
      const name = regions.get(li.dataset.id)?.name || '';
      if (focusSel) {
        const el = li.querySelector(focusSel);
        (el && !el.disabled ? el : li.querySelector('[data-gk-reglink]'))?.focus();
      }
      if (sortStatus) sortStatus.textContent = tx('moved', { name, pos, n: all.length });
      // Legende und Auswahl in derselben Reihenfolge
      const legend = document.querySelector('[data-gk-legend]');
      const active = document.querySelector('[data-gk-active]');
      all.forEach(x => {
        const l = legend?.querySelector(`li[data-id="${x.dataset.id}"]`);
        if (l) legend.insertBefore(l, legend.lastElementChild);
        const o = active?.querySelector(`option[value="${x.dataset.id}"]`);
        if (o) active.append(o);
      });
      const ids = all.map(x => Number(x.dataset.id));
      const mine = pending = ids.join(',');
      try {
        const json = await post(data.sort, { ids });
        if (mine !== pending || !json.ok) { if (!json.ok) throw new Error(); return; }
        // automatische Farben folgen der Position
        Object.entries(json.colors || {}).forEach(([id, c]) => {
          const r = regions.get(id);
          if (r) r.color = c;
          document.querySelectorAll(`[data-gk-sw="${id}"]`).forEach(sw => { sw.style.background = c; });
        });
        repaintAll?.();
        setPreview(json.preview);
      } catch {
        if (sortStatus) sortStatus.textContent = tx('sortError');
      }
    };
    const move = (li, dir, focusSel) => {
      const sib = dir < 0 ? li.previousElementSibling : li.nextElementSibling;
      if (!sib) return;
      if (dir < 0) sortList.insertBefore(li, sib); else sortList.insertBefore(sib, li);
      persist(li, focusSel);
    };
    sortList.addEventListener('click', e => {
      const b = e.target.closest('[data-gk-move]');
      if (!b) return;
      const dir = Number(b.dataset.gkMove);
      move(b.closest('li'), dir, `[data-gk-move="${dir}"]`);
    });
    sortList.addEventListener('keydown', e => {
      if (!e.altKey || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) return;
      const li = e.target.closest('li[data-id]');
      if (!li) return;
      e.preventDefault();
      const sel = e.target.matches('[data-gk-move]') ? `[data-gk-move="${e.target.dataset.gkMove}"]` : '[data-gk-reglink]';
      move(li, e.key === 'ArrowUp' ? -1 : 1, sel);
    });
    // Ziehen (Maus/Stift; HTML Drag and Drop)
    let drag = null;
    sortList.addEventListener('dragstart', e => {
      drag = e.target.closest('li[data-id]');
      if (!drag) return;
      drag.classList.add('is-dragging');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', drag.dataset.id);
    });
    sortList.addEventListener('dragover', e => {
      if (!drag) return;
      e.preventDefault();
      const over = e.target.closest('li[data-id]');
      if (!over || over === drag) return;
      const r = over.getBoundingClientRect();
      sortList.insertBefore(drag, e.clientY > r.top + r.height / 2 ? over.nextElementSibling : over);
    });
    sortList.addEventListener('drop', e => { if (drag) e.preventDefault(); });
    sortList.addEventListener('dragend', () => {
      if (!drag) return;
      const li = drag;
      drag = null;
      li.classList.remove('is-dragging');
      persist(li, null);
    });
  }

  // ---------------------------------------------------------------- Zuordnen: Gebiet wählen (Farbtöpfe), klicken oder malen
  if (!data.editable) return;
  const svg = document.querySelector('[data-gk-svg]');
  const canvas = document.querySelector('[data-gk-canvas]');
  const tip = document.querySelector('[data-gk-tip]');
  const status = document.querySelector('[data-gk-status]') || document.querySelector('[data-gk-bar-msg]');
  const list = document.querySelector('[data-gk-list]');
  const q = document.querySelector('[data-gk-q]');
  const undoBtn = document.querySelector('[data-gk-undo]');
  const redoBtn = document.querySelector('[data-gk-redo]');
  const freeCount = document.querySelector('[data-gk-free-count]');
  const pots = () => [...document.querySelectorAll('[data-gk-pot]')];
  const activeId = () => pots().find(p => p.checked)?.value || '';
  if (!svg || !pots().length) return;
  const say = text => { const live = document.querySelector('[data-gk-sort-status]'); if (live) live.textContent = text; };

  let owner = new Map(Object.entries(data.owner).map(([u, k]) => [u, keyToId.get(k)]));
  let saved = new Map(owner);          // Stand der Datenbank – Abweichungen erscheinen gestrichelt
  const names = data.names || {};
  const lockedOf = u => { const rid = owner.get(u); const r = rid ? regions.get(rid) : null; return r && r.locked ? r : null; };
  const pathOf = u => svg.querySelector(`path[data-u="${CSS.escape(u)}"]`);
  const undo = [], redo = [];

  // Farbschema der Arbeitskarte (Hell/Dunkel): Dunkel-Werte wie auf der Website; ungespeicherte eigene Farben ohne Dunkel-Wert
  // werden wie dort mit dem dunklen Hintergrund des Kits gemischt (Näherung)
  const W = { dark: false };
  const hexRgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
  const darkMix = (c, p = 0.78) => { const a = hexRgb(c), b = hexRgb(data.kitDark.bg); return '#' + a.map((v, i) => Math.round(v * p + b[i] * (1 - p)).toString(16).padStart(2, '0')).join(''); };
  const darkFill = key => {
    const v = { ...(data.raw || {})[key], ...(rpaint[key] || {}) };
    if (/^#/.test(v.c || '')) return v.d || (rpaint[key] ? darkMix(v.c) : (data.dark || {})[key] || darkMix(v.c));
    if (v.c && (data.swatchesDark || {})[v.c]) return data.swatchesDark[v.c];
    return (data.dark || {})[key] || '#555555';
  };
  document.querySelectorAll('[data-gk-wscheme]').forEach(b => b.addEventListener('click', () => {
    W.dark = b.dataset.gkWscheme === 'dark';
    const bb = document.querySelector('[data-gk-basebox]');
    if (bb) { bb.setAttribute('style', W.dark ? bb.dataset.dark : bb.dataset.light); bb.dataset.scheme = W.dark ? 'dark' : 'light'; }
    document.querySelectorAll('[data-gk-wscheme]').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.gkWscheme === b.dataset.gkWscheme)));
    canvas?.classList.toggle('is-dark', W.dark);
    if (canvas) { canvas.style.setProperty('--gk-wbg', data.kitDark.bg); canvas.style.setProperty('--gk-wfree', data.kitDark.surface); canvas.style.setProperty('--gk-wline', data.kitDark.line); }
    repaintAll();
  }));

  // Einzelne Flächen einfärben (paint.u) und Werkzeug „Zuordnen / Fläche einfärben“
  const T = { tool: 'assign' };
  const upaint = new Map(Object.entries(data.paint || {}));
  let upaintSaved = JSON.stringify([...upaint].sort());
  const syncPaint = () => { bar.dirty('farben', JSON.stringify([...upaint].sort()) !== upaintSaved || regionDirty() || paletteDirty); renderUplist(); };
  const paintTool = document.querySelector('[data-gk-painttool]');
  const pc = document.querySelector('[data-gk-paint-c]'), pd = document.querySelector('[data-gk-paint-d]'), pda = document.querySelector('[data-gk-paint-dauto]');
  pda?.addEventListener('change', () => { pd.disabled = pda.checked; });
  const paintUnit = (u, on) => {
    const before = upaint.get(u) || null;
    const after = on ? { c: pc?.value || '#d95f02', d: pda?.checked ? '' : (pd?.value || '') } : null;
    if (JSON.stringify(before) === JSON.stringify(after)) return;
    if (after) upaint.set(u, after); else upaint.delete(u);
    paint(u);
    if (gesture) gesture.push(['#p', u, before, after]);
    syncPaint();
    if (W.dark) draftColors();
  };
  // Liste der eingefärbten Flächen (Reiter Farben) mit „entfernen“
  const uplist = document.querySelector('[data-gk-uplist]');
  const upempty = document.querySelector('[data-gk-upempty]');
  const renderUplist = () => {
    if (!uplist) return;
    const items = [...upaint].sort((a, b) => String(names[a[0]] || a[0]).localeCompare(String(names[b[0]] || b[0])));
    uplist.replaceChildren(...items.map(([u, v]) => {
      const li = document.createElement('li');
      const sw = document.createElement('span'); sw.className = 'gk-ed__sw'; sw.style.background = v.c;
      const nm = document.createElement('span'); nm.className = 'gk-uplist__name'; nm.textContent = names[u] || u;
      const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'adm-btn adm-btn--small adm-btn--ghost'; rm.textContent = tx('remove');
      rm.setAttribute('aria-label', tx('removeColor', { unit: names[u] || u }));
      rm.addEventListener('click', () => { begin(); paintUnit(u, false); end(); });
      li.append(sw, nm, rm);
      return li;
    }));
    if (upempty) upempty.hidden = items.length > 0;
  };
  // Eine Arbeitskarte für zwei Reiter: „Gebiete“ (zuordnen) und „Farben“ (Gebiet wählen bzw. Flächen einfärben)
  const mapblock = document.querySelector('[data-gk-mapblock]');
  const paintToggle = document.querySelector('[data-gk-painttoggle]');
  const setTool = () => {
    const inColors = !!document.querySelector('[data-gk-mapslot="farben"] [data-gk-mapblock]');
    T.tool = inColors ? (paintToggle?.getAttribute('aria-pressed') === 'true' ? 'paint' : 'pick') : 'assign';
    svg.classList.toggle('is-painttool', T.tool === 'paint');
    svg.classList.toggle('is-picktool', T.tool === 'pick');
    if (paintTool) paintTool.hidden = T.tool !== 'paint';
    repaintAll?.();
  };
  document.addEventListener('gk:tab', e => {
    const slot = document.querySelector(`[data-gk-mapslot="${e.detail}"]`);
    if (slot && mapblock && !slot.contains(mapblock)) slot.append(mapblock);
    if (e.detail === 'farben' && !cSelId) setColorSel(activeId());
    setTool();
  });
  paintToggle?.addEventListener('click', () => {
    paintToggle.setAttribute('aria-pressed', String(paintToggle.getAttribute('aria-pressed') !== 'true'));
    setTool();
  });

  // Reiter Farben → Unterreiter: Farbe der Gebiete · Grundkarte und Linien (große Vorschau wie auf der Website statt Arbeitskarte) · Einzelne Flächen (malt)
  const ctabs = [...document.querySelectorAll('[data-gk-ctab]')];
  const cselect = (name, focus) => {
    ctabs.forEach(t => { const on = t.dataset.gkCtab === name; t.setAttribute('aria-selected', String(on)); t.setAttribute('aria-pressed', String(on)); t.tabIndex = on ? 0 : -1; if (on && focus) t.focus(); });
    document.querySelectorAll('[data-gk-cpanel]').forEach(p => { p.hidden = p.dataset.gkCpanel !== name; });
    const base = name === 'karte';
    document.querySelectorAll('[data-gk-mapslot="farben"], [data-gk-colhow]').forEach(x => { x.hidden = base; });
    const wrap = document.querySelector('[data-gk-basewrap]');
    if (wrap) wrap.hidden = !base;
    if (paintToggle) paintToggle.setAttribute('aria-pressed', String(name === 'flaechen'));
    setTool();
    if (base) document.dispatchEvent(new CustomEvent('gk:base'));
  };
  ctabs.forEach((t, i) => {
    t.addEventListener('click', () => cselect(t.dataset.gkCtab));
    t.addEventListener('keydown', e => {
      const n = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: ctabs.length - 1 }[e.key];
      if (n === undefined) return;
      e.preventDefault();
      cselect(ctabs[(n + ctabs.length) % ctabs.length].dataset.gkCtab, true);
    });
  });
  document.querySelectorAll('[data-gk-cpanel]').forEach(p => { p.hidden = p.dataset.gkCpanel !== 'gebiete'; });
  ctabs.forEach(t => t.setAttribute('aria-pressed', t.getAttribute('aria-selected')));
  renderUplist();   // gespeicherte eigene Farben einzelner Flächen gleich auflisten

  // Seitenfeld „Gewähltes Gebiet“: Name (eigene Karte) und Farbe – gespeichert über die Leiste (Teil „farben“)
  const insp = document.querySelector('[data-gk-insp]');          // Reiter Farben: Farbe des gewählten Gebiets
  const gInsp = document.querySelector('[data-gk-insp-g]');      // Reiter Gebiete: Name
  let cSelId = '';
  const cSel = () => cSelId || activeId();
  const setColorSel = id => {
    cSelId = String(id || '');
    // dieselbe Auswahl auch im Reiter Gebiete (ein gewähltes Gebiet für alle Reiter)
    const pot = pots().find(x => x.value === cSelId);
    if (pot && !pot.disabled && !pot.checked) { pot.checked = true; onPick(); }
    fillInsp();
  };
  let palette = document.querySelector('[data-gk-palette]')?.value || '';
  const sDark = {}, sLight = {}, uDark = {};   // wirksame Farben vom Server (Vorschau)
  let paletteDirty = false;
  const rpaint = {};   // Schlüssel → { c, d, name } geänderte Gebiete
  const rawOf = key => ({ ...(data.raw || {})[key], ...(rpaint[key] || {}) });
  const regionDirty = () => Object.keys(rpaint).length > 0;
  const lum = hex => { const v = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16) / 255).map(c => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; };
  const ratio = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m); return (x + 0.05) / (y + 0.05); };
  const fillOf = key => { const v = rawOf(key); if (/^#/.test(v.c || '')) return v.c; return (data.swatches || {})[v.c] || regions.get(keyToId.get(key))?.color || '#cccccc'; };
  const orig = new Map([...regions.values()].map(r => [r.key, r.color]));
  const recolor = key => {
    const id = keyToId.get(key);
    const r = regions.get(id);
    if (!r) return;
    const v = rawOf(key);
    r.color = v.c ? fillOf(key) : orig.get(key);
    document.querySelectorAll(`[data-gk-sw="${id}"]`).forEach(sw => { sw.style.background = r.color; });
    repaintAll();
  };
  const fillName = () => {
    const r = regions.get(activeId());
    if (!gInsp || !r) return;
    const v = rawOf(r.key);
    gInsp.querySelector('[data-gk-insp-title]').textContent = v.name || r.name;
    const nm = gInsp.querySelector('[data-gk-insp-name]');
    if (nm && document.activeElement !== nm) nm.value = v.name ?? r.name;
    const more = gInsp.querySelector('[data-gk-insp-more]');
    const gid = activeId();
    if (more) more.href = data.own ? `?gebiet=${gid}#gk-gebiet` : (document.querySelector(`.gk-ed__reg[data-id="${gid}"] a.adm-btn--ghost`)?.href || '#');
  };
  const colorName = key => {
    const v = rawOf(key);
    if (/^#/.test(v.c || '')) return tx('ownColor');
    const opt = insp?.querySelector(`[data-gk-insp-color] option[value="${CSS.escape(v.c || '')}"]`);
    return v.c ? (opt?.textContent || v.c) : tx('autoColor');
  };
  const fillInsp = () => {
    fillName();
    if (!insp) return;
    const id = cSel();
    const r = regions.get(id);
    insp.querySelectorAll('[data-gk-creg]').forEach(b => b.setAttribute('aria-checked', String(b.dataset.gkCreg === id)));
    regions.forEach((x, rid) => { const c = insp.querySelector(`[data-gk-cname="${rid}"]`); if (c) c.textContent = colorName(x.key); });
    if (!r) return;
    const v = rawOf(r.key);
    insp.querySelector('[data-gk-insp-title]').textContent = v.name || r.name;
    const sel = insp.querySelector('[data-gk-insp-color]');
    const isOwn = /^#/.test(v.c || '');
    sel.value = isOwn ? 'own' : (v.c || '');
    if (sel.value !== (isOwn ? 'own' : (v.c || ''))) sel.value = '';
    insp.querySelector('[data-gk-insp-own]').hidden = !isOwn;
    // Farbfelder: gewählte Farbe markieren, Name der Farbe neben dem Muster
    insp.querySelectorAll('[data-gk-swpick] [data-v]').forEach(b => b.setAttribute('aria-checked', String(b.dataset.v === sel.value)));
    const cn = insp.querySelector('[data-gk-insp-cname]');
    if (cn) cn.textContent = sel.selectedOptions[0]?.textContent || '';
    const ic = insp.querySelector('[data-gk-insp-c]'), id2 = insp.querySelector('[data-gk-insp-d]'), ida = insp.querySelector('[data-gk-insp-dauto]');
    if (isOwn) { ic.value = v.c; ida.checked = !v.d; id2.disabled = !v.d; id2.value = v.d || v.c; }
    const sw = insp.querySelector('[data-gk-insp-sw]');
    sw.style.background = r.color;
    const fill = sLight[r.key] || fillOf(r.key);
    const best = Math.max(ratio(fill, '#111111'), ratio(fill, '#ffffff'));
    const where = data.colorField ? tx('whereField', { field: data.colorField }) : (data.own ? '' : tx('whereMap'));
    insp.querySelector('[data-gk-insp-where]').textContent = [where, tx('contrast', { ratio: (Math.round(best * 10) / 10).toLocaleString(document.documentElement.lang || 'de') + ':1' }) + (best < 4.5 ? ' – ' + tx('low') : '')].filter(Boolean).join(' · ');

  };
  // wirksame Farben vom Server holen (wie Website: Palette, Nachbarn, Dunkel-Werte) – kurz verzögert
  let draftTimer = 0, draftSeq = 0;
  const draftColors = () => {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(async () => {
      const mine = ++draftSeq;
      const units = {};
      upaint.forEach((v, u) => { units[u] = v; });
      new Map(JSON.parse(upaintSaved)).forEach((v, u) => { if (!upaint.has(u)) units[u] = null; });
      try {
        const json = await post(data.paintSave, { draft: true, regions: rpaint, units, palette });
        if (mine !== draftSeq) return;
        applyColors(json);
      } catch { /* nächste Änderung versucht es erneut */ }
    }, 120);
  };
  const applyColors = json => {
    Object.entries(json.colors || {}).forEach(([k, c]) => {
      sLight[k] = c.l; sDark[k] = c.d;
      const id = keyToId.get(k);
      const r = regions.get(id);
      if (r) r.color = c.l;
      document.querySelectorAll(`[data-gk-sw="${id}"]`).forEach(sw => { sw.style.background = c.l; });
    });
    Object.keys(uDark).forEach(u => delete uDark[u]);
    Object.entries(json.units || {}).forEach(([u, c]) => { uDark[u] = c.d; });
    repaintAll();
    fillInsp();
  };
  const setRegion = patch => {
    const r = regions.get(cSel());
    if (!r) return;
    rpaint[r.key] = { ...rawOf(r.key), ...patch };
    recolor(r.key);
    fillInsp();
    syncPaint();
    draftColors();
  };
  insp?.querySelector('[data-gk-cregs]')?.addEventListener('click', e => { const b = e.target.closest('[data-gk-creg]'); if (b) setColorSel(b.dataset.gkCreg); });
  document.querySelector('[data-gk-palette]')?.addEventListener('change', e => { palette = e.target.value; paletteDirty = true; syncPaint(); draftColors(); });
  gInsp?.querySelector('[data-gk-insp-name]')?.addEventListener('input', e => {
    const r = regions.get(activeId());
    if (!r) return;
    rpaint[r.key] = { ...rawOf(r.key), name: e.target.value };
    nameOf(activeId(), e.target.value.trim() || r.name);
    fillInsp();
    syncPaint();
    const li = document.querySelector(`.gk-ed__reg[data-id="${activeId()}"] .gk-pot__name`);
    if (li) li.textContent = e.target.value.trim() || r.name;
  });
  // leerer Name gilt nicht: beim Verlassen kommt der bisherige zurück; Enter speichert (Leiste)
  gInsp?.querySelector('[data-gk-insp-name]')?.addEventListener('change', e => {
    const r = regions.get(activeId());
    if (!r || e.target.value.trim()) return;
    e.target.value = r.name;
    e.target.dispatchEvent(new Event('input', { bubbles: true }));
  });
  gInsp?.querySelector('[data-gk-insp-name]')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); bar.save(); } });
  insp?.querySelector('[data-gk-insp-color]')?.addEventListener('change', e => {
    const v = e.target.value;
    if (v === 'own') { const cur = sLight[regions.get(cSel()).key] || fillOf(regions.get(cSel()).key); setRegion({ c: /^#/.test(cur) ? cur : '#5b8c5a', d: '' }); }
    else setRegion({ c: v, d: '' });
  });
  insp?.querySelector('[data-gk-swpick]')?.addEventListener('click', e => {
    const b = e.target.closest('[data-v]');
    if (!b) return;
    const sel = insp.querySelector('[data-gk-insp-color]');
    sel.value = b.dataset.v;
    sel.dispatchEvent(new Event('change', { bubbles: true }));
    if (b.dataset.v === 'own') insp.querySelector('[data-gk-insp-c]')?.focus();
  });
  insp?.querySelector('[data-gk-swpick]')?.addEventListener('keydown', e => {
    const all = [...insp.querySelectorAll('[data-gk-swpick] [data-v]')];
    const i = all.indexOf(document.activeElement);
    const n = { ArrowRight: i + 1, ArrowDown: i + 1, ArrowLeft: i - 1, ArrowUp: i - 1 }[e.key];
    if (i < 0 || n === undefined) return;
    e.preventDefault();
    all[(n + all.length) % all.length].focus();
  });
  insp?.querySelector('[data-gk-insp-c]')?.addEventListener('input', e => setRegion({ c: e.target.value }));
  insp?.querySelector('[data-gk-insp-d]')?.addEventListener('input', e => setRegion({ d: e.target.value }));
  insp?.querySelector('[data-gk-insp-dauto]')?.addEventListener('change', e => { const d = insp.querySelector('[data-gk-insp-d]'); d.disabled = e.target.checked; setRegion({ d: e.target.checked ? '' : d.value }); });
  const savePaint = async () => {
    const units = {};
    const before = new Map(JSON.parse(upaintSaved));
    before.forEach((v, u) => { if (!upaint.has(u)) units[u] = null; });
    upaint.forEach((v, u) => { units[u] = v; });
    try {
      const json = await post(data.paintSave, { regions: rpaint, units, palette: paletteDirty ? palette : undefined });
      if (!json.ok) { say(json.message || tx('error')); return false; }
      Object.entries(rpaint).forEach(([k, v]) => { data.raw[k] = { c: v.c ?? '', d: v.d ?? '' }; const r = regions.get(keyToId.get(k)); if (r && v.name) r.name = v.name; delete rpaint[k]; });
      upaintSaved = JSON.stringify([...upaint].sort());
      paletteDirty = false;
      applyColors(json);
      setPreview(json.preview);
      document.dispatchEvent(new CustomEvent('gk:assign-saved'));
      syncPaint();
      say(json.message);
      return true;
    } catch { say(tx('error')); return false; }
  };
  bar.add('farben', { save: savePaint });

  // ---------------------------------------------------------------- Weitere Angaben (eigene Gebiete): folgen dem gewählten Gebiet,
  // gespeichert über die Leiste. Je Gebiet ein Formular (einmal geladen, bleibt mit offenen Eingaben stehen). Vergleichsstand ist der
  // Inhalt vor der ersten Eingabe – der Editor darf Leeres beim Aufbau umschreiben, ohne dass es als Änderung zählt.
  const detBox = document.querySelector('[data-gk-details]');
  const detMore = gInsp?.querySelector('[data-gk-insp-more]');
  const details = new Map();   // id → { el, form, base }
  let detOpen = false, detSeq = 0;
  const detState = form => new URLSearchParams([...new FormData(form)].filter(([k]) => /^d\d/.test(k)).map(([k, v]) => [k, String(v)])).toString();
  const detDirty = d => d.base !== null && detState(d.form) !== d.base;
  function nameOf(id, name) { const el = details.get(id)?.el.querySelector('[data-gk-det-name]'); if (el) el.textContent = name; }
  const detSync = () => bar.dirty('angaben', [...details.values()].some(detDirty));
  const detAdopt = (id, el) => {
    const d = { el, form: el.querySelector('[data-gk-detform]'), base: null };
    const snap = () => { if (d.base === null) d.base = detState(d.form); };
    ['pointerdown', 'focusin', 'beforeinput', 'dragenter'].forEach(t => d.form.addEventListener(t, snap, true));
    ['input', 'change'].forEach(t => d.form.addEventListener(t, detSync));
    d.form.addEventListener('submit', e => { e.preventDefault(); bar.save(); });
    details.set(id, d);
    return d;
  };
  const detShow = async id => {
    const mine = ++detSeq;
    let d = details.get(id);
    if (!d) {
      try {
        const res = await fetch(`${data.details}/${id}/angaben`, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
        const el = res.ok && !res.redirected ? new DOMParser().parseFromString(await res.text(), 'text/html').querySelector('[data-gk-det]') : null;
        if (!el) throw new Error();
        d = details.get(id);
        if (!d) { el.hidden = true; detBox.append(el); window.CMSAdmin?.init?.(el); d = detAdopt(id, el); nameOf(id, rawOf(regions.get(id).key).name || regions.get(id).name); }
      } catch { say(tx('detailsError')); detMore.title = tx('detailsError'); return null; }
    }
    if (mine !== detSeq) return null;   // inzwischen anderes Gebiet gewählt oder geschlossen
    details.forEach((x, k) => { x.el.hidden = k !== id; if (k === id) x.el.id = 'gk-gebiet'; else x.el.removeAttribute('id'); });
    return d;
  };
  const detToggle = async (id, on, jump) => {
    detOpen = on;
    detMore?.setAttribute('aria-expanded', String(on));
    if (!on) { detSeq++; details.forEach(x => { x.el.hidden = true; }); return; }
    const d = await detShow(id);
    if (d && jump) { d.el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); d.el.querySelector('input:not([type=hidden])')?.focus({ preventScroll: true }); }
  };
  if (detBox && data.own && bar.on) {
    const first = detBox.querySelector('[data-gk-det]');
    if (first) { const id = first.dataset.gkDet; detAdopt(id, first); detOpen = true; detMore?.setAttribute('aria-expanded', 'true'); }
    detMore?.addEventListener('click', e => { e.preventDefault(); detToggle(activeId(), !detOpen, true); });
    document.querySelector('.gk-ed__regions')?.addEventListener('click', e => {
      const a = e.target.closest('.gk-ed__acts a');
      const id = a?.closest('[data-id]')?.dataset.id;
      if (!id) return;
      e.preventDefault();
      choose(id);
      detToggle(id, true, true);
    });
    bar.add('angaben', {
      label: () => [...details].filter(([, d]) => detDirty(d)).map(([id]) => { const r = regions.get(id); return `„${rawOf(r.key).name || r.name}“`; }).join(', '),
      save: async () => {
        let ok = true;
        for (const d of details.values()) {
          if (!detDirty(d)) continue;
          const err = d.el.querySelector('[data-gk-det-err]');
          const sent = detState(d.form);
          let json = {};
          try {
            const res = await fetch(d.form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-Token': csrf() }, body: new FormData(d.form) });
            json = await res.json();
          } catch { /* Meldung unten */ }
          err.hidden = !!json.ok;
          err.textContent = json.ok ? '' : (json.message || json.error || tx('error'));
          if (json.ok) { d.base = sent; setPreview(json.preview); } else { ok = false; detToggle(d.el.dataset.gkDet, true, true); }
        }
        return ok && ![...details.values()].some(detDirty);
      },
    });
  }
  // Datentabelle: „Eintrag bearbeiten“ verlässt die Karte – offene Änderungen vorher sichern
  if (!data.own) document.querySelectorAll('[data-gk-insp-more], .gk-ed__acts a').forEach(a => a.addEventListener('click', async e => {
    if (!bar.pending() || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    if (await bar.flush()) window.location.href = a.href;
  }));
  // Flächen per Schlüssel: Liste einfügen → als ein Schritt auf der Karte (gespeichert wie jede Zuordnung)
  const keysIn = document.querySelector('[data-gk-keys-in]');
  document.querySelector('[data-gk-keys-go]')?.addEventListener('click', () => {
    const list = [...new Set((keysIn.value.match(/\d{2,12}/g) || []))];
    const bad = list.filter(u => !(u in names)), good = new Set(list.filter(u => u in names));
    const id = activeId();
    begin();
    [...owner].forEach(([u, rid]) => { if (rid === id && !good.has(u)) apply(u, ''); });
    good.forEach(u => apply(u, id));
    end();
    keysIn.setCustomValidity(bad.length ? tx('keysBad', { list: bad.join(', ') }) : '');
    keysIn.reportValidity();
  });
  keysIn?.addEventListener('input', () => keysIn.setCustomValidity(''));
  const fillKeys = () => { if (keysIn && document.activeElement !== keysIn) keysIn.value = [...owner].filter(([, rid]) => rid === activeId()).map(([u]) => u).sort().join(', '); };
  document.querySelector('[data-gk-keys]')?.addEventListener('toggle', fillKeys);
  paintDraft = () => {
    const units = {};
    upaint.forEach((v, u) => { units[u] = v; });
    new Map(JSON.parse(upaintSaved)).forEach((v, u) => { if (!upaint.has(u)) units[u] = null; });
    let assign;
    if (isDirty()) {
      assign = {};
      regions.forEach(r => { assign[r.key] = []; });
      owner.forEach((rid, u) => { const r = regions.get(rid); if (r) assign[r.key].push(u); });
    }
    const any = regionDirty() || paletteDirty || Object.keys(units).length || assign;
    return any ? { regions: rpaint, units, palette: paletteDirty ? palette : undefined, assign } : null;
  };

  // Umrandungen (gewähltes Gebiet, ungespeichert, Zeigen) als eigene Ebene über allen Flächen – sonst übermalt die nächste Fläche
  // den Rand der vorigen und die Linien werden ungleich dick
  const NS = 'http://www.w3.org/2000/svg';
  const hl = document.createElementNS(NS, 'g');
  hl.setAttribute('class', 'gk-hl');
  hl.setAttribute('aria-hidden', 'true');
  const hover = document.createElementNS(NS, 'path');
  hover.setAttribute('class', 'gk-hl__hover');
  svg.append(hl, hover);
  let hlTimer = 0;
  const outline = () => {
    hlTimer = 0;
    const act = activeId();
    const parts = [];
    svg.querySelectorAll('path[data-u]').forEach(p => {
      const u = p.dataset.u;
      const changed = T.tool === 'assign' && p.classList.contains('is-changed');
      if (!changed && !(act && owner.get(u) === act)) return;
      const c = document.createElementNS(NS, 'path');
      c.setAttribute('d', p.getAttribute('d'));
      c.setAttribute('class', changed ? 'gk-hl__changed' : 'gk-hl__active');
      parts.push(c);
    });
    hl.replaceChildren(...parts);
  };
  const queueOutline = () => { if (!hlTimer) hlTimer = requestAnimationFrame(outline); };
  const paint = u => {
    queueOutline();
    const rid = owner.get(u);
    const r = rid ? regions.get(rid) : null;
    const path = pathOf(u);
    if (path) {
      path.classList.toggle('is-free', !r);
      path.classList.toggle('is-locked', !!(r && r.locked));
      path.classList.toggle('is-active', !!rid && rid === activeId());
      path.classList.toggle('is-changed', (saved.get(u) || '') !== (rid || ''));
      const up = upaint.get(u);
      path.classList.toggle('is-painted', !!up);
      const col = up ? (W.dark ? (up.d || uDark[u] || darkMix(up.c)) : up.c) : (r ? (W.dark ? (sDark[r.key] || darkFill(r.key)) : r.color) : '');
      if (col) path.style.setProperty('fill', col); else path.style.removeProperty('fill');
      const title = path.querySelector('title');
      if (title) title.textContent = `${names[u] || u} – ${r ? r.name : tx('none')}`;
    }
    const btn = list?.querySelector(`button[data-u="${CSS.escape(u)}"]`);
    if (btn) {
      btn.setAttribute('aria-pressed', String(!!rid && rid === activeId()));
      btn.disabled = !!(r && r.locked);
      const own = btn.querySelector('[data-own]');
      if (own) own.textContent = r ? r.name : tx('none');
    }
  };
  repaintAll = () => svg.querySelectorAll('path[data-u]').forEach(p => paint(p.dataset.u));
  const counts = () => {
    const n = new Map();
    owner.forEach(rid => { if (rid) n.set(rid, (n.get(rid) || 0) + 1); });
    document.querySelectorAll('[data-gk-count]').forEach(el => { el.textContent = String(n.get(el.dataset.gkCount) || 0); });
    if (freeCount) freeCount.textContent = tx('free', { n: data.total - [...owner.values()].filter(Boolean).length, nouns: data.t.nouns });
  };
  const isDirty = () => { if (owner.size !== saved.size) return true; for (const [u, r] of owner) if (saved.get(u) !== r) return true; return false; };
  const sync = () => {
    bar.dirty('gebiete', isDirty());
    fillKeys();
    if (undoBtn) undoBtn.disabled = !undo.length;
    if (redoBtn) redoBtn.disabled = !redo.length;
  };
  // Änderung einer Fläche (ohne Verlauf); gibt [u, vorher, nachher] zurück oder null
  const setOwner = (u, rid) => {
    const before = owner.get(u) || '';
    if (before === (rid || '')) return null;
    const lk = lockedOf(u);
    if (lk) { say(tx('locked', { unit: names[u] || u, region: lk.name, reason: lk.locked })); return null; }
    if (rid) owner.set(u, rid); else owner.delete(u);
    paint(u);
    return [u, before, rid || ''];
  };
  // Eine Geste (Klick, Malen, Knopf) = ein Schritt im Verlauf
  let gesture = null;
  const begin = () => { gesture = []; };
  const apply = (u, rid) => { const c = setOwner(u, rid); if (c && gesture) gesture.push(c); return c; };
  const end = () => {
    if (gesture && gesture.length) {
      undo.push(gesture);
      redo.length = 0;
      const last = gesture[gesture.length - 1];
      if (last[0] === '#p') { say(last[3] ? tx('painted', { unit: names[last[1]] || last[1] }) : tx('unpainted', { unit: names[last[1]] || last[1] })); gesture = null; sync(); return; }
      say(last[2] ? tx('assigned', { unit: names[last[0]] || last[0], region: regions.get(last[2])?.name || '' }) : tx('released', { unit: names[last[0]] || last[0] }));
      counts();
    }
    gesture = null;
    sync();
  };
  const step = (from, to, idx) => {
    const g = from.pop();
    if (!g) return;
    g.slice().reverse().forEach(c => {
      if (c[0] === '#p') { const v = c[idx + 1]; if (v) upaint.set(c[1], v); else upaint.delete(c[1]); paint(c[1]); syncPaint(); if (W.dark) draftColors(); return; }
      const rid = c[idx]; if (rid) owner.set(c[0], rid); else owner.delete(c[0]); paint(c[0]);
    });
    to.push(g);
    counts();
    sync();
  };
  undoBtn?.addEventListener('click', () => step(undo, redo, 1));
  redoBtn?.addEventListener('click', () => step(redo, undo, 2));
  document.addEventListener('keydown', e => {
    if (!(e.metaKey || e.ctrlKey) || document.querySelector('[data-gk-panel="gebiete"]')?.hidden) return;
    if (e.target.closest('input, textarea, select, [contenteditable]')) return;
    const k = e.key.toLowerCase();
    if (k === 'z' && !e.shiftKey) { e.preventDefault(); step(undo, redo, 1); }
    else if ((k === 'z' && e.shiftKey) || k === 'y') { e.preventDefault(); step(redo, undo, 2); }
  });

  // Gebiet wählen: Farbtöpfe rechts; die Flächen des gewählten Gebiets sind auf der Karte umrandet
  const choose = rid => {
    const pot = pots().find(p => p.value === String(rid));
    if (!pot || pot.disabled) return false;
    pot.checked = true;
    onPick();
    return true;
  };
  const onPick = () => {
    cSelId = activeId();
    document.querySelectorAll('.gk-ed__reg').forEach(li => li.classList.toggle('is-active', li.dataset.id === activeId()));
    repaintAll();
    fillInsp();
    fillKeys();
    if (detOpen && data.own) detToggle(activeId(), true, false);
    say(tx('pick', { region: regions.get(activeId())?.name || '' }));
  };
  document.querySelector('.gk-ed__regions')?.addEventListener('change', e => { if (e.target.matches('[data-gk-pot]')) onPick(); });

  // Karte: Hinweis beim Zeigen, Klick/Malen mit der Maus, dem Stift oder dem Finger
  const unitAt = (x, y) => document.elementFromPoint(x, y)?.closest?.('path[data-u]');
  const showTip = (path, x, y) => {
    if (path) hover.setAttribute('d', path.getAttribute('d')); else hover.removeAttribute('d');
    if (!tip || !canvas) return;
    if (!path) { tip.hidden = true; return; }
    const u = path.dataset.u;
    const r = owner.get(u) ? regions.get(owner.get(u)) : null;
    tip.textContent = `${names[u] || u} – ${r ? r.name : tx('none')}`;
    const box = canvas.getBoundingClientRect();
    tip.hidden = false;
    const w = tip.offsetWidth;
    tip.style.left = Math.max(4, Math.min(box.width - w - 4, x - box.left + 14)) + 'px';
    tip.style.top = Math.max(4, y - box.top - 34) + 'px';
  };
  let drag = null;   // { mode: 'set'|'free', seen: Set }
  const Z = { on: false };   // Zoom-Modus (Umschalter „Zoomen“): Ziehen verschiebt, Klick ordnet zu – siehe unten
  svg.addEventListener('pointerdown', e => {
    if (e.button > 0 || Z.on) return;
    const p = e.target.closest('path[data-u]');
    if (!p) return;
    const u = p.dataset.u;
    if (e.shiftKey) {   // Pipette: Gebiet der Fläche wählen
      const rid = owner.get(u);
      if (rid) choose(rid);
      return;
    }
    if (T.tool === 'pick') {   // Reiter Farben: Gebiet der Fläche wählen
      const rid = owner.get(u);
      if (rid) setColorSel(rid);
      return;
    }
    if (T.tool === 'paint') {
      begin();
      drag = { mode: e.altKey ? 'unpaint' : 'paint', seen: new Set([u]), id: e.pointerId };
      paintUnit(u, drag.mode === 'paint');
      svg.setPointerCapture?.(e.pointerId);
      e.preventDefault();
      return;
    }
    const act = activeId();
    if (!act) { say(tx('nothing')); return; }
    const mode = e.altKey || owner.get(u) === act ? 'free' : 'set';
    begin();
    drag = { mode, seen: new Set([u]), id: e.pointerId };
    apply(u, mode === 'set' ? act : '');
    p.classList.add('is-flash');
    setTimeout(() => p.classList.remove('is-flash'), 300);
    svg.setPointerCapture?.(e.pointerId);
    e.preventDefault();
  });
  svg.addEventListener('pointermove', e => {
    const p = unitAt(e.clientX, e.clientY);
    showTip(p, e.clientX, e.clientY);
    if (Z.on || !drag || e.pointerId !== drag.id || !p || drag.seen.has(p.dataset.u)) return;
    drag.seen.add(p.dataset.u);
    if (drag.mode === 'paint' || drag.mode === 'unpaint') { paintUnit(p.dataset.u, drag.mode === 'paint'); return; }
    // Malen: setzt bzw. gibt frei – Flächen anderer Gebiete wechseln beim Setzen zum gewählten Gebiet
    if (drag.mode === 'set') apply(p.dataset.u, activeId());
    else if (owner.get(p.dataset.u) === activeId() || drag.mode === 'free') apply(p.dataset.u, '');
  });
  const stop = e => { if (drag && e.pointerId === drag.id) { drag = null; end(); } };
  svg.addEventListener('pointerup', stop);
  svg.addEventListener('pointercancel', stop);
  svg.addEventListener('pointerleave', () => { if (tip) tip.hidden = true; hover.removeAttribute('d'); });

  // Liste (Tastatur): Knopf je Fläche – gedrückt = gehört zum gewählten Gebiet
  list?.addEventListener('click', e => {
    const b = e.target.closest('button[data-u]');
    if (!b || b.disabled) return;
    const act = activeId();
    if (!act) { say(tx('nothing')); return; }
    begin();
    apply(b.dataset.u, owner.get(b.dataset.u) === act ? '' : act);
    end();
  });
  // Suche: Liste filtern und Treffer auf der Karte markieren
  q?.addEventListener('input', () => {
    const s = q.value.trim().toLowerCase();
    let hits = 0;
    list?.querySelectorAll('li').forEach(li => {
      const on = s !== '' && li.dataset.name.includes(s);
      li.hidden = s !== '' && !on;
      const u = li.querySelector('[data-u]')?.dataset.u;
      if (u) pathOf(u)?.classList.toggle('is-hit', on && s.length > 1);
      if (on) hits++;
    });
    if (s.length > 1) say(tx('hits', { n: hits }));
  });

  // Speichern (über die Leiste): je Gebiet die vollständige Liste; Antwort = Stand des Servers
  const saveAssign = async () => {
    const body = {};
    regions.forEach((r, rid) => { if (!r.locked) body[rid] = []; });
    owner.forEach((rid, u) => { if (rid && body[rid]) body[rid].push(u); });
    try {
      const json = await post(data.save, { regions: body });
      if (json.owner) {
        owner = new Map(Object.entries(json.owner).map(([u, k]) => [u, keyToId.get(k)]));
        saved = new Map(owner);
      }
      repaintAll();
      counts();
      setPreview(json.preview);
      undo.length = 0; redo.length = 0;
      sync();
      if (!json.ok) { say(json.message || json.error || tx('error')); return false; }
      say(json.message || tx('saved'));
      document.dispatchEvent(new CustomEvent('gk:assign-saved'));
      return true;
    } catch (err) {
      say(err && err.message && err.message.length > 3 ? err.message : tx('error'));
      return false;
    }
  };
  bar.add('gebiete', { save: saveAssign });
  onPick();
  counts();
  sync();

  // Arbeitskarte: ganze Karte, auf die Gebiete, frei zoomen (nur die Ansicht hier – die Website stellt das unter „Aussehen“ ein)
  const zoomBtns = [...document.querySelectorAll('[data-gk-zoom]')];
  const full = svg.getAttribute('viewBox').split(/\s+/).map(Number);
  const memo = 'gk-zoom-' + (data.save || '');
  let vb = full.slice();
  const setVB = (v, preset) => {
    // Grenzen: höchstens 40-fach hinein, nicht weiter hinaus als die ganze Karte (+20 %)
    const w = Math.max(full[2] / 40, Math.min(full[2] * 1.2, v[2]));
    const h = w * full[3] / full[2];
    const cx = v[0] + v[2] / 2, cy = v[1] + v[3] / 2;
    const x = Math.max(full[0] - w * 0.5, Math.min(full[0] + full[2] - w * 0.5, cx - w / 2));
    const y = Math.max(full[1] - h * 0.5, Math.min(full[1] + full[3] - h * 0.5, cy - h / 2));
    vb = [x, y, w, h];
    svg.setAttribute('viewBox', vb.map(n => n.toFixed(1)).join(' '));
    svg.classList.toggle('is-zoomed', w < full[2] * 0.98);
    zoomBtns.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.gkZoom === preset)));
    if (preset) { try { localStorage.setItem(memo, preset); } catch { /* ohne Speicher */ } }
  };
  const fitRegions = () => {
    let box = null;
    svg.querySelectorAll('path[data-u]').forEach(p => {
      if (!owner.get(p.dataset.u)) return;
      const b = p.getBBox();
      box = box ? { x1: Math.min(box.x1, b.x), y1: Math.min(box.y1, b.y), x2: Math.max(box.x2, b.x + b.width), y2: Math.max(box.y2, b.y + b.height) } : { x1: b.x, y1: b.y, x2: b.x + b.width, y2: b.y + b.height };
    });
    if (!box) return setVB(full, 'full');
    let w = box.x2 - box.x1, h = box.y2 - box.y1;
    const r = full[2] / full[3];
    if (w / h > r) h = w / r; else w = h * r;
    const pad = 1.12;
    setVB([(box.x1 + box.x2) / 2 - w * pad / 2, (box.y1 + box.y2) / 2 - h * pad / 2, w * pad, h * pad], 'regions');
  };
  const preset = mode => (mode === 'regions' ? fitRegions() : setVB(full, 'full'));
  zoomBtns.forEach(b => b.addEventListener('click', () => preset(b.dataset.gkZoom)));
  let start = 'full';
  try { start = localStorage.getItem(memo) || 'full'; } catch { /* ohne Speicher */ }
  preset(start);

  // Freies Zoomen nur mit Umschalter: Scrollrad, Pinch, −/+; Ziehen verschiebt, ein Klick ordnet weiter zu
  const zoomToggle = document.querySelector('[data-gk-zoomtoggle]');
  const zoomTools = document.querySelector('[data-gk-zoomtools]');
  const toSvg = (cx, cy) => { const pt = svg.createSVGPoint(); pt.x = cx; pt.y = cy; return pt.matrixTransform(svg.getScreenCTM().inverse()); };
  const zoomAt = (f, cx, cy) => {
    const r = svg.getBoundingClientRect();
    const p = cx === undefined ? { x: vb[0] + vb[2] / 2, y: vb[1] + vb[3] / 2 } : toSvg(cx, cy);
    const w = Math.max(full[2] / 40, Math.min(full[2] * 1.2, vb[2] * f));
    const k = w / vb[2];
    setVB([p.x - (p.x - vb[0]) * k, p.y - (p.y - vb[1]) * k, w, vb[3] * k], null);
    void r;
  };
  zoomToggle?.addEventListener('click', () => {
    Z.on = zoomToggle.getAttribute('aria-pressed') !== 'true';
    zoomToggle.setAttribute('aria-pressed', String(Z.on));
    if (zoomTools) zoomTools.hidden = !Z.on;
    svg.classList.toggle('is-panmode', Z.on);
    say(Z.on ? tx('zoomOn') : tx('zoomOff'));
  });
  zoomTools?.addEventListener('click', e => {
    const b = e.target.closest('[data-gk-zstep]');
    if (!b) return;
    if (b.dataset.gkZstep === 'fit') fitRegions(); else zoomAt(b.dataset.gkZstep === 'in' ? 0.7 : 1 / 0.7);
  });
  svg.addEventListener('wheel', e => {
    if (!Z.on) return;
    e.preventDefault();
    zoomAt(Math.exp(e.deltaY * 0.0015), e.clientX, e.clientY);
  }, { passive: false });
  const ptrs = new Map();
  let pan = null, pinch = null;
  svg.addEventListener('pointerdown', e => {
    if (!Z.on || e.button > 0) return;
    ptrs.set(e.pointerId, { x: e.clientX, y: e.clientY });
    svg.setPointerCapture?.(e.pointerId);
    if (ptrs.size === 2) {
      const [a, b] = [...ptrs.values()];
      pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), w: vb[2] };
      pan = null;
    } else {
      pan = { x: e.clientX, y: e.clientY, vb: vb.slice(), moved: false, target: e.target.closest('path[data-u]') };
    }
    e.preventDefault();
  });
  svg.addEventListener('pointermove', e => {
    if (!Z.on || !ptrs.has(e.pointerId)) return;
    ptrs.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pinch && ptrs.size >= 2) {
      const [a, b] = [...ptrs.values()];
      const d = Math.hypot(a.x - b.x, a.y - b.y);
      if (d > 0) zoomAt((pinch.w * pinch.d / d) / vb[2], (a.x + b.x) / 2, (a.y + b.y) / 2);
      return;
    }
    if (!pan) return;
    const dx = e.clientX - pan.x, dy = e.clientY - pan.y;
    if (!pan.moved && Math.hypot(dx, dy) < 5) return;
    pan.moved = true;
    svg.classList.add('is-panning');
    const r = svg.getBoundingClientRect();
    const k = pan.vb[2] / r.width;
    setVB([pan.vb[0] - dx * k, pan.vb[1] - dy * k, pan.vb[2], pan.vb[3]], null);
  });
  const zEnd = e => {
    if (!ptrs.has(e.pointerId)) return;
    ptrs.delete(e.pointerId);
    svg.classList.remove('is-panning');
    if (ptrs.size < 2) pinch = null;
    if (pan && !pan.moved && e.type === 'pointerup' && pan.target) {
      // Klick ohne Verschieben: wie sonst zuordnen bzw. freigeben (Alt), Pipette (Umschalt)
      const u = pan.target.dataset.u;
      if (e.shiftKey) { const rid = owner.get(u); if (rid) choose(rid); }
      else if (T.tool === 'paint') { begin(); paintUnit(u, !e.altKey); end(); }
      else if (T.tool === 'pick') { const rid = owner.get(u); if (rid) setColorSel(rid); }
      else if (activeId()) { begin(); apply(u, e.altKey || owner.get(u) === activeId() ? '' : activeId()); end(); }
      else say(tx('nothing'));
    }
    if (!ptrs.size) pan = null;
  };
  svg.addEventListener('pointerup', zEnd);
  svg.addEventListener('pointercancel', zEnd);

  // Seite direkt mit #farben geöffnet bzw. dort neu geladen: die Reiter standen schon, bevor diese Hörer da waren
  if (document.querySelector('[data-gk-panel="farben"]:not([hidden])')) document.dispatchEvent(new CustomEvent('gk:tab', { detail: 'farben' }));

  // ---------------------------------------------------------------- Beschriftungen
  function labelEditor(post) {
    const ld = (() => { try { return JSON.parse(document.getElementById('gk-lab-data')?.textContent || 'null'); } catch { return null; } })();
    const box = document.querySelector('[data-gk-labbox]');
    const panel = document.querySelector('[data-gk-labpanel]');
    if (!ld || !box || !panel) return;
    const tl = (k, p = {}) => ((ld.t || {})[k] || k).replace(/\{(\w+)\}/g, (_, n) => p[n] ?? '');
    const sel = panel.querySelector('[data-gk-lab-sel]');
    const f = name => panel.querySelector(`[data-gk-lab-f="${name}"]`);
    const posEl = panel.querySelector('[data-gk-lab-pos]');
    const infoEl = panel.querySelector('[data-gk-lab-info]');
    const resetBtn = panel.querySelector('[data-gk-lab-reset]');
    const saveBtn = document.querySelector('[data-gk-lab-save]');
    const status = document.querySelector('[data-gk-lab-status]');
    const regions = new Map(ld.regions.map(r => [r.key, r]));
    // Namen: Immer · Beim Überfahren · Nie (namesmode) – „Nie“ blendet alle aus
    const namesMode = () => document.querySelector('[data-gk-look-f="namesmode"]:checked')?.value || '';
    const showAll = () => (namesMode() ? namesMode() !== 'none' : undefined);
    // Einstellungen des Reiters „Aussehen“ (Ausschnitt, Stil, Hover …) – gehen in denselben Entwurf
    const lookPanel = document.querySelector('[data-gk-look]');
    const site = document.querySelector('[data-gk-sitebox]');
    const baseBox = document.querySelector('[data-gk-basebox]');   // Reiter Farben → Grundkarte und Linien: große Vorschau wie auf der Website
    const baseOpen = () => !!baseBox && !baseBox.closest('[data-gk-basewrap]').hidden;
    const opts = () => {
      const o = {};
      document.querySelectorAll('[data-gk-look] [data-gk-look-f], [data-gk-base] [data-gk-look-f]').forEach(el => {
        if (el.type === 'radio') { if (el.checked) o[el.dataset.gkLookF] = el.value; return; }
        o[el.dataset.gkLookF] = el.type === 'checkbox' ? el.checked : el.value;
      });
      return o;
    };
    const labels = JSON.parse(JSON.stringify(ld.labels || {}));
    const texts = {};              // Datentabelle mit Feld „label“: geänderte Texte je Eintrag
    let info = ld.info || {};
    let current = sel.value;
    let dirty = false;
    const fmt = n => (Math.round(n * 10) / 10).toLocaleString(document.documentElement.lang || 'de') + ':1';
    const nameOf = k => regions.get(k)?.name || k;

    const svgOf = () => box.querySelector('svg.gk-svg');
    const proj = () => (svgOf()?.dataset.gkProj || '').split(',').map(Number);
    const toGeo = (x, y) => { const p = proj(); return p.length === 6 ? [+((x - p[4]) / p[2] + p[0]).toFixed(5), +(p[1] - (y - p[5]) / p[3]).toFixed(5)] : null; };
    const svgPoint = e => { const svg = svgOf(); const pt = svg.createSVGPoint(); pt.x = e.clientX; pt.y = e.clientY; return pt.matrixTransform(svg.getScreenCTM().inverse()); };
    const setting = k => (labels[k] ||= {});
    const handle = k => box.querySelector(`[data-gk-lab="${CSS.escape(k)}"] .gk-lab__box`);
    const tidy = k => { const s = labels[k]; if (s) Object.keys(s).forEach(x => { if (s[x] === '' || s[x] === false || s[x] == null) delete s[x]; }); if (s && !Object.keys(s).length) delete labels[k]; };

    // Formular rechts: Werte des gewählten Gebiets
    const fill = () => {
      const s = labels[current] || {};
      const r = regions.get(current) || {};
      f('show').value = s.show || '';
      const tx = f('text');
      tx.value = ld.bound ? (current in texts ? texts[current] : (r.text || '')) : (s.text || '');
      tx.placeholder = r.name || '';
      tx.readOnly = !!(ld.bound && r.textLock);
      tx.title = ld.bound && r.textLock ? tl('textLocked', { reason: r.textLock }) : '';
      f('size').value = s.size || '';
      f('style').value = s.style || '';
      f('caps').value = s.caps || '';
      f('leader').checked = !!s.leader;
      inherit();
      describe();
      box.querySelectorAll('.gk-lab.is-sel').forEach(g => g.classList.remove('is-sel'));
      box.querySelector(`[data-gk-lab="${CSS.escape(current)}"]`)?.classList.add('is-sel');
    };
    // Erben sichtbar machen: „Wie alle Gebiete: Mittel (M)“, abweichende Werte markiert („Eigene Einstellung“) mit Zurücksetzen
    const globalText = {
      show: () => (showAll() === false ? tl('hidden') : tl('shown')),
      size: () => document.querySelector('#gk-ls')?.selectedOptions[0]?.textContent || '',
      style: () => document.querySelector('#gk-lst')?.selectedOptions[0]?.textContent || '',
      caps: () => (document.querySelector('[data-gk-look-f="label_caps"]')?.checked ? tl('yes') : tl('no')),
    };
    const inherit = () => {
      Object.entries(globalText).forEach(([k, g]) => {
        const el = f(k);
        if (!el) return;
        const opt = el.querySelector('option[value=""]');
        if (opt) opt.textContent = tl('inherit', { value: g() });
        markOwn(el, el.value !== '');
      });
      const t = f('text');
      markOwn(t, !t.readOnly && t.value.trim() !== '');
    };
    const markOwn = (el, own) => {
      const box = el.closest('.f');
      if (!box) return;
      box.classList.toggle('is-own', own);
      let tag = box.querySelector('.gk-own');
      if (!tag) {
        tag = document.createElement('span');
        tag.className = 'gk-own';
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'gk-own__reset';
        b.textContent = tl('reset');
        b.addEventListener('click', () => {
          if (el.tagName === 'TEXTAREA') { el.value = ''; el.dispatchEvent(new Event('input', { bubbles: true })); }
          else { el.value = ''; el.dispatchEvent(new Event('change', { bubbles: true })); }
        });
        tag.append(document.createTextNode(tl('own') + ' · '), b);
        el.after(tag);
      }
      tag.hidden = !own;
    };
    // Lage, Größe, Ton, Kontrast, Platz – aus der letzten Berechnung des Servers
    const describe = () => {
      const i = info[current];
      const s = labels[current] || {};
      const r = regions.get(current) || {};
      posEl.textContent = s.pos || s.anchor ? tl('posManual') : tl('posAuto');
      resetBtn.disabled = !(s.pos || s.anchor);
      const out = [];
      if (!r.has || !i) { infoEl.replaceChildren(Object.assign(document.createElement('p'), { textContent: tl('noArea') })); return; }
      const line = (text, warn) => { const p = document.createElement('p'); if (warn) p.className = 'gk-lab-warn'; p.textContent = text; out.push(p); };
      if (!i.visible) line(tl('off'), true);
      const tone = k => ({ d: tl('toneD'), l: tl('toneL'), kit: tl('toneKit'), tag: tl('toneTag'), pl: tl('tonePillL'), pd: tl('tonePillD') }[k] || k);
      line(tl('size', { size: i.size.toUpperCase() }) + ' · ' + tl('tone', { tone: tone(i.toneL) + (i.toneD !== i.toneL ? ' / ' + tone(i.toneD) : '') }));
      if (i.cL != null) line(tl('contrastL', { ratio: fmt(i.cL) }) + (i.cL < 4.5 ? ' – ' + tl('low') : ''), i.cL < 4.5);
      if (i.cD != null) line(tl('contrastD', { ratio: fmt(i.cD) }) + (i.cD < 4.5 ? ' – ' + tl('low') : ''), i.cD < 4.5);
      if (!i.fits) line(tl('tight'), true);
      if (ld.pole && !i.fitsPhone) line(i.leader ? tl('phoneLeader') : tl('phone'));
      if (ld.bound && r.textLock) line(tl('textLocked', { reason: r.textLock }));
      infoEl.replaceChildren(...out);
    };

    const mark = () => { dirty = true; saveBtn.disabled = false; bar.dirty('darstellung', true); if (status) status.textContent = tl('unsaved'); };
    // Entwurf neu zeichnen (verzögert); Fokus bleibt auf derselben Beschriftung
    let timer = null, seq = 0;
    const draft = (delay = 250) => {
      clearTimeout(timer);
      timer = setTimeout(async () => {
        const mine = ++seq;
        try {
          const live = testOpen() ? testAction : undefined;
          const json = await post(ld.save, { labels, texts, show: showAll(), options: opts(), paint: paintDraft(), draft: true, live });
          if (mine !== seq || !json.box) return;
          render(json);
          if (json.live && testBox) { testBox.innerHTML = json.live; document.dispatchEvent(new CustomEvent('gk:init')); }
        } catch { /* nächste Änderung versucht es erneut */ }
      }, delay);
    };
    const render = json => {
      const a = document.activeElement && box.contains(document.activeElement) ? document.activeElement : null;
      const lab = a?.closest('[data-gk-lab]')?.dataset.gkLab;
      const anc = a?.dataset.gkAnchor;
      box.innerHTML = json.box;
      if (site && json.preview) site.innerHTML = json.preview;
      if (baseOpen() && json.preview) baseBox.innerHTML = json.preview;
      info = json.info || {};
      if (lab) handle(lab)?.focus({ preventScroll: true });
      else if (anc) box.querySelector(`[data-gk-anchor="${CSS.escape(anc)}"]`)?.focus({ preventScroll: true });
      fill();
    };

    sel.addEventListener('change', () => { current = sel.value; fill(); });

    const choose = k => { if (!k || !regions.has(k)) return; current = k; sel.value = k; fill(); };
    panel.addEventListener('change', e => {
      const el = e.target.closest('[data-gk-lab-f]');
      if (!el || el.dataset.gkLabF === 'text') return;
      const s = setting(current);
      const k = el.dataset.gkLabF;
      if (k === 'leader') { s.leader = el.checked; if (!el.checked) delete s.anchor; delete s.pos; target.delete('pos:' + current); target.delete('anchor:' + current); }
      else s[k] = el.value;
      tidy(current);
      mark();
      draft(0);
    });
    f('text').addEventListener('input', e => {
      if (e.target.readOnly) return;
      const v = e.target.value.split('\n').slice(0, 3).join('\n');
      if (ld.bound) texts[current] = v; else setting(current).text = v;
      tidy(current);
      mark();
      draft(400);
    });
    resetBtn.addEventListener('click', () => {
      const s = labels[current];
      if (!s) return;
      delete s.pos; delete s.anchor;
      target.delete('pos:' + current); target.delete('anchor:' + current);
      tidy(current);
      mark();
      draft(0);
      if (status) status.textContent = tl('posAuto') + ' · ' + tl('unsaved');
    });

    // Verschieben: Ziehen (Zeiger) – Text bzw. Ankerpunkt
    let drag = null;
    const target = new Map();     // 'pos:r12' → letzter Zielpunkt (Karteneinheiten)
    box.addEventListener('pointerdown', e => {
      const el = e.target.closest('[data-gk-lab], [data-gk-anchor]');
      if (!el || e.button > 0) return;
      const kind = el.dataset.gkLab ? 'pos' : 'anchor';
      const k = el.dataset.gkLab || el.dataset.gkAnchor;
      choose(k);
      const p = svgPoint(e);
      const base = target.get(kind + ':' + k) || [+el.dataset.x, +el.dataset.y];
      drag = { el, k, kind, x0: p.x, y0: p.y, ox: base[0], oy: base[1], sx: base[0] - +el.dataset.x, sy: base[1] - +el.dataset.y, moved: false, id: e.pointerId };
      el.setPointerCapture(e.pointerId);
      el.classList.add('is-drag');
      box.classList.add('is-dragging');
      e.preventDefault();
    });
    box.addEventListener('pointermove', e => {
      if (!drag || e.pointerId !== drag.id) return;
      const p = svgPoint(e);
      const dx = p.x - drag.x0, dy = p.y - drag.y0;
      if (!drag.moved && Math.hypot(dx, dy) < 1.5) return;
      drag.moved = true;
      shift(drag.el, drag.kind, drag.sx + dx, drag.sy + dy);
    });
    const end = e => {
      if (!drag || e.pointerId !== drag.id) return;
      const d = drag;
      drag = null;
      d.el.classList.remove('is-drag');
      box.classList.remove('is-dragging');
      if (!d.moved) { (d.kind === 'pos' ? d.el.querySelector('.gk-lab__box') : d.el)?.focus({ preventScroll: true }); return; }
      const p = svgPoint(e);
      const x = d.ox + p.x - d.x0, y = d.oy + p.y - d.y0;
      target.set(d.kind + ':' + d.k, [x, y]);
      place(d.k, d.kind, x, y);
    };
    box.addEventListener('pointerup', end);
    box.addEventListener('pointercancel', end);
    // Klick auf ein Gebiet wählt es aus
    box.addEventListener('click', e => { const a = e.target.closest('[data-gk-key]'); if (a && !e.target.closest('[data-gk-lab]')) choose(a.dataset.gkKey); });

    // Zwischenbild beim Ziehen bzw. Tastendruck: Text (mit Kasten) verschieben, Linie mitziehen; Anker als Kreis
    const shift = (el, kind, dx, dy) => {
      if (kind === 'anchor') { el.setAttribute('cx', +el.dataset.x + dx); el.setAttribute('cy', +el.dataset.y + dy); return; }
      el.querySelectorAll('text, rect').forEach(n => n.setAttribute('transform', `translate(${dx} ${dy})`));
      const line = el.querySelector('.gk-leader');
      if (line) { const m = line.getAttribute('d').match(/^M([\d.-]+) ([\d.-]+)/); if (m) line.setAttribute('d', `M${m[1]} ${m[2]}L${+el.dataset.x + dx} ${+el.dataset.y + dy}`); }
    };
    const place = (k, kind, x, y) => {
      const g = toGeo(x, y);
      if (!g) return;
      setting(k)[kind] = g;
      mark();
      if (status) status.textContent = tl('moved', { name: nameOf(k) }) + ' · ' + tl('unsaved');
      describe();
      draft(0);
    };
    // Tastatur: Pfeile 1 Einheit, Umschalt 10; Enter/Leertaste wählt das Gebiet rechts aus. Zielpunkt je Beschriftung merken
    // (unabhängig davon, wann der Entwurf zurückkommt): Zwischenbild relativ zur gerade gezeigten Lage
    let keyTimer = null;
    box.addEventListener('keydown', e => {
      const el = e.target.closest('[data-gk-lab], [data-gk-anchor]');
      if (!el) return;
      const k = el.dataset.gkLab || el.dataset.gkAnchor;
      const kind = el.dataset.gkLab ? 'pos' : 'anchor';
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(k); f('text').focus(); return; }
      const dir = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
      if (!dir) return;
      e.preventDefault();
      if (current !== k) choose(k);
      const step = e.shiftKey ? 10 : 1;
      const id = kind + ':' + k;
      const base = target.get(id) || [+el.dataset.x, +el.dataset.y];
      const next = [base[0] + dir[0] * step, base[1] + dir[1] * step];
      target.set(id, next);
      shift(el, kind, next[0] - +el.dataset.x, next[1] - +el.dataset.y);
      const g = toGeo(next[0], next[1]);
      if (g) setting(k)[kind] = g;
      mark();
      if (status) status.textContent = tl('moved', { name: nameOf(k) }) + ' · ' + tl('unsaved');
      describe();
      clearTimeout(keyTimer);
      keyTimer = setTimeout(() => draft(0), 350);
    });
    box.addEventListener('focusin', e => { const el = e.target.closest('[data-gk-lab], [data-gk-anchor]'); if (el) choose(el.dataset.gkLab || el.dataset.gkAnchor); });

    const doSave = async () => {
      saveBtn.disabled = true;
      clearTimeout(timer);
      seq++;
      if (status) status.textContent = tl('saving');
      try {
        const json = await post(ld.save, { labels, texts, show: showAll(), options: opts() });
        if (json.box) render(json);
        if (json.preview) { const pv = document.querySelector('[data-gk-preview]:not([data-gk-labbox]):not([data-gk-basebox])'); if (pv) pv.innerHTML = json.preview; }
        if (json.texts && ld.bound) Object.entries(json.texts).forEach(([k, v]) => { const r = regions.get(k); if (r) r.text = v === r.name ? '' : v; });
        Object.keys(texts).forEach(k => delete texts[k]);
        fill();
        if (!json.ok) throw new Error(json.message || '');
        dirty = false;
        bar.dirty('darstellung', false);
        bar.dirty('grundkarte', false);
        if (status) status.textContent = json.message || tl('saved');
        return true;
      } catch (err) {
        saveBtn.disabled = false;
        if (status) status.textContent = err && err.message && err.message.length > 3 ? err.message : tl('error');
        return false;
      }
    };
    saveBtn.addEventListener('click', doSave);
    bar.add('darstellung', { save: doSave });
    bar.add('grundkarte', { save: doSave });
    // Schieberegler mit Zahlenfeld (Linienstärken in 0,2-px-Schritten): beide gleich halten, beim Ziehen live neu zeichnen
    const pxOf = v => Math.round(Number(v) * 2) / 10;
    lookPanel?.querySelectorAll('[data-gk-num-for]').forEach(num => {
      const range = document.getElementById(num.dataset.gkNumFor);
      if (!range) return;
      range.addEventListener('input', () => { num.value = String(pxOf(range.value)); mark(); draft(150); });
      num.addEventListener('change', () => {
        const n = Math.max(0, Math.min(30, Math.round(Number(String(num.value).replace(',', '.')) / 0.2)));
        range.value = String(n);
        num.value = String(pxOf(n));
        range.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    const linesSwitch = lookPanel?.querySelector('[data-gk-look-f="lines"]');
    const linesW = [...document.querySelectorAll('[data-gk-lines-w]')];
    const syncLines = () => { if (linesSwitch) linesW.forEach(x => { x.hidden = !linesSwitch.checked; }); };
    linesSwitch?.addEventListener('change', syncLines);
    syncLines();
    // Farbe der Flächen ohne Gebiet nur, wenn solche Flächen gezeigt werden
    const restC = document.querySelector('[data-gk-rest-c]');
    const syncRest = () => { if (restC) restC.hidden = document.querySelector('[data-gk-look-f="restmode"]:checked')?.value === 'none'; };
    lookPanel?.addEventListener('change', e => { if (e.target.matches('[data-gk-look-f="restmode"]')) syncRest(); });
    syncRest();
    // Grundkarte und Linien: Auswahl (Auto, Kitfarbe, eigene Farbe) → versteckte Felder {teil}_c und {teil}_d
    document.querySelectorAll('[data-gk-base] [data-gk-bc]').forEach(bc => {
      const [hc, hd] = bc.querySelectorAll('input[type=hidden]');
      const own = bc.querySelector('[data-gk-bc-own]'), c = bc.querySelector('[data-gk-bc-c]'), dk = bc.querySelector('[data-gk-bc-d]'), auto = bc.querySelector('[data-gk-bc-auto]');
      const sync = () => {
        const v = bc.querySelector('input[type=radio]:checked')?.value || '';
        own.hidden = v !== 'own';
        dk.disabled = auto.checked;
        hc.value = v === 'own' ? c.value : v;
        hd.value = v === 'own' && !auto.checked ? dk.value : '';
        dirty = true;
        bar.dirty('grundkarte', true);
        draft(120);
      };
      bc.addEventListener('input', sync);
      bc.addEventListener('change', sync);
    });
    lookPanel?.addEventListener('change', e => {
      if (!e.target.closest('[data-gk-look-f]')) return;
      mark();
      draft(0);
      inherit();
    });
    // „Effekt zeigen“: ein Gebiet kurz anheben bzw. hervorheben wie beim Überfahren (Skript der Website)
    document.querySelector('[data-gk-hover-demo]')?.addEventListener('click', () => {
      const a = box.querySelector('.gk-area[data-gk-pole]') || box.querySelector('.gk-area');
      if (!a) return;
      const path = a.querySelector('path');
      path?.dispatchEvent(new PointerEvent('pointerover', { bubbles: true, pointerType: 'mouse' }));
      a.classList.add('is-demo');
      setTimeout(() => { path?.dispatchEvent(new PointerEvent('pointerout', { bubbles: true, pointerType: 'mouse', relatedTarget: document.body })); a.classList.remove('is-demo'); }, 1600);
    });
    document.addEventListener('gk:assign-saved', () => draft(0));
    // beim Wechsel nach „Aussehen“ mit offenen Farben bzw. Zuordnung: neu zeichnen, damit die Karte dem Stand der anderen Reiter folgt
    document.addEventListener('gk:tab', e => { if ((e.detail === 'darstellung' && paintDraft()) || e.detail === 'test' || (e.detail === 'farben' && baseOpen())) draft(0); });
    document.addEventListener('gk:base', () => draft(0));
    // Live-Test: Karte wie auf der Website (Klick-Verhalten, Breite), Links nur anzeigen
    const testBox = document.querySelector('[data-gk-testbox]');
    const testStage = document.querySelector('[data-gk-tstage]');
    const testNote = document.querySelector('[data-gk-tnote]');
    const testOpen = () => !!testBox && !document.querySelector('[data-gk-panel="test"]')?.hidden;
    let testAction = 'link';
    document.querySelectorAll('[data-gk-ta]').forEach(bt => bt.addEventListener('click', () => {
      testAction = bt.dataset.gkTa;
      document.querySelectorAll('[data-gk-ta]').forEach(x => x.setAttribute('aria-pressed', String(x === bt)));
      draft(0);
    }));
    document.querySelectorAll('[data-gk-tw]').forEach(bt => bt.addEventListener('click', () => {
      document.querySelectorAll('[data-gk-tw]').forEach(x => x.setAttribute('aria-pressed', String(x === bt)));
      if (testStage) testStage.style.maxWidth = bt.dataset.gkTw === 'full' ? '' : bt.dataset.gkTw + 'px';
    }));
    testBox?.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || a.hasAttribute('data-gk-info') || a.closest('[data-gk-pop]') && a.matches('[data-gk-close]')) return;
      const href = a.getAttribute('href') || '';
      if (href.startsWith('#')) return;   // Sprung zur Liste / Info-Fenster
      e.preventDefault();
      if (testNote) testNote.textContent = href ? tl('linkTo', { url: href }) : tl('noLink');
    });
    if (testOpen()) draft(0);   // Seite direkt mit #test geöffnet
    // Ansicht: Namen verschieben (Bearbeiten) oder wie auf der Website (mit Hover)
    const modes = [...document.querySelectorAll('[data-gk-mode]')];
    modes.forEach(m => m.addEventListener('click', () => {
      const siteMode = m.dataset.gkMode === 'site';
      modes.forEach(x => x.setAttribute('aria-pressed', String(x === m)));
      box.hidden = siteMode;
      if (site) site.hidden = !siteMode;
      document.querySelectorAll('[data-gk-mode-help]').forEach(h => { h.hidden = h.dataset.gkModeHelp !== m.dataset.gkMode; });
    }));
    window.addEventListener('beforeunload', e => { if (dirty && !bar.on) { e.preventDefault(); e.returnValue = tl('leave'); } });
    // Darstellung gespeichert: Karte mit dem eigenen Entwurf (Lage, Texte) und der neuen Darstellung neu zeichnen
    document.addEventListener('gk:look-saved', () => draft(0));
    fill();
  }

  // ---------------------------------------------------------------- Darstellung
  // seit 0.10.0 Teil des Reiters „Aussehen“ – der Beschriftungs-Editor zeichnet und speichert alles gemeinsam
  function lookEditor() {}
})();
