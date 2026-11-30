/**
 * TP02 - Partie E : Script Externe Local (csp.js)
 * Activite 16 & Question Q26 ('self' origin execution)
 */

(function() {
    const extBox = document.getElementById("external-result");
    if (extBox) {
        extBox.textContent = "EXECUTE : Le script externe local csp.js a ete execute avec succes ('self').";
        extBox.className = "badge badge-green";
    }

    const statusExt = document.getElementById("status-external");
    if (statusExt) {
        statusExt.innerHTML = '<span class="badge badge-green">EXECUTE (Autorise par script-src \'self\')</span>';
    }

    console.log("[TEST CSP] csp.js execute avec succes depuis l'origine locale 'self'.");
})();
