/* assets/js/hms.js — KARDIà - CENTRE HOSPITALIER
   1. Persistent WCAG Accessibility & 4-Color Dark Theme Manager (+ Chart.js theme sync)
   2. Guided 4-Step Appointment Wizard + Real-Time Doctor Slot Availability
   3. Drag-and-Drop Medical Document Multi-Uploader with Previews & Categories
   4. Floating Gemini Hospital Chatbot Controller (Stage A + Stage B API)
   5. Public Directory, Table Filters, Printable Clinical Docs & Invoices
*/

/* =========================================================
   1. PERSISTENT ACCESSIBILITY & DARK THEME MANAGER (WCAG)
   ========================================================= */
window.HMS_A11Y = (function () {
  const STORAGE_KEY = 'hms_a11y_v2';
  const DEFAULTS = {
    theme: 'light',
    fontPx: 16,
    contrast: false,
    readable: false,
    dyslexia: false,
    links: false,
    headings: false,
    grayscale: false,
    reduceMotion: false,
    focusRing: false,
  };

  let state = loadState();

  function loadState() {
    try { return Object.assign({}, DEFAULTS, JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}')); }
    catch (_) { return Object.assign({}, DEFAULTS); }
  }
  function saveState() {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (_) {}
  }
  function announce(msg) {
    const live = document.getElementById('a11yLiveRegion');
    if (live) { live.textContent = ''; setTimeout(() => { live.textContent = msg; }, 30); }
  }

  function syncChartTheme() {
    if (!window.Chart) return;
    const isDark = state.theme === 'dark';
    Chart.defaults.color = isDark ? '#F1E3C2' : '#5B6E85';
    Chart.defaults.borderColor = isDark ? 'rgba(241,227,194,0.16)' : 'rgba(18,52,90,0.10)';
    Object.values(Chart.instances || {}).forEach(ch => { try { ch.update(); } catch (_) {} });
  }

  function apply() {
    const root = document.documentElement;
    const body = document.body;

    if (state.theme === 'dark') root.setAttribute('data-theme', 'dark');
    else root.removeAttribute('data-theme');

    const themeBtn = document.getElementById('btnThemeToggle');
    const themeLbl = document.getElementById('themeToggleLabel');
    if (themeBtn) themeBtn.setAttribute('aria-pressed', state.theme === 'dark' ? 'true' : 'false');
    if (themeLbl) themeLbl.textContent = state.theme === 'dark' ? 'Mode Clair' : 'Mode Sombre';

    state.fontPx = Math.min(22, Math.max(13, Number(state.fontPx) || 16));
    root.style.setProperty('--base-font', state.fontPx + 'px');
    const pct = document.getElementById('a11yFontPct');
    if (pct) pct.textContent = Math.round((state.fontPx / 16) * 100) + '%';

    root.classList.toggle('a11y-grayscale', !!state.grayscale);

    if (body) {
      body.classList.toggle('high-contrast', !!state.contrast);
      body.classList.toggle('a11y-readable', !!state.readable);
      body.classList.toggle('a11y-dyslexia', !!state.dyslexia);
      body.classList.toggle('a11y-highlight-links', !!state.links);
      body.classList.toggle('a11y-highlight-headings', !!state.headings);
      body.classList.toggle('a11y-reduce-motion', !!state.reduceMotion);
      body.classList.toggle('a11y-focus-ring', !!state.focusRing);
    }

    let activeCount = (state.fontPx !== 16 ? 1 : 0);
    ['contrast', 'readable', 'dyslexia', 'links', 'headings', 'grayscale', 'reduceMotion', 'focusRing'].forEach(k => {
      if (state[k]) activeCount++;
      const btn = document.querySelector(`[data-a11y-key="${k}"]`);
      if (btn) btn.setAttribute('aria-pressed', state[k] ? 'true' : 'false');
    });

    const badge = document.getElementById('a11yActiveCount');
    if (badge) { badge.textContent = String(activeCount); badge.hidden = activeCount === 0; }
    syncChartTheme();
  }

  function toggleTheme() {
    state.theme = (state.theme === 'dark') ? 'light' : 'dark';
    saveState(); apply();
    announce(state.theme === 'dark' ? 'Thème sombre activé.' : 'Thème clair activé.');
  }
  function adjustFont(delta) {
    state.fontPx = Math.min(22, Math.max(13, state.fontPx + delta));
    saveState(); apply();
    announce(`Taille du texte réglée à ${Math.round((state.fontPx / 16) * 100)} pour cent.`);
  }
  function resetFont() {
    state.fontPx = 16; saveState(); apply();
    announce('Taille du texte réinitialisée.');
  }
  function toggleOption(key) {
    if (!(key in DEFAULTS)) return;
    state[key] = !state[key]; saveState(); apply();
    announce(`Option ${key} ${state[key] ? 'activée' : 'désactivée'}.`);
  }
  function resetAll() {
    const keepTheme = state.theme;
    state = Object.assign({}, DEFAULTS, { theme: keepTheme });
    saveState(); apply();
    announce('Tous les paramètres d’accessibilité ont été réinitialisés.');
  }
  function toggleDrawer(forceOpen) {
    const panel = document.getElementById('a11yDrawerPanel');
    const btn   = document.getElementById('btnA11yDrawer');
    if (!panel || !btn) return;
    const willOpen = (typeof forceOpen === 'boolean') ? forceOpen : panel.hidden;
    panel.hidden = !willOpen;
    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (willOpen) panel.querySelector('button')?.focus();
  }

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      const panel = document.getElementById('a11yDrawerPanel');
      if (panel && !panel.hidden) { toggleDrawer(false); document.getElementById('btnA11yDrawer')?.focus(); }
    }
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply);
  else apply();

  return { toggleTheme, adjustFont, resetFont, toggleOption, resetAll, toggleDrawer, isReducedMotion: () => !!state.reduceMotion };
})();

