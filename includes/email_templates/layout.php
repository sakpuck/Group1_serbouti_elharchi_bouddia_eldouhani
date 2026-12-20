<?php
// includes/email_templates/layout.php — Gabarit HTML officiel KARDIà - CENTRE HOSPITALIER
function render_email_html(string $title, string $bodyHtml, ?string $ctaUrl = null, ?string $ctaLabel = null): string {
    $hosp = e(HOSPITAL_NAME);
    $addr = e(HOSPITAL_ADDRESS);
    $tel  = e(HOSPITAL_PHONE);
    $cta  = '';
    if ($ctaUrl && $ctaLabel) {
        $cta = '<div style="margin:24px 0;"><a href="' . e($ctaUrl) . '" style="display:inline-block;background:#12345A;color:#FFFFFF;text-decoration:none;padding:12px 24px;border-radius:999px;font-weight:700;font-size:14px;">' . e($ctaLabel) . '</a></div>';
    }
    return '<!DOCTYPE html><html lang="fr"><body style="margin:0;padding:24px;background:#F5F8FC;font-family:Segoe UI,Arial,sans-serif;color:#0F233C;">'
         . '<div style="max-width:620px;margin:0 auto;background:#FFFFFF;border:1px solid #DCE5F0;border-radius:18px;overflow:hidden;">'
         . '<div style="background:linear-gradient(135deg,#091B30,#12345A);color:#FFFFFF;padding:22px 28px;">'
         . '<div style="font-size:11px;letter-spacing:1.6px;color:#5EEAD4;font-weight:700;text-transform:uppercase;">Notification Officielle</div>'
         . '<div style="font-size:20px;font-weight:700;margin-top:4px;">' . $hosp . '</div>'
         . '</div>'
         . '<div style="padding:26px 28px;line-height:1.6;font-size:14px;">'
         . '<h2 style="margin:0 0 14px;color:#12345A;font-size:18px;">' . e($title) . '</h2>'
         . $bodyHtml . $cta
         . '<hr style="border:none;border-top:1px solid #E2E8F0;margin:24px 0 14px;">'
         . '<p style="font-size:12px;color:#5B6E85;margin:0;">' . $hosp . ' &bull; ' . $addr . '<br>Urgences &amp; Accueil 24h/24 : ' . $tel . '</p>'
         . '<p style="font-size:11px;color:#64748B;margin:8px 0 0;">Par mesure de confidentialité médicale, ce courriel ne contient aucun diagnostic détaillé ni pièce jointe médicale.</p>'
         . '</div></div></body></html>';
}
