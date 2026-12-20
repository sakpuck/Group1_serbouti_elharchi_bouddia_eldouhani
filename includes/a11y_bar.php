<?php
// includes/a11y_bar.php — Barre d'accessibilité WCAG améliorée + Sélecteur de Thème Clair / Sombre
$a11yCompact = $a11yCompact ?? false;
?>
<a href="#main-content" class="skip-to-content">Aller directement au contenu principal</a>

<div class="a11y-toolbar-wrap <?= $a11yCompact ? 'a11y-compact' : '' ?>" role="region" aria-label="Barre d'accessibilité et d'affichage">
  <div class="a11y-bar-inner">
    <?php if (!$a11yCompact): ?>
      <div class="live-pill">
        <span class="pulse-dot" aria-hidden="true"></span>
        <span>Urgences &amp; Accueil 24h/24 &bull; <strong><?= e(HOSPITAL_PHONE) ?></strong></span>
      </div>
    <?php endif; ?>

    <div class="a11y-quick-group">
      <button type="button" class="a11y-pill" id="btnThemeToggle" onclick="HMS_A11Y.toggleTheme()" aria-pressed="false" title="Basculer entre le thème clair et le thème sombre">
        <svg class="a11y-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
        <span class="a11y-label" id="themeToggleLabel">Mode Sombre</span>
      </button>

      <div class="a11y-stepper" role="group" aria-label="Taille du texte">
        <button type="button" class="a11y-step-btn" onclick="HMS_A11Y.adjustFont(-1)" aria-label="Réduire la taille du texte" title="Réduire le texte">A-</button>
        <button type="button" class="a11y-step-btn a11y-step-reset" id="a11yFontPct" onclick="HMS_A11Y.resetFont()" aria-label="Réinitialiser la taille du texte" title="Taille par défaut (100%)">100%</button>
        <button type="button" class="a11y-step-btn" onclick="HMS_A11Y.adjustFont(1)" aria-label="Augmenter la taille du texte" title="Agrandir le texte">A+</button>
      </div>

      <button type="button" class="a11y-pill a11y-pill-accent" id="btnA11yDrawer"
              aria-expanded="false" aria-controls="a11yDrawerPanel"
              onclick="HMS_A11Y.toggleDrawer()">
        <svg class="a11y-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="12" cy="4.5" r="2"/>
          <path d="M5 8.5h14M12 8.5v5.5m0 0-3 6m3-6 3 6"/>
        </svg>
        <span class="a11y-label">Accessibilité</span>
        <span class="a11y-active-badge" id="a11yActiveCount" hidden>0</span>
      </button>
    </div>
  </div>

  <div id="a11yDrawerPanel" class="a11y-drawer" hidden>
    <div class="a11y-drawer-head">
      <div>
        <strong>Outils d’Accessibilité (WCAG)</strong>
        <span>Vos réglages d’affichage sont conservés automatiquement durant toute la navigation.</span>
      </div>
      <div style="display:flex; gap:0.5rem; align-items:center;">
        <button type="button" class="a11y-pill a11y-pill-reset" onclick="HMS_A11Y.resetAll()">
          <svg class="a11y-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
          <span>Tout réinitialiser</span>
        </button>
        <button type="button" class="a11y-close-btn" onclick="HMS_A11Y.toggleDrawer(false)" aria-label="Fermer le panneau d'accessibilité">&times;</button>
      </div>
    </div>

    <div class="a11y-grid" role="group" aria-label="Options d'accessibilité">
      <button type="button" class="a11y-tile" data-a11y-key="contrast" aria-pressed="false" onclick="HMS_A11Y.toggleOption('contrast')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18a9 9 0 0 0 0-18z" fill="currentColor"/></svg>
        <span>Contraste élevé</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="readable" aria-pressed="false" onclick="HMS_A11Y.toggleOption('readable')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
        <span>Lisibilité renforcée</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="dyslexia" aria-pressed="false" onclick="HMS_A11Y.toggleOption('dyslexia')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20 11 4h2l7 16M7.5 14h9"/></svg>
        <span>Police Dyslexie</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="links" aria-pressed="false" onclick="HMS_A11Y.toggleOption('links')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
        <span>Surligner les liens</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="headings" aria-pressed="false" onclick="HMS_A11Y.toggleOption('headings')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 4v16M18 4v16M6 12h12"/></svg>
        <span>Surligner les titres</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="grayscale" aria-pressed="false" onclick="HMS_A11Y.toggleOption('grayscale')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 3v18M15 3v18"/></svg>
        <span>Niveaux de gris</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="reduceMotion" aria-pressed="false" onclick="HMS_A11Y.toggleOption('reduceMotion')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/></svg>
        <span>Réduire animations</span>
      </button>
      <button type="button" class="a11y-tile" data-a11y-key="focusRing" aria-pressed="false" onclick="HMS_A11Y.toggleOption('focusRing')">
        <svg class="a11y-tile-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2" stroke-dasharray="3 2"/><circle cx="12" cy="12" r="3"/></svg>
        <span>Focus clavier renforcé</span>
      </button>
    </div>

    <div id="a11yLiveRegion" class="sr-only" aria-live="polite" aria-atomic="true"></div>
  </div>
</div>
