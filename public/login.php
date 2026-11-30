<?php
/**
 * TP02 - Partie B : Sessions PHP & Authentification
 * Activites 5, 6, 7
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE B : SESSIONS PHP)
 * ============================================================================
 *
 * Question Q7 : Que contient PHPSESSID ?
 * Reponse Q7 : PHPSESSID contient exclusivement une chaine aleatoire unique
 *              servant d'identifiant de session (clef d'indexation). Il ne contient
 *              aucune donnee metier ni donnee personnelle de l'utilisateur
 *              (ni identifiant, ni mot de passe, ni roles).
 *
 * Question Q8 : Ou resident les donnees de $_SESSION ?
 * Reponse Q8 : Les donnees du tableau superglobal $_SESSION resident exclusivement
 *              cote SERVEUR (en memoire vive du processus PHP ou dans des fichiers
 *              temporaires de stockage serveur, typiquement /tmp/sess_*). Le client
 *              ne possede jamais directement ces donnees.
 *
 * Question Q9 : Pourquoi utiliser session_regenerate_id(true) apres la connexion ?
 * Reponse Q9 : Pour prevenir les attaques par FIXATION DE SESSION (Session Fixation).
 *              Si un attaquant a prealablement fixe un identifiant de session dans
 *              le navigateur de la victime avant son authentification, l'appel a
 *              session_regenerate_id(true) remplace immediatement l'identifiant par un
 *              nouveau jeton aleatoire et supprime l'ancien fichier de session au moment
 *              de l'elevation de privileges. L'ancien identifiant connu de l'attaquant
 *              devient donc inutile.
 *
 * Question Q10 : Quel risque existe en l'absence de HTTPS ?
 * Reponse Q10 : En HTTP clair, les trames transitent non chiffrees sur le reseau.
 *               Un attaquant en position d'homme du milieu (MitM, Wi-Fi non securise,
 *               ARP Poisoning) peut capturer l'en-tete Cookie contenant PHPSESSID et
 *               usurper immediatement la session active de la victime (Session Hijacking)
 *               sans meme avoir a decouvrir ses identifiants.
 * ============================================================================
 */

// Activite 6 : Configuration du cookie de session AVANT session_start()
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => false, // HTTP uniquement en laboratoire local (mettre true en production avec HTTPS)
    "httponly" => true, // Activite 6 : empeche l'acces au cookie de session via JavaScript (protection XSS)
    "samesite" => "Lax" // Activite 6 : restriction SameSite Lax
]);

session_start();

// Si l'utilisateur est deja connecte, redirection vers son profil
if (isset($_SESSION["user"])) {
    header("Location: profile.php");
    exit;
}

$error = "";
$postSubmitted = false;

// Activite 5 : Traitement du formulaire POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postSubmitted = true;
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    // Comparaison avec identifiants fictifs locaux (etudiant / tp2026)
    if ($username === "etudiant" && $password === "tp2026") {

        // Activite 7 & Question Q9 : Renouvellement de l'identifiant pour prevenir la fixation de session
        session_regenerate_id(true);

        $_SESSION["user"] = $username;
        $_SESSION["login_time"] = time();

        header("Location: profile.php");
        exit;
    } else {
        $error = "Identifiants invalides. Utilisez etudiant / tp2026.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Partie B : Sessions PHP & Connexion</title>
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
            <a href="login.php" class="nav-link active">Sessions</a>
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
                <div class="sidebar-header">Partie B : Sessions PHP</div>
                <ul class="sidebar-menu">
                    <li class="sidebar-item">
                        <a href="login.php" class="sidebar-link active">
                            <span>1. Authentification (POST)</span>
                            <span class="badge badge-orange">Login</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="profile.php" class="sidebar-link">
                            <span>2. Espace Protege (Profil)</span>
                            <span class="badge badge-blue">Profil</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="cookie.php" class="sidebar-link">
                            <span>3. Gestion Cookies</span>
                            <span class="badge badge-dark">Partie A</span>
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
                            Authentification et Securisation de Session PHP
                        </span>
                        <span class="badge badge-dark">POST AUTHENTICATION</span>
                    </div>
                    <div class="card-body">

                        <?php if ($error !== ""): ?>
                            <div class="alert alert-danger">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <strong>Identifiants de test du laboratoire :</strong> Utilisateur : <code class="qa-code">etudiant</code> | Mot de passe : <code class="qa-code">tp2026</code>
                        </div>

                        <!-- Login Form -->
                        <form method="POST" action="login.php" style="max-width: 420px; margin-top: 16px;">
                            <div class="form-group">
                                <label class="form-label" for="username">Identifiant :</label>
                                <input type="text" id="username" name="username" class="form-control" value="etudiant" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="password">Mot de passe :</label>
                                <input type="password" id="password" name="password" class="form-control" value="tp2026" required>
                            </div>

                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                Se connecter (POST)
                            </button>
                        </form>

                        <!-- Session Security Configuration Parameters Inspector -->
                        <div style="margin-top: 24px;">
                            <label class="form-label">Parametres de securite du cookie PHPSESSID :</label>
                            <div class="inspector-panel">
                                <div class="inspector-row">
                                    <span class="inspector-key">session.use_strict_mode :</span>
                                    <span class="inspector-value success">1 (Empeche les identifiants de session non initialises par le serveur)</span>
                                </div>
                                <div class="inspector-row">
                                    <span class="inspector-key">httponly :</span>
                                    <span class="inspector-value success">true (Inaccessible a document.cookie)</span>
                                </div>
                                <div class="inspector-row">
                                    <span class="inspector-key">samesite :</span>
                                    <span class="inspector-value success">Lax (Protection contre les navigations transverses non securisees)</span>
                                </div>
                                <div class="inspector-row">
                                    <span class="inspector-key">secure :</span>
                                    <span class="inspector-value warning">false (Autorise le HTTP non chiffre localement)</span>
                                </div>
                                <div class="inspector-row">
                                    <span class="inspector-key">session_regenerate_id :</span>
                                    <span class="inspector-value success">true (Execute a chaque validation des identifiants)</span>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        Une fois connecte, observez dans DevTools le cookie <code class="qa-code">PHPSESSID</code> transmis par le serveur et comparez-le avant et apres la connexion.
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>
</html>
