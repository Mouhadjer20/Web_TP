# Q&A TP3 — Injections SQL (SQLi)

## PARTIE I — Fondamentaux des injections SQL

### Activité 1. Comprendre les échanges PHP–MySQL

**## Q1**

Q: Quel rôle joue PDO ?

A: PDO (PHP Data Objects) is a database abstraction layer that provides a consistent interface and driver-level prepared statement capabilities for secure database communication in PHP.

**## Q2**

Q: La valeur de id reçue dans l'URL est-elle fiable ?

A: NO. Any value received via HTTP request parameters ($_GET, $_POST, headers, cookies) is completely untrusted and can be arbitrarily altered by an attacker.

**## Q3**

Q: Quelle différence entre structure SQL et valeurs des paramètres ?

A: The SQL structure defines the query syntax, commands, clauses, and operators (SELECT, WHERE, AND, OR), while parameter values are supposed to be inert data compared against database columns.

**## Q4**

Q: Quelles erreurs de programmation permettraient de modifier le comportement SQL ?

A: Directly concatenating or interpolating unsanitized user inputs into dynamic SQL query strings, allowing user-supplied characters (such as quotes or operators) to be parsed as SQL syntax.

---

### Activité 2. Identifier une SQLi

**## Q5**

Q: Pourquoi OR 1=1 change-t-il le résultat ?

A: Because `1=1` is a tautology (always evaluates to TRUE). In `WHERE id = 1 OR 1=1`, the condition becomes universally true for every row in the table, returning all records instead of a single record.

**## Q6**

Q: Quelle est la cause racine ?

A: The lack of separation between code and data: string concatenation allows user-controlled input to cross over into the executable SQL command stream.

**## Q7**

Q: Quels impacts sur la confidentialité ?

A: An attacker can bypass access controls and extract unauthorized sensitive data from the database, potentially dumping entire tables.

**## Q8**

Q: Masquer le champ côté HTML corrigerait-il le problème ?

A: NO. Client-side controls (hidden inputs, disabled fields, JavaScript checks) can be trivially bypassed by submitting requests directly via DevTools, curl, Postman, or Burp Suite. Security must always be enforced on the server.

---

### Activité 3. Corriger avec PDO

**## Q9**

Q: Différence entre validation et requête préparée ?

A: Validation checks if input conforms to expected formats or types (e.g. integer check) before processing. Prepared statements structurally separate query instructions from data parameters at the database engine level so data can never alter query logic.

**## Q10**

Q: Pourquoi la validation seule ne suffit-elle pas ?

