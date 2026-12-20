<?php
// includes/chatbot_widget.php — Stage A : Espace Chatbot Hospitalier complet (connecté à actions/chat_api.php)
?>
<div class="kardia-chat-root no-print" id="kardiaChatRoot" data-csrf="<?= e(csrf_token()) ?>" data-endpoint="actions/chat_api.php">
  <button type="button" class="kardia-chat-fab" id="kardiaChatToggle"
          aria-expanded="false" aria-controls="kardiaChatPanel"
          aria-label="Ouvrir l'assistant KARDIà"
          onclick="KARDIA_CHAT.toggle()">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    <span class="fab-label">Assistant KARDIà</span>
  </button>

  <section class="kardia-chat-panel" id="kardiaChatPanel" role="dialog" aria-label="Assistant KARDIà - CENTRE HOSPITALIER" hidden>
    <header class="kardia-chat-header">
      <div>
        <div class="chat-title">Assistant <?= e(HOSPITAL_SHORT) ?></div>
        <div class="chat-sub"><?= e(HOSPITAL_NAME) ?> &bull; Aide &amp; Orientation</div>
      </div>
      <div class="chat-head-actions">
        <button type="button" class="chat-icon-btn" onclick="KARDIA_CHAT.clear()" title="Nouvelle conversation" aria-label="Nouvelle conversation">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
        </button>
        <button type="button" class="chat-icon-btn" onclick="KARDIA_CHAT.toggle(false)" title="Fermer" aria-label="Fermer l'assistant">&times;</button>
      </div>
    </header>

    <div class="chat-disclaimer">
      <strong>Information :</strong> Cet assistant ne pose aucun diagnostic médical et ne remplace pas un médecin. En cas d'urgence vitale, appelez le <strong><?= e(HOSPITAL_PHONE) ?></strong> ou le <strong>141</strong>.
    </div>

    <div class="kardia-chat-messages" id="kardiaChatMessages" aria-live="polite">
      <div class="chat-welcome" id="kardiaChatWelcome">
        <p><strong>Bonjour !</strong> Comment puis-je vous aider sur le portail de <strong><?= e(HOSPITAL_NAME) ?></strong> ?</p>
        <div class="chat-suggestions">
          <button type="button" class="chat-chip" onclick="KARDIA_CHAT.sendQuick('Comment prendre un rendez-vous en ligne ?')">Prendre rendez-vous</button>
          <button type="button" class="chat-chip" onclick="KARDIA_CHAT.sendQuick('Quelles spécialités médicales sont disponibles ?')">Nos spécialités</button>
          <button type="button" class="chat-chip" onclick="KARDIA_CHAT.sendQuick('Comment téléverser mes analyses ou radios ?')">Déposer un document</button>
          <button type="button" class="chat-chip" onclick="KARDIA_CHAT.sendQuick('Quel est le statut de mon rendez-vous ?')">Statut de mon RDV</button>
        </div>
      </div>
    </div>

    <div class="chat-typing" id="kardiaChatTyping" hidden>
      <span></span><span></span><span></span> L'assistant rédige une réponse...
    </div>

    <form class="kardia-chat-input-bar" id="kardiaChatForm" onsubmit="return KARDIA_CHAT.submit(event)">
      <input type="text" id="kardiaChatInput" placeholder="Posez votre question..." maxlength="1000" autocomplete="off" aria-label="Votre message">
      <button type="submit" class="btn btn-primary btn-sm" id="kardiaChatSendBtn">Envoyer</button>
    </form>
  </section>
</div>
