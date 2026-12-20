const csrf = document.querySelector('meta[name="csrf"]')?.content;

function toast(msg, error = false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast show' + (error ? ' error' : '');
  setTimeout(() => t.classList.remove('show'), 2500);
}

// Changement de statut d'un rendez-vous (confirmer / annuler) sans recharger la page
document.querySelectorAll('.js-statut').forEach(btn => {
  btn.addEventListener('click', async () => {
    const row = btn.closest('tr');
    const statut = btn.dataset.statut;
    if (statut === 'annule' && !confirm('Annuler ce rendez-vous ?')) return;
    btn.disabled = true;
    try {
      const res = await fetch('api/rdv_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: row.dataset.id, statut, csrf })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.message);
      const badge = row.querySelector('.badge');
      badge.className = 'badge ' + data.statut;
      badge.textContent = data.label;
      row.querySelectorAll('.actions .js-statut, .actions a').forEach(el => {
        if (data.statut === 'annule' || el.dataset.statut === 'confirme') el.remove();
      });
      toast(data.message);
    } catch (e) {
      btn.disabled = false;
      toast(e.message || 'Erreur réseau', true);
    }
  });
});