A: Validation can have flaws, be bypassed, or fail on complex inputs (like legitimate names with quotes such as O'Connor). Prepared statements provide structural security regardless of the characters present in the data.

**## Q11**

Q: Comment sécuriser les noms de colonnes ou les directions de tri ?

A: Because prepared statement placeholders cannot bind SQL identifiers, column names and sorting directions must be validated against a strict server-side allowlist (whitelist) with safe defaults.

---

## PARTIE II — Techniques classiques de SQLi

### Activité 4. Contournement d'authentification

**## Q12**

Q: Comment l'injection modifie-t-elle la condition d'authentification ?

A: Injecting `' OR '1'='1' -- ` forces the WHERE clause to evaluate to TRUE unconditionally while commenting out the password verification check, granting access as the first matched user (typically the administrator).

**## Q13**

Q: Quel est le rôle du commentaire -- suivi d'un espace en MySQL ?

A: In MySQL, `-- ` (two hyphens followed by a space) indicates a single-line comment, causing the database query parser to ignore the remainder of the original query.

**## Q14**

Q: Pourquoi ne pas stocker les mots de passe en clair ?

A: Plaintext passwords expose all user credentials immediately if the database is read through SQL injection, leaked backups, or unauthorized access.

**## Q15**

Q: Pourquoi le hachage et les requêtes préparées sont-ils complémentaires ?

A: Prepared statements prevent unauthorized access to the database via SQL injection, while cryptographic password hashing (bcrypt/Argon2) protects credential confidentiality even if the database storage is compromised.

---

### Activité 5. SQLi avec UNION

**## Q16**

Q: Pourquoi le même nombre de colonnes est-il nécessaire ?

A: The SQL standard requires all SELECT statements combined by the UNION operator to have the exact same number of columns with compatible data types.

**## Q17**

Q: Comment UNION peut-il divulguer des données ?

A: By appending a second SELECT statement (`UNION SELECT ... FROM other_table`), an attacker can join and display records from completely different tables (such as users and credentials) in the visible output.

**## Q18**

Q: Comment le moindre privilège MySQL réduit-il l'impact ?

A: If the database user account only has `SELECT` privileges on specific tables and lacks `FILE`, `DROP`, `ALTER`, or cross-database permissions, the attacker cannot write files (web shells), drop tables, or read system schemas.

---

### Activité 6. Injection fondée sur les erreurs

**## Q19**

Q: Quelles informations peuvent révéler les erreurs ?

A: Verbose database error messages can expose database type and version, table and column names, internal query structures, file paths, and data extracted through error functions like EXTRACTVALUE.

**## Q20**

Q: Pourquoi supprimer les messages visibles ne supprime-t-il pas la SQLi ?

A: Hiding error messages only stops error-based information leakage; the dynamic concatenation vulnerability remains and can still be exploited using blind injection techniques (boolean or time-based).

**## Q21**

Q: Différence entre message public et journal technique ?

A: A public message is a generic, safe notice returned to the user without disclosing internal details, while a technical journal (error log) records full exception traces internally for administrators and debugging.

---

## PARTIE III — Techniques avancées et protections

### Activité 7. Blind SQLi booléenne

**## Q22**

Q: Pourquoi dit-on injection aveugle ?

A: Because the application does not display data rows or database error messages in the HTTP response; the attacker cannot directly view extracted data on the screen.

**## Q23**

Q: Comment un simple oui/non révèle-t-il une information ?

A: By injecting conditions that evaluate to TRUE or FALSE (e.g. testing characters with `SUBSTRING()`), the attacker observes the differential response ("Found" vs "Not Found") to reconstruct database contents character-by-character.

**## Q24**

Q: Une page sans erreurs visibles est-elle nécessairement sûre ?

A: NO. Suppressing errors only eliminates error messages; the underlying query can still be vulnerable to boolean-blind or time-blind SQL injection.

---

### Activité 8. Blind SQLi temporelle

**## Q25**

Q: Comment un délai peut-il révéler une condition ?

A: By injecting conditional time-delay functions (such as `IF(condition, SLEEP(2), 0)`), the database only delays the response when the condition is TRUE, allowing the attacker to infer data by measuring response latency.

**## Q26**

Q: Pourquoi répéter les mesures ?

A: Network latency, server load, and background processes introduce jitter. Repeating timing tests filters out anomalies and confirms whether delays are caused by injected SQL execution.

**## Q27**

Q: Quelles autres causes peuvent expliquer les variations de durée ?

A: Network congestion, CPU contention, database lock contention, slow DNS resolution, or caching mechanisms.

---

### Activité 9. Injection dans ORDER BY

**## Q28**

Q: Pourquoi PDO ne peut-il lier directement un identifiant SQL ?

A: Prepared statement placeholders (`?` or `:name`) can only represent literal data values in SQL grammar. They cannot represent SQL identifiers (such as column names, table names, or ASC/DESC keywords).

**## Q29**

Q: Qu'est-ce qu'une liste blanche ?

A: An allowlist (whitelist) is a strict defensive list of explicitly permitted values. Any input not present in the allowlist is rejected or safely mapped to a default trusted value.

**## Q30**

Q: Comment sécuriser le choix entre ASC et DESC ?

A: By strictly verifying the input against an allowlist: `in_array(strtoupper($dir), ['ASC', 'DESC'], true) ? strtoupper($dir) : 'ASC'`.

---

## PARTIE V — Restitution et évaluation (Questions de synthèse)

**## Q31**

Q: Quelle est la cause commune aux injections SQL étudiées ?

A: The failure to structurally separate code (SQL commands) from data (user input), caused by dynamically concatenating unvalidated user inputs directly into SQL query strings.

**## Q32**

Q: Une application sans message d'erreur peut-elle rester vulnérable ?

A: YES. Blind SQL injection techniques (boolean differential analysis and time-based sleep delays) allow complete data exfiltration even when error messages and query outputs are suppressed.

**## Q33**

Q: Différencier validation, requêtes préparées, contrôle d'accès et moindre privilège.

A:
- Validation: Checks if input matches expected format, type, and bounds at the application boundary.
- Prepared Statements: Structurally compiles query syntax separately from data at the database layer.
- Access Control: Verifies whether an authenticated user has permission to perform the requested business action.
- Least Privilege: Restricts the database user account to only the minimal database permissions needed (`SELECT` only, no `FILE`, `SUPER`, `DROP`).

**## Q34**

Q: Quelles limites les requêtes préparées présentent-elles pour les éléments SQL structurels ?

A: Prepared statements cannot parameterize SQL identifiers (table names, column names, `ORDER BY`, `GROUP BY`) or SQL operators. For these structural elements, strict server-side allowlisting must be used instead.

**## Q35**

Q: Comment démontrer expérimentalement qu'une vulnérabilité est corrigée ?

A: By re-running the exact same exploit payloads (tautologies, UNION queries, time delays, error triggers) against the patched implementation and demonstrating that: (1) no unintended rows or errors are returned, (2) timing delays are neutralized, and (3) valid inputs still function correctly.

**## Q36**

Q: Quelles précautions sont nécessaires pour distribuer un laboratoire vulnérable ?

A: Bind web and database ports strictly to localhost/loopback (`127.0.0.1`), use isolated Docker networks with no public exposure, use strictly dummy/synthetic data, restrict database privileges, and never deploy vulnerable code to production or internet-facing servers.
