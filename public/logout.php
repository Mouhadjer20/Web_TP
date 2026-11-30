<?php
/**
 * TP02 - Partie B : Deconnexion et Destruction de Session
 * Activite 7 & Questions Q7, Q8
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIE B : DESTRUCTION DE SESSION)
 * ============================================================================
 *
 * Question Q7 : Que contient PHPSESSID ?
 * Reponse Q7 : Un identifiant unique aleatoire transmis par le cookie HTTP.
 *
 * Question Q8 : Ou resident les donnees de $_SESSION ?
 * Reponse Q8 : Côté serveur. session_destroy() supprime ces donnees persistees
 *              sur le serveur tandis que setcookie() efface le cookie client.
 * ============================================================================
 */

session_start();

// 1. Supprimer les donnees de session en memoire vive PHP
$_SESSION = [];

// 2. Supprimer le cookie de session cote navigateur avec meme portee et date passee
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(session_name(), "", [
        "expires" => time() - 3600,
        "path" => $params["path"],
        "domain" => $params["domain"],
        "secure" => $params["secure"],
        "httponly" => $params["httponly"],
        "samesite" => $params["samesite"]
    ]);
}

// 3. Detruire le fichier / conteneur de session cote serveur
session_destroy();

header("Location: login.php");
exit;
