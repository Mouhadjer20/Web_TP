<?php
/**
 * TP02 - Partie B : Espace Protege (Profil)
 * Activites 7, 8
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE B : SESSIONS & ACCES PROTEGE)
 * ============================================================================
 *
 * Question Q7 : Que contient PHPSESSID ?
 * Reponse Q7 : Un identifiant unique de session, aucune donnee metier/personnelle.
 *
 * Question Q8 : Ou resident les donnees de $_SESSION ?
 * Reponse Q8 : Exclusivement cote serveur (memoire vive ou stockage temporaire serveur).
 *
 * Question Q10 : Quel risque existe en l'absence de HTTPS ?
 * Reponse Q10 : Interception du cookie de session PHPSESSID sur le reseau et
 *               usurpation de compte (Session Hijacking).
 * ============================================================================
 */

// Parametres stricts
ini_set("session.use_strict_mode", "1");
session_start();

// Activite 7 & 8 : Verification de l'authentification (Controle d'acces serveur)
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$currentUser = $_SESSION["user"];
$sessionId = session_id();
$loginTime = isset($_SESSION["login_time"]) ? date("Y-m-d H:i:s", $_SESSION["login_time"]) : "Non enregistre";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP02 - Espace Utilisateur Protege</title>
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
                <span>Connecte : <?= htmlspecialchars($currentUser) ?></span>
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
                        <a href="login.php" class="sidebar-link">
                            <span>1. Authentification (POST)</span>
                            <span class="badge badge-dark">login.php</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="profile.php" class="sidebar-link active">
                            <span>2. Espace Protege (Profil)</span>
                            <span class="badge badge-green">AUTH ACTIVE</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="logout.php" class="sidebar-link">
                            <span>3. Deconnexion</span>
                            <span class="badge badge-red">logout.php</span>
                        </a>
                    </li>
                    <li class="sidebar-item">
                        <a href="http://127.0.0.1:8081" target="_blank" class="sidebar-link">
                            <span>4. Site B : SOP & CORS</span>
                            <span class="badge badge-blue">Parties C-D</span>
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Main Content -->
            <main class="main-content">

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">
                            Inspection de la Session Active Cote Serveur
                        </span>
                        <a href="logout.php" class="btn btn-danger">Se deconnecter</a>
                    </div>
                    <div class="card-body">

                        <div class="alert alert-success">
                            Acces autorise. La session active a ete validee avec succes par le controle d'acces applicatif PHP.
                        </div>

                        <!-- Session Telemetry Inspector -->
                        <div class="inspector-panel">
                            <div class="inspector-row">
                                <span class="inspector-key">Utilisateur authentifie :</span>
                                <span class="inspector-value success"><?= htmlspecialchars($currentUser) ?></span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">PHPSESSID (Jeton navigateur) :</span>
                                <span class="inspector-value"><?= htmlspecialchars($sessionId) ?></span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Contenu stocke dans $_SESSION :</span>
                                <span class="inspector-value"><?= htmlspecialchars(json_encode($_SESSION, JSON_PRETTY_PRINT)) ?></span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Heure d'authentification :</span>
                                <span class="inspector-value"><?= htmlspecialchars($loginTime) ?></span>
                            </div>
                            <div class="inspector-row">
                                <span class="inspector-key">Emplacement des donnees :</span>
                                <span class="inspector-value">Memoire / Disque Serveur (introuvable dans le navigateur du client)</span>
                            </div>
                        </div>

                        <div style="margin-top: 16px;">
                            <label class="form-label">Actions :</label>
                            <div class="btn-group">
                                <a href="logout.php" class="btn btn-danger">Detruire la session (logout.php)</a>
                                <a href="profile.php" class="btn btn-outline">Recharger le profil</a>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        Observation : Ouvrez un onglet prive ou supprimez votre cookie <code class="qa-code">PHPSESSID</code> pour constater que l'acces anonyme a <code class="qa-code">profile.php</code> est immediatement redirige vers <code class="qa-code">login.php</code>.
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>
</html>
