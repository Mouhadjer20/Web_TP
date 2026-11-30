<?php
/**
 * TP02 - Partie A : Protection HttpOnly
 * Activite 4
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE A : HTTPONLY & ATTRIBUTS)
 * ============================================================================
 *
 * Question Q4 : HttpOnly empeche-t-il le navigateur d'envoyer le cookie ?
 * Reponse Q4 : NON. L'attribut HttpOnly n'interdit absolument pas l'envoi du cookie
 *              par le navigateur dans les requetes HTTP sortantes (en-tete Cookie).
 *              Il restreint uniquement son accessibilite aux interfaces applicatives
 *              clientes, notamment l'API DOM document.cookie, XMLHttpRequest et
 *              Service Workers. Le serveur continue ainsi de recevoir le cookie
 *              de maniere transparente dans $_COOKIE.
 *
 * Question Q5 : Quel est le role de Secure ?
 * Reponse Q5 : Restreindre l'emission du cookie aux seuls canaux chiffres HTTPS (TLS).
 *
 * Question Q6 : Quel est le role de SameSite ?
 * Reponse Q6 : Empecher l'envoi du cookie lors de requetes cross-site pour se
 *              premunir contre le CSRF (Strict, Lax, None).
 *
 * Discussion TP2 : Pourquoi Secure et SameSite cross-site ne sont pas demontrables
 *                  sur deux ports HTTP locaux ?
 * Explication :
 * 1. Secure exige TLS/HTTPS. En HTTP clair (http://127.0.0.1:8080), activer Secure
 *    entraine l'ignorance pure et simple du cookie par le navigateur.
 * 2. SameSite evalue le site enregistrable (eTLD+1). Deux ports distincts sur la
 *    meme IP (127.0.0.1:8080 et 127.0.0.1:8081) forment deux origines distinctes
 *    au sens de la SOP, mais restent SAME-SITE (meme hote). Demontrer le filtrage
 *    cross-site requerrait deux domaines distincts (ex: site-a.local et site-b.local).
 * ============================================================================
 */

$action = $_GET["action"] ?? "";