window.adjustFont = d => window.HMS_A11Y.adjustFont(d);
window.toggleContrast = () => window.HMS_A11Y.toggleOption('contrast');

/* =========================================================
   2. 3D TILT CARDS + SCROLL REVEAL
   ========================================================= */
document.querySelectorAll('.tilt-card').forEach(card => {
  card.addEventListener('mousemove', e => {
    if (window.HMS_A11Y.isReducedMotion()) return;
    const r = card.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
    card.style.transform = `perspective(900px) rotateX(${((y / r.height) - 0.5) * -6}deg) rotateY(${((x / r.width) - 0.5) * 6}deg) translateY(-2px)`;
    card.style.setProperty('--mx', `${(x / r.width) * 100}%`);
    card.style.setProperty('--my', `${(y / r.height) * 100}%`);
  });
  card.addEventListener('mouseleave', () => { card.style.transform = ''; });
});

const obs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
}, { threshold: 0.08 });
document.querySelectorAll('.reveal').forEach(el => obs.observe(el));

/* =========================================================
   3. GUIDED 4-STEP APPOINTMENT WIZARD & LIVE SLOT LOADER
   ========================================================= */
window.KARDIA_WIZ = (function () {
  let step = 1;
  function go(n) {
    if (n < 1 || n > 4) return;
    // Validation rapide des champs requis avant d'avancer
    if (n > step) {
      const curPane = document.querySelector(`.wiz-pane[data-pane="${step}"]`);
      if (curPane) {
        const reqs = curPane.querySelectorAll('[required]');
        for (const el of reqs) {
          if (!el.checkValidity()) { el.reportValidity(); return; }
        }
      }
    }
    step = n;
    document.querySelectorAll('.wiz-pane').forEach(p => p.classList.toggle('active', Number(p.dataset.pane) === step));
    document.querySelectorAll('.wiz-step').forEach(b => b.classList.toggle('active', Number(b.dataset.step) === step));
  }
  return { go, next: () => go(step + 1), prev: () => go(step - 1) };
})();

