<?php
/**
 * TP02 - Partie E : Content Security Policy (CSP)
 * Activites 16, 17, 18
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE E : CONTENT SECURITY POLICY)
 * ============================================================================
 *
 * Question Q24 : Quel est le role de CSP ?
 * Reponse Q24 : Content Security Policy (CSP) est un mecanisme de securite HTTP
 *               permettant aux developpeurs de restreindre les sources de contenu
 *               (scripts, images, feuilles de style, medias) que le navigateur est
 *               autorise a charger et executer, attenuant ainsi drastiquement les
 *               attaques XSS et l'exfiltration de donnees.
 *
 * Question Q25 : Quel script est bloque par script-src 'self' sans unsafe-inline ?
 * Reponse Q25 : Le script inline (<script>...</script> ou handlers d'evenements
 *               inline comme onclick="..."). Sans directive unsafe-inline, nonce
 *               ou hash, le moteur du navigateur refuse categoriquement son execution.
 *
 * Question Q26 : Pourquoi le script externe local fonctionne-t-il ?
 * Reponse Q26 : Parce que son URL (/csp.js) provient de la meme origine que le document
 *               hote (schema, hote, port identiques), satisfaisant la directive 'self'.
 *
 * Question Q27 : Pourquoi l'image externe est-elle bloquee par img-src 'self' ?
 * Reponse Q27 : Parce qu'elle est hebergee sur un domaine externe (https://placehold.co).
 *               La directive img-src 'self' interdit tout chargement d'image dont
 *               l'origine differe de celle du serveur local.
 *
 * Question Q28 : A quoi sert Content-Security-Policy-Report-Only ?
 * Reponse Q28 : Il permet de surveiller, debugger et tester une politique CSP sans
 *               bloquer aucune ressource. Les violations sont uniquement signalees
 *               dans la console du navigateur ou envoyees a une URL de reporting
 *               (via report-to ou report-uri), evitant ainsi les ruptures de service.
 *
 * Question Q29 : CSP remplace-t-elle l'echappement des sorties et la validation
 *                cote serveur ?
 * Reponse Q29 : NON, ABSOLUMENT PAS. CSP constitue une couche de defense en profondeur
 *               (deuxieme ligne de defense). L'assainissement et la validation des entrees,
 *               ainsi que l'echappement contextuel des donnees affichees (ex: htmlspecialchars),
 *               demeurent la premiere ligne de securite obligatoire pour eviter la
 *               creation meme de failles.
 * ============================================================================
 */

$mode = $_GET["mode"] ?? "enforce";

