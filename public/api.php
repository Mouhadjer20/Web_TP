<?php
/**
 * TP02 - Parties C & D : API Serveur (Site A : Port 8080)
 * Modes : none (SOP demo), allow (CORS restreint Site B), wildcard (CORS universel *)
 * Activites 9, 12, 13, 14, 15
 *
 * ============================================================================
 * QUESTIONS THEORIQUES & REPONSES (PARTIES C & D : SOP & CORS)
 * ============================================================================
 *
 * --- PARTIE C : SAME-ORIGIN POLICY (SOP) ---
 *
 * Question Q11 : Quels sont les trois elements qui definissent une origine ?
 * Reponse Q11 : Le triplet d'origine est constitue de :
 *               1. Protocole / Schema (ex: http, https)
 *               2. Hote / Domaine / IP (ex: 127.0.0.1, localhost)
 *               3. Port (ex: 8080, 8081)
 *
 * Question Q12 : Pourquoi les sites sur les ports 8080 et 8081 sont-ils d'origines differentes ?
 * Reponse Q12 : Parce que leurs ports sont distincts. Selon la RFC 6454, deux URLs ne
 *               partagent la meme origine que si schema, hote ET port sont identiques.
 *
 * Question Q13 : La SOP interdit-elle tout envoi de requete cross-origin ?
 * Reponse Q13 : NON. Une requete simple (GET sans en-tetes custom) part bien du navigateur
 *               et atteint le serveur (qui repond HTTP 200). La SOP n'empeche pas l'envoi ;
 *               elle bloque la LECTURE de la reponse par le code JavaScript emetteur.
 *
 * Question Q14 : Pourquoi JavaScript ne peut-il pas lire certaines reponses cross-origin ?
 * Reponse Q14 : Parce que le serveur n'a pas inclus l'en-tete Access-Control-Allow-Origin
 *               autorisant l'origine du document emetteur. Le navigateur intercepte la
 *               reponse et leve une exception de securite dans le moteur JS.
 *
 * --- PARTIE D : CORS ET OPTIONS PREFLIGHT ---
 *
 * Question Q15 : Quel est le role de CORS ?
 * Reponse Q15 : Cross-Origin Resource Sharing permet au serveur de lever selectivement
 *               la restriction SOP en declarant quelles origines externes peuvent lire
 *               ses ressources.
 *
 * Question Q16 : CORS protege-t-il l'API contre curl ou Postman ?
 * Reponse Q16 : NON. CORS est un standard applique uniquement par les navigateurs web.
 *               Les clients CLI (curl, python, Postman) ignorent la SOP et lisent
 *               toujours les reponses sans aucune contrainte.
 *
 * Question Q17 : Quel est le role de la requete OPTIONS ?
 * Reponse Q17 : C'est une requete Preflight emise automatiquement par le navigateur avant
 *               la requete principale des qu'elle utilise des en-tetes non-simples
 *               (ex: X-TP-Lab, Authorization) ou des methodes comme PUT/DELETE.
 *
 * Question Q18 : Pourquoi notre requete OPTIONS retourne-t-elle le code 204 ?
 * Reponse Q18 : 204 signifie "No Content". Le preflight sert uniquement a verifier les
 *               droits de communication (en-tetes de reponse), un corps HTTP est donc inutile.
 *
 * Question Q19 : Que verifie le navigateur pendant le Preflight ?
 * Reponse Q19 : L'origine (Origin), la methode desiree (Access-Control-Request-Method)
 *               et les en-tetes personnalises (Access-Control-Request-Headers) par rapport
 *               aux autorisations retournees par le serveur.
 *
 * Question Q20 : Quelle est la difference entre autorisation CORS et controle d'acces serveur ?
 * Reponse Q20 : CORS decide uniquement si le script client JS a le droit de LIRE la reponse.
 *               Le controle d'acces serveur verifie l'authentification/droits pour autoriser
 *               l'action a etre executee en base ou sur le systeme.
 *
 * Question Q21 : A quoi sert Access-Control-Allow-Origin: * ?
 * Reponse Q21 : Il permet a n'importe quelle origine publique de lire la ressource (donnees publiques).
 *
 * Question Q22 : Pourquoi ne pas utiliser Access-Control-Allow-Origin: * pour des donnees privees ?
 * Reponse Q22 : Parce que tout site tiers visite par l'utilisateur pourrait lire ces donnees
 *               confidentielles a son insu.
 *
 * Question Q23 : Pourquoi ne pas toujours utiliser Access-Control-Allow-Credentials: true ?
 * Reponse Q23 : Cela autorise l'envoi des cookies de session. Si mal configure avec une
 *               origine non controlee, cela expose l'application au vol de donnees d'utilisateurs
 *               connectes.
 * ============================================================================
 */

header("Content-Type: application/json; charset=utf-8");

$mode = $_GET["mode"] ?? "none";
$origin = $_SERVER["HTTP_ORIGIN"] ?? "";
$allowedOrigin = "http://127.0.0.1:8081";

// 1. Gestion des modes CORS
if ($mode === "allow") {
    // Activite 12 : N'autoriser que http://127.0.0.1:8081
    if ($origin === $allowedOrigin) {
        header("Access-Control-Allow-Origin: " . $allowedOrigin);
    }
    // Activite 13 : En-tetes autorises pour repondre aux requetes avec preflight
    header("Access-Control-Allow-Methods: GET, OPTIONS");
    header("Access-Control-Allow-Headers: X-TP-Lab, Content-Type");

} elseif ($mode === "wildcard") {
    // Activite 15 : Mode wildcard pour donnees publiques universelles
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, OPTIONS");
    header("Access-Control-Allow-Headers: X-TP-Lab, Content-Type");

} elseif ($mode === "none") {
    // Activite 9 : AUCUN en-tete Access-Control-Allow-Origin emis
    // Demonstration de la Same-Origin Policy (SOP)
}

// 2. Traitement des requetes Preflight (OPTIONS) - Activites 13, 14 & Questions Q17-Q19
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    // Repondre 204 No Content pour clore le preflight sans corps
    http_response_code(204);
    exit;
}

// 3. Reponse JSON selon le mode execute
$response = [
    "status" => "success",
    "mode" => $mode,
    "server" => "Site A (127.0.0.1:8080)",
    "client_origin" => $origin ?: "Non specifie (Requete directe / curl)",
    "http_method" => $_SERVER["REQUEST_METHOD"],
    "received_headers" => [
        "X-TP-Lab" => $_SERVER["HTTP_X_TP_LAB"] ?? null,
        "User-Agent" => $_SERVER["HTTP_USER_AGENT"] ?? null
    ],
    "message" => match ($mode) {
        "allow" => "CORS actif : reponse lisible par JavaScript sur Site B (http://127.0.0.1:8081).",
        "wildcard" => "CORS Wildcard (*) actif : reponse lisible par n'importe quelle origine publique.",
        default => "SOP active : reponse emise par le serveur (HTTP 200), mais lecture bloquee pour JS sur Site B !"
    },
    "timestamp" => time()
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