window.KARDIA_SLOTS = (function () {
  function filterDoctorsBySpec() {
    const spec = document.getElementById('filter_spec_booking')?.value || '';
    const docSel = document.getElementById('id_medecin');
    if (!docSel) return;
    Array.from(docSel.options).forEach(opt => {
      if (!opt.value) return;
      opt.hidden = (spec !== '' && opt.dataset.spec !== spec);
    });
    if (docSel.selectedOptions[0]?.hidden) docSel.value = '';
    load();
  }

  async function load() {
    const docId = document.getElementById('id_medecin')?.value || '';
    const date  = document.getElementById('preferred_date')?.value || '';
    const timeSel = document.getElementById('preferred_time');
    const hint    = document.getElementById('slotStatusHint');
    if (!timeSel) return;

    if (!docId || !date) {
      timeSel.innerHTML = '<option value="">-- Choisissez médecin &amp; date --</option>';
      return;
    }
    timeSel.innerHTML = '<option value="">Chargement des créneaux...</option>';
    try {
      const res = await fetch(`actions/api_slots.php?id_medecin=${encodeURIComponent(docId)}&date=${encodeURIComponent(date)}`);
      const data = await res.json();
      if (data.slots && data.slots.length > 0) {
        timeSel.innerHTML = '<option value="">-- Choisir un horaire --</option>' +
          data.slots.map(s => `<option value="${s.time}">${s.time}</option>`).join('');
      } else {
        timeSel.innerHTML = '<option value="">Aucun créneau disponible</option>';
      }
      if (hint) hint.textContent = data.message || '';
    } catch (_) {
      timeSel.innerHTML = '<option value="">Erreur de chargement</option>';
    }
    window.updateLivePass?.();
  }

  return { filterDoctorsBySpec, load };
})();

/* =========================================================
   4. DRAG & DROP MEDICAL DOCUMENT MULTI-UPLOADER
   ========================================================= */
(function initMedicalDropzone() {
  const zone  = document.getElementById('bookingDropzone');
  const input = document.getElementById('bookingFilesInput');
  const list  = document.getElementById('bookingFileList');
  if (!zone || !input || !list) return;

  const categories = JSON.parse(list.dataset.categories || '["Autre document médical"]');
  let filesArr = [];

  function syncInputFiles() {
    const dt = new DataTransfer();
    filesArr.forEach(f => dt.items.add(f));
    input.files = dt.files;
    const passDocs = document.getElementById('passDocs');
    if (passDocs) passDocs.textContent = filesArr.length ? `${filesArr.length} document(s) prêt(s)` : 'Aucun document';
  }

  function render() {
    list.innerHTML = '';
    filesArr.forEach((file, idx) => {
      const row = document.createElement('div');
      row.className = 'upload-file-item';

      const thumb = document.createElement('div');
      thumb.className = 'upload-thumb';
      if (file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        thumb.appendChild(img);
      } else {
        thumb.textContent = (file.name.split('.').pop() || 'DOC').toUpperCase();
      }

      const meta = document.createElement('div');
      meta.innerHTML = `<strong style="font-size:0.84rem; word-break:break-all;">${escapeHtml(file.name)}</strong><div class="cell-sub">${(file.size / 1024).toFixed(1)} Ko</div>`;

      const sel = document.createElement('select');
      sel.name = 'doc_categories[]';
      sel.style.fontSize = '0.78rem';
      sel.style.padding = '0.35rem 0.5rem';
      categories.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c; opt.textContent = c;
        sel.appendChild(opt);
      });

      const rm = document.createElement('button');
      rm.type = 'button';
      rm.className = 'btn btn-sm btn-danger-soft';
      rm.textContent = 'Retirer';
      rm.onclick = () => { filesArr.splice(idx, 1); syncInputFiles(); render(); };

      row.append(thumb, meta, sel, rm);
      list.appendChild(row);
    });
  }

  function addFiles(newFiles) {
    for (const f of newFiles) {
      if (filesArr.length >= 8) break;
      if (f.size > 10 * 1024 * 1024) { alert(`Le fichier "${f.name}" dépasse la limite de 10 Mo.`); continue; }
      filesArr.push(f);
    }
    syncInputFiles();
    render();
  }

  zone.addEventListener('click', () => input.click());
  zone.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('drag-over'); addFiles(e.dataTransfer.files); });
  input.addEventListener('change', () => addFiles(input.files));
})();

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, s => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[s]));
}