// Activite 17 : Configuration dynamique des modes CSP
if ($mode === "enforce") {
    // Mode Politique Stricte Active : bloque les violations
    header(
        "Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self'; " .
        "style-src 'self' 'unsafe-inline'; " .
        "img-src 'self'"
    );
} elseif ($mode === "report_only") {
    // Mode Rapport Seul : signale les violations dans la console sans bloquer
    header(
        "Content-Security-Policy-Report-Only: " .
        "default-src 'self'; " .
        "script-src 'self'; " .
        "style-src 'self' 'unsafe-inline'; " .
        "img-src 'self'"
    );
} elseif ($mode === "none") {
    // Aucun en-tete CSP emis
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Partie E : Content Security Policy</title>
    <link rel="stylesheet" href="assets/tp2-style.css">
</head>
<body>

    <header class="app-header">
        <div class="header-branding">
            <a href="tp2.php" class="logo-box">
                <span class="logo-mark">TP02</span>
                <span class="logo-text">WEB SECURITY LAB</span>
                <span class="logo-sub">Site A : Port 8080</span>
            </a>
        </div>
        <nav class="header-nav">
            <a href="tp2.php" class="nav-link">Dashboard TP2</a>
            <a href="cookie.php" class="nav-link">Cookies</a>
            <a href="cookie-httponly.php" class="nav-link">HttpOnly</a>
            <a href="login.php" class="nav-link">Sessions</a>
            <a href="csp.php" class="nav-link active">CSP</a>
        </nav>
        <div class="header-meta">
            <div class="target-badge">
                <span class="status-dot"></span>
                <span>Mode : <?= htmlspecialchars(strtoupper($mode)) ?></span>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="grid-layout">

            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-header">Partie E : CSP</div>
                <ul class="sidebar-menu">
                    <li class="sidebar-item">
                        <a href="csp.php?mode=none" class="sidebar-link <?= $mode === 'none' ? 'active' : '' ?>">
                            <span>1. Sans CSP (mode=none)</span>
                            <span class="badge badge-dark">Inactif</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="csp.php?mode=report_only" class="sidebar-link <?= $mode === 'report_only' ? 'active' : '' ?>">
                            <span>2. Report-Only</span>
                            <span class="badge badge-orange">Surveillance</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="csp.php?mode=enforce" class="sidebar-link <?= $mode === 'enforce' ? 'active' : '' ?>">
                            <span>3. Politique Stricte (Enforce)</span>
                            <span class="badge badge-red">Blocage</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="cookie.php" class="sidebar-link">
                            <span>4. Cookies HTTP</span>
                            <span class="badge badge-dark">Partie A</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="login.php" class="sidebar-link">
                            <span>5. Sessions PHP</span>
                            <span class="badge badge-dark">Partie B</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="http://127.0.0.1:8081" target="_blank" class="sidebar-link">
                            <span>6. Site B : SOP & CORS</span>
                            <span class="badge badge-green">Parties C-D</span>
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Main Content -->
            <main class="main-content">

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">
                            Laboratoire d'Evaluation Content Security Policy
                        </span>
                        <span class="badge badge-dark">DEFENSE-IN-DEPTH</span>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom: 12px; color: var(--text-secondary);">
                            La politique CSP permet d'indiquer au navigateur les sources de confiance autorisees pour chaque type de ressource (scripts, images, styles, medias).
                        </p>

                        <!-- Mode Switch Buttons -->
                        <div class="btn-group">
                            <a href="csp.php?mode=none" class="btn <?= $mode === 'none' ? 'btn-primary' : 'btn-outline' ?>">
                                1. Sans CSP (Tout autorise)
                            </a>
                            <a href="csp.php?mode=report_only" class="btn <?= $mode === 'report_only' ? 'btn-primary' : 'btn-outline' ?>">
                                2. CSP Report-Only (Signalement sans blocage)
                            </a>
                            <a href="csp.php?mode=enforce" class="btn <?= $mode === 'enforce' ? 'btn-danger' : 'btn-outline' ?>">
                                3. CSP Enforce (Blocage strict)
                            </a>
                        </div>

                        <!-- Active Header Inspector -->
                        <div class="inspector-panel" style="margin-top: 14px;">
                            <div class="inspector-row">
                                <span class="inspector-key">Mode actif :</span>
                                <span class="inspector-value <?= $mode === 'enforce' ? 'danger' : ($mode === 'report_only' ? 'warning' : 'success') ?>">
                                    <?= strtoupper($mode) ?>
                                </span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">En-tete HTTP emis :</span>
                                <span class="inspector-value">
                                    <?php if ($mode === "enforce"): ?>
                                        Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self'
                                    <?php elseif ($mode === "report_only"): ?>
                                        Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self'
                                    <?php else: ?>
                                        [AUCUN EN-TETE CSP EMIS]
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <!-- 3 Test Cases Grid -->
                        <table class="table-data" style="margin-top: 16px;">
                            <thead>
                                <tr>
                                    <th>Ressource Testee</th>
                                    <th>Directive Appliquee</th>
                                    <th>Comportement Attendu (Enforce)</th>
                                    <th>Statut Actuel Observe</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <strong>1. Script Inline</strong><br>
                                        <code class="qa-code">&lt;script&gt;alert(...)&lt;/script&gt;</code>
                                    </td>
                                    <td><code class="qa-code">script-src 'self'</code></td>
                                    <td><span class="badge badge-red">BLOQUE (Refus inline sans unsafe-inline)</span></td>
                                    <td id="status-inline">Verification en cours...</td>
                                </tr>
                                <tr>
                                    <td>
                                        <strong>2. Script Externe Local</strong><br>
                                        <code class="qa-code">&lt;script src="csp.js"&gt;</code>
                                    </td>
                                    <td><code class="qa-code">script-src 'self'</code></td>
                                    <td><span class="badge badge-green">EXECUTE (Meme origine 'self')</span></td>
                                    <td id="status-external">Attente execution csp.js...</td>
                                </tr>
                                <tr>
                                    <td>
                                        <strong>3. Image Distante Externe</strong><br>
                                        <code class="qa-code">https://placehold.co/240x140/png</code>
                                    </td>
                                    <td><code class="qa-code">img-src 'self'</code></td>
                                    <td><span class="badge badge-red">BLOQUEE (Origine externe interdite)</span></td>
                                    <td id="status-image">Verification chargement...</td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Live Element Preview Container -->
                        <div style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="card" style="margin: 0;">
                                <div class="card-header">
                                    <span class="card-title">Zone Script Externe Local (csp.js)</span>
                                </div>
                                <div class="card-body">
                                    <p id="external-result" class="badge badge-dark" style="font-size: 12px; padding: 6px 10px;">
                                        Attente du script csp.js...
                                    </p>
                                </div>
                            </div>
                            <div class="card" style="margin: 0;">
                                <div class="card-header">
                                    <span class="card-title">Zone Image Externe Distante</span>
                                </div>
                                <div class="card-body" style="text-align: center;">
                                    <img
                                        id="test-ext-img"
                                        src="https://placehold.co/240x140/png"
                                        alt="Image externe de test"
                                        style="max-width: 100%; border-radius: 4px; border: 1px solid var(--border-light);"
                                        onload="onImageLoaded()"
                                        onerror="onImageBlocked()"
                                    >
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        Ouvrez la console de votre navigateur (F12) pour observer les violations rouges en mode <code class="qa-code">enforce</code> et les avertissements jaunes de rapport en mode <code class="qa-code">report_only</code>.
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- 1. Script inline : Activite 16 (Bloque sous enforce avec script-src 'self') -->
    <script>
        // Ce script inline s'executera si mode=none ou mode=report_only.
        // Sous mode=enforce, il est bloque net par le navigateur !
        window.__inlineExecuted = true;
        console.log("[TEST CSP] Script inline execute !");
    </script>

    <!-- 2. Script externe local : Activite 16 (Autorise sous 'self') -->
    <script src="csp.js"></script>

    <!-- Script de verification pour le tableau de statut -->
    <script>
        window.addEventListener("DOMContentLoaded", function() {
            const inlineCell = document.getElementById("status-inline");
            if (window.__inlineExecuted) {
                inlineCell.innerHTML = '<span class="badge badge-orange">EXECUTE (Non bloque par CSP)</span>';
            } else {
                inlineCell.innerHTML = '<span class="badge badge-red">BLOQUE PAR CSP (script-src)</span>';
            }
        });

        function onImageLoaded() {
            document.getElementById("status-image").innerHTML = '<span class="badge badge-orange">CHARGEE (Non bloquee)</span>';
        }

        function onImageBlocked() {
            document.getElementById("status-image").innerHTML = '<span class="badge badge-red">BLOQUEE PAR CSP (img-src)</span>';
        }
    </script>
</body>
</html>
