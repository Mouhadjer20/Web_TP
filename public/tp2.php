<?php
/**
 * TP02 :: Table des Matieres & Centre de Controle Pedagogique
 * Cookies, Sessions, SOP, CORS et CSP
 * Strict Rules : Zero Emojis ; Style Burp Suite / PortSwigger
 *
 * ============================================================================
 * INDEX EXHAUSTIF DES QUESTIONS THEORIQUES & REPONSES DU TP02 (PARTIES A A E)
 * ============================================================================
 *
 * ----------------------------------------------------------------------------
 * PARTIE A — COOKIES HTTP (Activites 1 a 4)
 * ----------------------------------------------------------------------------
 * Q1: Pourquoi la valeur mise par setcookie() n'apparait-elle pas immediatement dans $_COOKIE ?
 * R1: Le tableau $_COOKIE est peuple a partir de l'en-tete de requete "Cookie" envoye
 *     par le navigateur. setcookie() prepare un en-tete de reponse "Set-Cookie" destine
 *     au client. La valeur n'est donc lisible dans $_COOKIE qu'a la requete suivante.
 *
 * Q2: Quelle est la difference entre Set-Cookie et Cookie ?
 * R2: "Set-Cookie" est emis par le SERVEUR vers le navigateur avec directives et attributs.
 *     "Cookie" est emis par le NAVIGATEUR vers le serveur avec paires nom=valeur uniquement.
 *
 * Q3: Pourquoi une suppression exige-t-elle la meme portee ?
 * R3: Le navigateur identifie un cookie par le triplet (Nom, Domaine, Chemin). La suppression
 *     exige un Set-Cookie expire avec les memes attributs Path et Domain pour l'ecraser.
 *
 * Q4: HttpOnly empeche-t-il le navigateur d'envoyer le cookie ?
 * R4: NON. Le navigateur continue d'envoyer le cookie dans l'en-tete HTTP Cookie.
 *     HttpOnly bloque uniquement l'acces JavaScript (document.cookie).
 *
 * Q5: Quel est le role de Secure ?
 * R5: Transmettre le cookie exclusivement sur des liaisons chiffrees HTTPS (TLS).
 *
 * Q6: Quel est le role de SameSite ?
 * R6: Controler l'emission du cookie lors de requetes cross-site pour prevenir le CSRF
 *     (valeurs Strict, Lax, None).
 *
 * ----------------------------------------------------------------------------
 * PARTIE B — SESSIONS PHP (Activites 5 a 8)
 * ----------------------------------------------------------------------------
 * Q7: Que contient PHPSESSID ?
 * R7: Uniquement un identifiant unique aleatoire servant de clef d'indexation,
 *     aucune donnee personnelle ou metier.
 *
 * Q8: Ou resident les donnees de $_SESSION ?
 * R8: Sur le SERVEUR (memoire vive ou stockage temporaire du serveur).
 *
 * Q9: Pourquoi utiliser session_regenerate_id(true) apres la connexion ?
 * R9: Prevenir les attaques par Fixation de Session en renouvelant le jeton lors de
 *     l'elevation de privilege et en detruisant l'ancien identifiant.
 *
 * Q10: Quel risque existe en l'absence de HTTPS ?
 * R10: Interception en clair du jeton PHPSESSID par espionnage reseau (Man-in-the-Middle)
 *      et usurpation immediate de la session active (Session Hijacking).
 *
 * ----------------------------------------------------------------------------
 * PARTIE C — SAME-ORIGIN POLICY (Activites 9 a 11)
 * ----------------------------------------------------------------------------
 * Q11: Quels sont les trois elements qui definissent une origine ?
 * R11: Protocole (schema, ex: http), Hote (nom de domaine/IP) et Port (ex: 8080 vs 8081).
 *
 * Q12: Pourquoi les sites sur les ports 8080 et 8081 sont-ils d'origines differentes ?
 * R12: Leurs numeros de port sont differents (8080 != 8081).
 *
 * Q13: La SOP interdit-elle tout envoi de requete cross-origin ?
 * R13: NON. La requete simple est transmise et le serveur repond HTTP 200. La SOP
 *      interdit uniquement au script JavaScript de LIRE la reponse.
 *
 * Q14: Pourquoi JavaScript ne peut-il pas lire certaines reponses cross-origin ?
 * R14: Parce que le serveur n'a pas inclus l'en-tete Access-Control-Allow-Origin
 *      autorisant l'origine du script demandeur.
 *
 * ----------------------------------------------------------------------------
 * PARTIE D — CORS ET OPTIONS PREFLIGHT (Activites 12 a 15)
 * ----------------------------------------------------------------------------
 * Q15: Quel est le role de CORS ?
 * R15: Permettre au serveur d'assouplir selectivement la SOP en declarant quelles
 *      origines ont le droit de lire ses reponses.
 *
 * Q16: CORS protege-t-il l'API contre curl ou Postman ?
 * R16: NON. CORS est applique exclusivement par les navigateurs web conformes.
 *
 * Q17: Quel est le role de la requete OPTIONS ?
 * R17: Requete preflight emise automatiquement avant les requetes non-simples pour
 *      valider les methodes et en-tetes autorises.
 *
 * Q18: Pourquoi notre requete OPTIONS retourne-t-elle le code 204 ?
 * R18: 204 signifie "No Content". Le serveur confirme les autorisations sans corps HTTP.
 *
 * Q19: Que verifie le navigateur pendant le Preflight ?
 * R19: L'origine (Origin), la methode desiree et les en-tetes soumis par rapport aux
 *      autorisations renvoyees par le serveur.
 *
 * Q20: Quelle est la difference entre autorisation CORS et controle d'acces serveur ?
 * R20: CORS controle la permission de lecture dans le navigateur ; le controle d'acces
 *      serveur valide l'authentification et les droits metier pour agir sur la ressource.
 *
 * Q21: A quoi sert Access-Control-Allow-Origin: * ?
 * R21: Permettre l'acces en lecture a toute origine publique pour des donnees non confidentielles.
 *
 * Q22: Pourquoi ne pas utiliser Access-Control-Allow-Origin: * pour des donnees privees ?
 * R22: N'importe quel site tiers visite par l'utilisateur pourrait lire ces donnees privees.
 *
 * Q23: Pourquoi ne pas toujours utiliser Access-Control-Allow-Credentials: true ?
 * R23: Permet l'envoi de cookies sensibles. Si combine a une origine mal controlee,
 *      il entraine des fuites de donnees critiques.
 *
 * ----------------------------------------------------------------------------
 * PARTIE E — CONTENT SECURITY POLICY (Activites 16 a 18)
 * ----------------------------------------------------------------------------
 * Q24: Quel est le role de CSP ?
 * R24: Restreindre les sources d'execution et de chargement des ressources afin
 *      d'attenuer les attaques par injection (XSS) et les exfiltrations.
 *
 * Q25: Quel script est bloque par script-src 'self' sans unsafe-inline ?
 * R25: Le script inline (<script>...</script> ou gestionnaires d'evenements inline).
 *
 * Q26: Pourquoi le script externe local fonctionne-t-il ?
 * R26: Son URL (/csp.js) provient de la meme origine que le document hote ('self').
 *
 * Q27: Pourquoi l'image externe est-elle bloquee par img-src 'self' ?
 * R27: Elle provient d'une origine externe non listee dans la directive img-src.
 *
 * Q28: A quoi sert Content-Security-Policy-Report-Only ?
 * R28: Signaler les violations dans la console ou vers un endpoint de reporting sans
 *      bloquer les ressources.
 *
 * Q29: CSP remplace-t-elle l'echappement des sorties et la validation serveur ?
 * R29: NON. CSP est une couche de defense en profondeur ; la validation et l'echappement
 *      demeurent la premiere ligne de defense indispensable.
 * ============================================================================
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Table des Matieres & Centre de Controle</title>
    <link rel="stylesheet" href="assets/tp2-style.css">
</head>
<body>

    <header class="app-header">
        <div class="header-branding">
            <a href="tp2.php" class="logo-box">
                <span class="logo-mark">TP02</span>
                <span class="logo-text">WEB SECURITY LAB</span>
                <span class="logo-sub">Table des Matières & Cartographie Complète</span>
            </a>
        </div>
        <nav class="header-nav">
            <a href="tp2.php" class="nav-link active">Dashboard TP2</a>
            <a href="cookie.php" class="nav-link">Cookies</a>
            <a href="cookie-httponly.php" class="nav-link">HttpOnly</a>
            <a href="login.php" class="nav-link">Sessions</a>
            <a href="csp.php" class="nav-link">CSP</a>
        </nav>
        <div class="header-meta">
            <div class="target-badge">
                <span class="status-dot"></span>
                <span>Site A : 127.0.0.1:8080</span>
            </div>
            <div class="target-badge">
                <span class="status-dot secondary"></span>
                <span>Site B : 127.0.0.1:8081</span>
            </div>
        </div>
    </header>

    <div class="container">

        <!-- Lab Overview Banner -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">
                    <span class="badge badge-orange">TABLE DES MATIERES OFFICIELLE</span>
                    Laboratoire de Securite Web TP02
                </span>
                <span class="badge badge-dark">5 PARTIES · 5 MODULES</span>
            </div>
            <div class="card-body">
                <p style="color: var(--text-secondary); margin-bottom: 12px;">
                    Ce tableau de bord fournit une navigation complete et une cartographie exhaustive du <strong>TP02</strong> (Cookies HTTP, Sessions PHP, Same-Origin Policy, CORS, OPTIONS Preflight et Content Security Policy), entierement concu selon l'esthetique technique et ergonomique de <strong>Burp Suite / PortSwigger</strong>.
                </p>

                <div class="inspector-panel">
                    <div class="inspector-row">
                        <span class="inspector-key">Architecture :</span>
                        <span class="inspector-value">Multi-Origines locale (Site A: port 8080 | Site B: port 8081)</span>
                    </div>
                    <div class="inspector-row">
                        <span class="inspector-key">Technologies :</span>
                        <span class="inspector-value">PHP 8.x natif, HTML5, CSS3 modulaire, JavaScript Vanilla (fetch, DOM)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Matrix of 5 Parts -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">

            <!-- Partie A -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header">
                    <span class="card-title">
                        <span class="badge badge-orange">PARTIE A</span>
                        Cookies HTTP
                    </span>
                    <span class="badge badge-dark">MODULE 1</span>
                </div>
                <div class="card-body">
                    <p style="color: var(--text-secondary); font-size: 12px; margin-bottom: 12px;">
                        Maintien de l'etat, en-tetes <code class="qa-code">Set-Cookie</code> et <code class="qa-code">Cookie</code>, portee (Path, Max-Age), suppression, et protection anti-XSS <code class="qa-code">HttpOnly</code>.
                    </p>
                    <ul style="list-style: none; font-size: 12px; line-height: 1.8;">
                        <li><a href="cookie.php" class="qa-code" style="color: var(--burp-orange-dark);">public/cookie.php</a> -- Creation, modification, suppression de cookies.</li>
                        <li>Inspection DevTools Reseau (<code class="qa-code">Set-Cookie</code>) et Stockage.</li>
                        <li><a href="cookie-httponly.php" class="qa-code" style="color: var(--burp-orange-dark);">public/cookie-httponly.php</a> -- Comparaison HttpOnly vs document.cookie.</li>
                    </ul>
                    <div style="margin-top: 14px;">
                        <a href="cookie.php" class="btn btn-outline">Ouvrir Cookie.php</a>
                        <a href="cookie-httponly.php" class="btn btn-primary">Tester HttpOnly</a>
                    </div>
                </div>
            </div>

            <!-- Partie B -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header">
                    <span class="card-title">
                        <span class="badge badge-orange">PARTIE B</span>
                        Sessions PHP
                    </span>
                    <span class="badge badge-dark">MODULE 2</span>
                </div>
                <div class="card-body">
                    <p style="color: var(--text-secondary); font-size: 12px; margin-bottom: 12px;">
                        Authentification POST, configuration stricte du cookie de session, prevention de fixation (<code class="qa-code">session_regenerate_id</code>), et controle d'acces serveur.
                    </p>
                    <ul style="list-style: none; font-size: 12px; line-height: 1.8;">
                        <li><a href="login.php" class="qa-code" style="color: var(--burp-orange-dark);">public/login.php</a> -- Formulaire POST et authentification etudiant/tp2026.</li>
                        <li>Configuration session_set_cookie_params (HttpOnly, StrictMode).</li>
                        <li>session_regenerate_id(true), <a href="profile.php" class="qa-code">public/profile.php</a> et <a href="logout.php" class="qa-code">public/logout.php</a>.</li>
                        <li>Inspection <code class="qa-code">PHPSESSID</code> vs donnees serveurs <code class="qa-code">$_SESSION</code>.</li>
                    </ul>
                    <div style="margin-top: 14px;">
                        <a href="login.php" class="btn btn-primary">Connexion (login.php)</a>
                        <a href="profile.php" class="btn btn-outline">Espace Protege</a>
                    </div>
                </div>
            </div>

            <!-- Partie C -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header">
                    <span class="card-title">
                        <span class="badge badge-blue">PARTIE C</span>
                        Same-Origin Policy (SOP)
                    </span>
                    <span class="badge badge-dark">MODULE 3</span>
                </div>
                <div class="card-body">
                    <p style="color: var(--text-secondary); font-size: 12px; margin-bottom: 12px;">
                        Triplet d'origine (protocole, hote, port), isolation multi-origines locale, et distinction fondamentale entre envoi de la requete et lecture de la reponse.
                    </p>
                    <ul style="list-style: none; font-size: 12px; line-height: 1.8;">
                        <li><a href="http://127.0.0.1:8081" target="_blank" class="qa-code" style="color: var(--burp-orange-dark);">site-b/index.html</a> -- fetch vers <code class="qa-code">api.php?mode=none</code>.</li>
                        <li>Comparaison Console (erreur CORS) vs Reseau (HTTP 200 recu).</li>
                        <li>Demonstration des ports distincts 8080 et 8081.</li>
                    </ul>
                    <div style="margin-top: 14px;">
                        <a href="http://127.0.0.1:8081" target="_blank" class="btn btn-primary">Ouvrir Site B (Port 8081)</a>
                    </div>
                </div>
            </div>

            <!-- Partie D -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header">
                    <span class="card-title">
                        <span class="badge badge-blue">PARTIE D</span>
                        CORS & OPTIONS Preflight
                    </span>
                    <span class="badge badge-dark">MODULE 4</span>
                </div>
                <div class="card-body">
                    <p style="color: var(--text-secondary); font-size: 12px; margin-bottom: 12px;">
                        Assouplissement controle de la SOP, preflight OPTIONS, code 204 No Content, en-tete non-simple <code class="qa-code">X-TP-Lab</code>, et mode Wildcard <code class="qa-code">*</code>.
                    </p>
                    <ul style="list-style: none; font-size: 12px; line-height: 1.8;">
                        <li><a href="api.php?mode=allow" class="qa-code">public/api.php?mode=allow</a> -- CORS restreint au port 8081.</li>
                        <li>En-tetes autorises (<code class="qa-code">X-TP-Lab</code>) declenchant le preflight.</li>
                        <li>Traitement et observation de la requete preflight OPTIONS (HTTP 204).</li>
                        <li><a href="api.php?mode=wildcard" class="qa-code">public/api.php?mode=wildcard</a> -- Access-Control-Allow-Origin: *.</li>
                    </ul>
                    <div style="margin-top: 14px;">
                        <a href="http://127.0.0.1:8081" target="_blank" class="btn btn-primary">Lancer les Tests CORS sur Site B</a>
                    </div>
                </div>
            </div>

            <!-- Partie E -->
            <div class="card" style="margin-bottom: 0; grid-column: span 2;">
                <div class="card-header">
                    <span class="card-title">
                        <span class="badge badge-red">PARTIE E</span>
                        Content Security Policy (CSP)
                    </span>
                    <span class="badge badge-dark">MODULE 5</span>
                </div>
                <div class="card-body">
                    <p style="color: var(--text-secondary); font-size: 12px; margin-bottom: 12px;">
                        Directives <code class="qa-code">script-src</code>, <code class="qa-code">style-src</code>, <code class="qa-code">img-src</code>, neutralisation des scripts inline, evaluation des ressources locales ('self'), mode Report-Only et defense en profondeur.
                    </p>
                    <ul style="list-style: none; font-size: 12px; line-height: 1.8;">
                        <li><a href="csp.php" class="qa-code" style="color: var(--burp-orange-dark);">public/csp.php</a> -- avec script inline, <code class="qa-code">public/csp.js</code> et image externe.</li>
                        <li>Comparaison dynamique : <code class="qa-code">mode=none</code>, <code class="qa-code">mode=report_only</code>, et <code class="qa-code">mode=enforce</code>.</li>
                        <li>Description console et verification en direct de ce qui est bloque vs ce qui s'execute.</li>
                    </ul>
                    <div style="margin-top: 14px;">
                        <a href="csp.php?mode=enforce" class="btn btn-danger">Tester CSP Enforce (Bloquant)</a>
                        <a href="csp.php?mode=report_only" class="btn btn-primary">Tester CSP Report-Only</a>
                        <a href="csp.php?mode=none" class="btn btn-outline">Tester Sans CSP</a>
                    </div>
                </div>
            </div>

        </div>

    </div>

</body>
</html>