/* =========================================================
   5. FLOATING GEMINI HOSPITAL CHATBOT (Stage A + Stage B)
   ========================================================= */
window.KARDIA_CHAT = (function () {
  const SESS_KEY = 'kardia_chat_history_v2';
  let history = [];
  try { history = JSON.parse(sessionStorage.getItem(SESS_KEY) || '[]'); } catch (_) {}

  function save() { try { sessionStorage.setItem(SESS_KEY, JSON.stringify(history.slice(-14))); } catch (_) {} }

  function renderHistory() {
    const box = document.getElementById('kardiaChatMessages');
    const welcome = document.getElementById('kardiaChatWelcome');
    if (!box) return;
    box.querySelectorAll('.chat-bubble').forEach(b => b.remove());
    if (welcome) welcome.hidden = history.length > 0;
    history.forEach(m => {
      const div = document.createElement('div');
      div.className = 'chat-bubble ' + (m.role === 'user' ? 'user' : (m.safety ? 'bot safety' : 'bot'));
      div.textContent = m.text;
      box.appendChild(div);
    });
    box.scrollTop = box.scrollHeight;
  }

  function toggle(forceOpen) {
    const panel = document.getElementById('kardiaChatPanel');
    const btn   = document.getElementById('kardiaChatToggle');
    if (!panel || !btn) return;
    const open = (typeof forceOpen === 'boolean') ? forceOpen : panel.hidden;
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { renderHistory(); document.getElementById('kardiaChatInput')?.focus(); }
  }

  function clear() {
    history = [];
    save();
    renderHistory();
  }

  async function sendMessage(text) {
    const root   = document.getElementById('kardiaChatRoot');
    const typing = document.getElementById('kardiaChatTyping');
    const sendBtn = document.getElementById('kardiaChatSendBtn');
    if (!root || !text.trim()) return;

    history.push({ role: 'user', text: text.trim() });
    save();
    renderHistory();

    if (typing) typing.hidden = false;
    if (sendBtn) sendBtn.disabled = true;

    try {
      const res = await fetch(root.dataset.endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': root.dataset.csrf || '',
        },
        body: JSON.stringify({
          message: text.trim(),
          history: history.slice(-7, -1).map(h => ({ role: h.role === 'user' ? 'user' : 'model', text: h.text })),
        }),
      });
      const data = await res.json();
      const reply = data.reply || data.error || 'Une erreur est survenue. Veuillez réessayer.';
      history.push({ role: 'bot', text: reply, safety: !!data.safety_alert });
    } catch (_) {
      history.push({ role: 'bot', text: 'Impossible de joindre le serveur pour le moment. Vérifiez votre connexion.' });
    } finally {
      if (typing) typing.hidden = true;
      if (sendBtn) sendBtn.disabled = false;
      save();
      renderHistory();
    }
  }

  function submit(e) {
    e.preventDefault();
    const inp = document.getElementById('kardiaChatInput');
    if (!inp || !inp.value.trim()) return false;
    const val = inp.value;
    inp.value = '';
    sendMessage(val);
    return false;
  }

  return { toggle, clear, submit, sendQuick: txt => sendMessage(txt) };
})();

/* =========================================================
   6. PUBLIC DIRECTORY, LIVE PASS & HMS MODALS
   ========================================================= */
