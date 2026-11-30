<?php
/**
 * TP02 - Partie A : Cookies HTTP
 * Activites 1, 2, 3
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE A : COOKIES HTTP)
 * ============================================================================
 *
 * Question Q1 : Pourquoi la valeur mise par setcookie() n'apparait-elle pas
 *               immediatement dans $_COOKIE ?
 * Reponse Q1 : Le tableau superglobal $_COOKIE est peuple exclusivement a partir
 *              de l'en-tete HTTP "Cookie" envoye par le navigateur lors de la
 *              requete entrante. La fonction setcookie() ne modifie pas la memoire
 *              de la requete en cours ; elle programme l'emission d'un en-tete de
 *              reponse "Set-Cookie" destine au client. Le cookie ne sera donc
 *              accessible dans $_COOKIE qu'a la requete HTTP suivante.
 *
 * Question Q2 : Quelle est la difference entre Set-Cookie et Cookie ?
 * Reponse Q2 : "Set-Cookie" est un en-tete de REPONSE emis par le serveur pour
 *              ordonner au navigateur de creer ou modifier un cookie en precisant
 *              ses attributs (Path, Domain, Expires, HttpOnly, SameSite, Secure).
 *              "Cookie" est un en-tete de REQUETE emis par le navigateur vers le
 *              serveur, transmettant uniquement les paires nom=valeur correspondantes
 *              sans les attributs de directive.
 *
 * Question Q3 : Pourquoi une suppression exige-t-elle la meme portee ?
 * Reponse Q3 : Le navigateur stocke et identifie chaque cookie par le triplet
 *              (Nom, Domaine, Chemin). Pour supprimer un cookie, le serveur doit
 *              renvoyer un Set-Cookie avec une date d'expiration passee en utilisant
 *              exactement les memes attributs "path" et "domain". Si la portee differe,
 *              le navigateur considere qu'il s'agit d'un cookie distinct et ne supprime
 *              pas l'original.
 *
 * Question Q5 : Quel est le role de Secure ?
 * Reponse Q5 : L'attribut "Secure" ordonne au navigateur de ne transmettre le cookie
 *              que sur des connexions chiffrees HTTPS (TLS). Sur une liaison HTTP en clair,
 *              le cookie ne sera jamais emis, protegeant ainsi contre l'espionnage reseau.
 *
 * Question Q6 : Quel est le role de SameSite ?
 * Reponse Q6 : L'attribut "SameSite" restreint l'envoi du cookie lors de requetes cross-site
 *              pour contrer les attaques CSRF. Les trois valeurs sont Strict (jamais envoye
 *              en cross-site), Lax (envoye uniquement sur navigations descendantes GET securisees),
 *              et None (envoye dans tous les contextes, exige Secure).
 * ============================================================================
 */

$action = $_GET["action"] ?? "";

if ($action === "create") {
    // Activite 1 : Creer le cookie tp2_theme=clair avec Path=/, Max-Age=600s, SameSite=Lax
    setcookie("tp2_theme", "clair", [
        "expires" => time() + 600,
        "path" => "/",
        "samesite" => "Lax"
    ]);
    header("Location: cookie.php");
    exit;
} elseif ($action === "modify") {
    // Activite 2 : Modifier la valeur du cookie (sombre)
    setcookie("tp2_theme", "sombre", [
        "expires" => time() + 600,
        "path" => "/",
        "samesite" => "Lax"
    ]);
    header("Location: cookie.php");
    exit;
} elseif ($action === "delete") {
    // Activite 2 : Supprimer le cookie avec meme Path et date passee
    setcookie("tp2_theme", "", [
        "expires" => time() - 3600,
        "path" => "/",
        "samesite" => "Lax"
    ]);
    header("Location: cookie.php");
    exit;
}

$cookiePresent = isset($_COOKIE["tp2_theme"]);
$cookieValue = $cookiePresent ? $_COOKIE["tp2_theme"] : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Partie A : Cookies HTTP</title>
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
            <a href="cookie.php" class="nav-link active">Cookies</a>
            <a href="cookie-httponly.php" class="nav-link">HttpOnly</a>
            <a href="login.php" class="nav-link">Sessions</a>
            <a href="csp.php" class="nav-link">CSP</a>
        </nav>
        <div class="header-meta">
            <div class="target-badge">
                <span class="status-dot"></span>
                <span>127.0.0.1:8080</span>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="grid-layout">

            <!-- Sidebar Navigation -->
            <aside class="sidebar">
                <div class="sidebar-header">Partie A : Cookies HTTP</div>
                <ul class="sidebar-menu">
                    <li class="sidebar-item">
                        <a href="cookie.php" class="sidebar-link active">
                            <span>1. Gestion Cookie Standard</span>
                            <span class="badge badge-orange">Cookie</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="cookie-httponly.php" class="sidebar-link">
                            <span>2. Protection HttpOnly</span>
                            <span class="badge badge-blue">HttpOnly</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="login.php" class="sidebar-link">
                            <span>3. Sessions & Auth</span>
                            <span class="badge badge-dark">Partie B</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="http://127.0.0.1:8081" target="_blank" class="sidebar-link">
                            <span>4. Site B : SOP & CORS</span>
                            <span class="badge badge-green">Parties C-D</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="csp.php" class="sidebar-link">
                            <span>5. Content Security Policy</span>
                            <span class="badge badge-red">Partie E</span>
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Main Content Area -->
            <main class="main-content">

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">
                            Gestion du Cookie HTTP (tp2_theme)
                        </span>
                        <span class="badge badge-dark">PHP $_COOKIE</span>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom: 12px; color: var(--text-secondary);">
                            Cette page illustre la creation, modification et suppression d'un cookie HTTP via la fonction PHP
                            <code class="qa-code">setcookie()</code>, ainsi que sa lecture dans le tableau superglobal <code class="qa-code">$_COOKIE</code>.
                        </p>

                        <!-- Cookie Status Inspector -->
                        <div class="inspector-panel">
                            <div class="inspector-row">
                                <span class="inspector-key">Statut du cookie :</span>
                                <span class="inspector-value <?= $cookiePresent ? 'success' : 'warning' ?>">
                                    <?= $cookiePresent ? 'DETECTE DANS LA REQUETE HTTP' : 'ABSENT (NON TRANSMIS PAR LE NAVIGATEUR)' ?>
                                </span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Nom :</span>
                                <span class="inspector-value">tp2_theme</span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Valeur reçue par PHP :</span>
                                <span class="inspector-value <?= $cookiePresent ? 'success' : '' ?>">
                                    <?= $cookiePresent ? htmlspecialchars($cookieValue) : '[AUCUNE]' ?>
                                </span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Portee configuree :</span>
                                <span class="inspector-value">Path=/ ; Max-Age=600s ; SameSite=Lax</span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div style="margin-top: 16px;">
                            <label class="form-label">Actions sur le cookie :</label>
                            <div class="btn-group">
                                <a href="?action=create" class="btn btn-primary">Creer le cookie (clair)</a>
                                <a href="?action=modify" class="btn btn-outline">Modifier le cookie (sombre)</a>
                                <a href="?action=delete" class="btn btn-danger">Supprimer le cookie</a>
                                <a href="cookie.php" class="btn btn-outline">Recharger la page</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        Observation DevTools : Inspectez l'en-tete HTTP <code class="qa-code">Set-Cookie</code> dans la reponse du serveur et <code class="qa-code">Cookie</code> dans les requetes suivantes (Onglet Reseau & Onglet Application / Stockage).
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>
</html>