if ($action === "create_httponly") {
    // Cookie AVEC HttpOnly
    setcookie("tp2_protected", "secret_token_12345", [
        "expires" => time() + 600,
        "path" => "/",
        "httponly" => true, // Protection XSS : inaccessible via JavaScript
        "samesite" => "Lax"
    ]);
    header("Location: cookie-httponly.php");
    exit;
} elseif ($action === "create_normal") {
    // Cookie SANS HttpOnly (accessible via JS document.cookie)
    setcookie("tp2_normal", "accessible_by_js", [
        "expires" => time() + 600,
        "path" => "/",
        "httponly" => false, // VULNERABLE au vol par script XSS
        "samesite" => "Lax"
    ]);
    header("Location: cookie-httponly.php");
    exit;
} elseif ($action === "create_both") {
    // Creer les deux pour comparaison directe
    setcookie("tp2_normal", "accessible_by_js", [
        "expires" => time() + 600,
        "path" => "/",
        "httponly" => false,
        "samesite" => "Lax"
    ]);
    setcookie("tp2_protected", "secret_token_12345", [
        "expires" => time() + 600,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
    header("Location: cookie-httponly.php");
    exit;
} elseif ($action === "clear") {
    // Supprimer les deux cookies
    setcookie("tp2_normal", "", ["expires" => time() - 3600, "path" => "/", "samesite" => "Lax"]);
    setcookie("tp2_protected", "", ["expires" => time() - 3600, "path" => "/", "samesite" => "Lax", "httponly" => true]);
    header("Location: cookie-httponly.php");
    exit;
}

$hasNormal = isset($_COOKIE["tp2_normal"]);
$hasProtected = isset($_COOKIE["tp2_protected"]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Protection HttpOnly</title>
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
            <a href="cookie-httponly.php" class="nav-link active">HttpOnly</a>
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

            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-header">Partie A : Cookies HTTP</div>
                <ul class="sidebar-menu">
                    <li class="sidebar-item">
                        <a href="cookie.php" class="sidebar-link">
                            <span>1. Gestion Cookie Standard</span>
                            <span class="badge badge-dark">Cookie</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="cookie-httponly.php" class="sidebar-link active">
                            <span>2. Protection HttpOnly</span>
                            <span class="badge badge-orange">HttpOnly</span>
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

            <!-- Main Content -->
            <main class="main-content">

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">
                            Laboratoire Comparatif HttpOnly vs Non-HttpOnly
                        </span>
                        <span class="badge badge-dark">XSS MITIGATION</span>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom: 12px; color: var(--text-secondary);">
                            L'attribut <code class="qa-code">HttpOnly</code> indique au navigateur que le cookie ne doit pas etre accessible via l'API DOM JavaScript (<code class="qa-code">document.cookie</code>). Cette protection empeche le vol de session ou de jeton lors d'une attaque XSS (Cross-Site Scripting).
                        </p>

                        <!-- Controls -->
                        <div class="btn-group">
                            <a href="?action=create_both" class="btn btn-primary">Creer les deux cookies (Comparaison)</a>
                            <a href="?action=create_httponly" class="btn btn-outline">Creer uniquement HttpOnly</a>
                            <a href="?action=create_normal" class="btn btn-outline">Creer uniquement Normal</a>
                            <a href="?action=clear" class="btn btn-danger">Reinitialiser les cookies</a>
                        </div>

                        <!-- Side by Side Comparison Table -->
                        <table class="table-data" style="margin-top: 16px;">
                            <thead>
                                <tr>
                                    <th>Cookie</th>
                                    <th>Attribut HttpOnly</th>
                                    <th>Reçu par PHP ($_COOKIE)</th>
                                    <th>Lisible par JavaScript (document.cookie)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>tp2_normal</strong></td>
                                    <td><span class="badge badge-red">NON (false)</span></td>
                                    <td>
                                        <span class="badge <?= $hasNormal ? 'badge-green' : 'badge-dark' ?>">
                                            <?= $hasNormal ? htmlspecialchars($_COOKIE["tp2_normal"]) : 'ABSENT' ?>
                                        </span>
                                    </td>
                                    <td><span class="badge badge-red">OUI (Vulnerable XSS)</span></td>
                                </tr>
                                <tr>
                                    <td><strong>tp2_protected</strong></td>
                                    <td><span class="badge badge-green">OUI (true)</span></td>
                                    <td>
                                        <span class="badge <?= $hasProtected ? 'badge-green' : 'badge-dark' ?>">
                                            <?= $hasProtected ? htmlspecialchars($_COOKIE["tp2_protected"]) : 'ABSENT' ?>
                                        </span>
                                    </td>
                                    <td><span class="badge badge-green">NON (Bloque par navigateur)</span></td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- JavaScript Live DOM Probe -->
                        <div style="margin-top: 20px;">
                            <label class="form-label">Sonde d'inspection JavaScript DOM :</label>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline" onclick="probeDocumentCookie()">
                                    Executer document.cookie
                                </button>
                                <button type="button" class="btn btn-outline" onclick="alert('document.cookie = ' + document.cookie)">
                                    Afficher alert(document.cookie)
                                </button>
                            </div>
                            <div class="inspector-panel" id="js-probe-output">
                                <div class="inspector-row">
                                    <span class="inspector-key">document.cookie :</span>
                                    <span class="inspector-value" id="probe-value">[Cliquez sur le bouton ci-dessus pour sonder l'environnement JS]</span>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        Point cle TP2 : Le serveur PHP recoit parfaitement le cookie <code class="qa-code">tp2_protected</code> dans la requete HTTP (<code class="qa-code">$_COOKIE</code>), mais JavaScript ne peut pas le lire !
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script>
        function probeDocumentCookie() {
            const val = document.cookie;
            const target = document.getElementById("probe-value");
            if (!val || val.trim() === "") {
                target.textContent = "[VIDE] Aucun cookie accessible dans document.cookie !";
                target.className = "inspector-value warning";
            } else {
                target.textContent = val;
                target.className = "inspector-value success";
            }
        }
    </script>
</body>
</html>