let activeSpec = 'ALL';
window.filterBySpecialty = (spec, btn) => {
  activeSpec = spec;
  document.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  else {
    document.querySelectorAll('.pill-btn').forEach(b => { if (b.textContent.trim() === spec) b.classList.add('active'); });
    document.getElementById('medecins')?.scrollIntoView({ behavior: 'smooth' });
  }
  window.filterDirectory();
};
window.filterDirectory = () => {
  const q = (document.getElementById('globalSearch')?.value || '').toLowerCase().trim();
  document.querySelectorAll('#doctorGrid .doc-card').forEach(c => {
    const ok = (activeSpec === 'ALL' || c.dataset.spec === activeSpec) && (!q || c.dataset.name.includes(q));
    c.style.display = ok ? 'flex' : 'none';
  });
};
window.selectDoctor = id => {
  const sel = document.getElementById('id_medecin');
  if (sel) {
    sel.value = id;
    window.KARDIA_SLOTS?.load();
    window.updateLivePass();
  }
  document.getElementById('rendez-vous')?.scrollIntoView({ behavior: 'smooth' });
};
window.updateLivePass = () => {
  const g = id => document.getElementById(id);
  if (!g('passPatient')) return;
  const full = `${g('prenom')?.value?.trim() || ''} ${g('nom')?.value?.trim() || ''}`.trim();
  g('passPatient').textContent = full || 'Votre Nom Complet';
  const ds = g('id_medecin');
  g('passDoctor').textContent = (ds && ds.value) ? ds.options[ds.selectedIndex].text : 'Non sélectionné';
  const dt = g('preferred_date')?.value || '';
  const tm = g('preferred_time')?.value || '';
  g('passDate').textContent = (dt && tm) ? `${dt} à ${tm}` : (dt || 'À définir');
  const ins = g('type_assurance')?.value || '';
  g('passInsurance').textContent = ins ? `Prise en charge ${ins}` : 'Sans assurance';
  g('passMotif').textContent = g('motif')?.value?.trim() || 'Consultation médicale';
};

window.filterTable = (input, tableId) => {
  const q = input.value.toLowerCase().trim();
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
};

window.openInvoicePrint = data => {
  const modal = document.getElementById('invoiceModal');
  if (!modal) return;
  document.getElementById('invId').textContent = '#' + data.id;
  document.getElementById('invDate').textContent = data.date;
  document.getElementById('invPatient').textContent = data.patient;
  document.getElementById('invAssurance').textContent = data.assurance || 'Aucune';
  document.getElementById('invMode').textContent = data.mode;
  document.getElementById('invHosp').textContent = data.hosp ? `Hospitalisation #${data.hosp}` : 'Consultation / Acte ambulatoire';
  document.getElementById('invMontant').textContent = Number(data.montant).toFixed(2) + ' DH';
  document.getElementById('invStatut').textContent = data.statut;
  modal.classList.add('open');
};

window.openClinicalPrint = data => {
  const modal = document.getElementById('clinicalPrintModal');
  if (!modal) return;
  document.getElementById('cpType').textContent = data.type;
  document.getElementById('cpRef').textContent = data.ref;
  document.getElementById('cpDate').textContent = data.date;
  document.getElementById('cpPatient').textContent = data.patient;
  document.getElementById('cpDoctor').textContent = data.doctor;
  document.getElementById('cpMainLabel').textContent = data.mainLabel;
  document.getElementById('cpMainText').textContent = data.mainText;
  document.getElementById('cpSubLabel').textContent = data.subLabel;
  document.getElementById('cpSubText').textContent = data.subText;
  modal.classList.add('open');
};

window.closeModal = id => document.getElementById(id)?.classList.remove('open');

window.toggleClinicalLinkFields = (selectId, medWrapId, infWrapId) => {
  const sel = document.getElementById(selectId);
  const mw  = document.getElementById(medWrapId);
  const iw  = document.getElementById(infWrapId);
  if (!sel || !mw || !iw) return;
  mw.style.display = (sel.value === 'MEDECIN') ? 'block' : 'none';
  iw.style.display = (sel.value === 'INFIRMIER') ? 'block' : 'none';
};

window.copyOneTimeSecret = () => {
  const field = document.getElementById('oneTimeSecretField');
  if (!field) return;
  field.select();
  navigator.clipboard?.writeText(field.value);
  alert('Copié dans le presse-papiers. Transmettez-le de manière sécurisée ; il ne sera plus affiché après rechargement.');
};
