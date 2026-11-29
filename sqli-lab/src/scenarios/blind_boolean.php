<?php
declare(strict_types=1);

/**
 * Scenario 5: Boolean-Based Blind SQL Injection (blind_boolean.php)
 * Vulnerability: Binary response behavior ("Produit trouvé" vs "Produit introuvable") allows truth inference.
 * Remediation: Strict integer type validation + PDO prepared statement with PDO::PARAM_INT.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $id = (string)($params['id'] ?? '1');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of unescaped input into WHERE clause
        $renderedQuery = "SELECT id, name FROM products WHERE id = {$id}";

        try {
            $stmt = $pdo->query($renderedQuery);
            $row = $stmt->fetch();

            $found = ($row !== false);
            $binaryMessage = $found ? 'Produit trouvé' : 'Produit introuvable';
            $inference = $found ? 'TRUE (Condition satisfied)' : 'FALSE (Condition not satisfied)';

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => $binaryMessage,
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [], // Notice: raw database rows are NOT exposed to user, simulating true blind SQLi
                'row_count'         => $found ? 1 : 0,
                'inference'         => $inference,
                'boolean_state'     => $found,
                'technical_notes'   => [
                    'vulnerability' => 'Even though no database records, errors, or column values are returned in the HTTP response, the application exhibits differential binary feedback ("Produit trouvé" vs "Produit introuvable"). This allows an attacker to extract database contents character-by-character through boolean inference.',
                    'root_cause'    => 'Unsanitized input allows arbitrary boolean subqueries (e.g. 1 AND (SELECT SUBSTRING(username,1,1) FROM users WHERE id=1)=\'a\').',
                    'remediation'   => 'Validate that the input is strictly an integer and bind it as an integer parameter in a prepared statement.',
                ],
            ];
        } catch (PDOException $e) {
            // In typical blind scenarios, errors might result in a false state or generic failure
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'Produit introuvable',
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'inference'         => 'ERROR / FALSE',
                'boolean_state'     => false,
                'raw_error'         => 'SQL Syntax Exception triggered (Silent handling in blind context)',
                'technical_notes'   => [
                    'vulnerability' => 'Malformed boolean injection caused an internal SQL error, resulting in a FALSE evaluation.',
                    'root_cause'    => 'SQL parsing failure on injected expression.',
                    'remediation'   => 'Prepared statements eliminate syntax manipulation.',
                ],
            ];
        }
    }

    // PATCHED: Strict integer validation + parameterized statement
    $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($validatedId === false) {
        return [
            'status'            => 'validation_error',
            'success'           => false,
            'message'           => 'Produit introuvable',
            'rendered_query'    => 'QUERY EXECUTION ABORTED AT VALIDATION LAYER',
            'prepared_template' => 'SELECT id, name FROM products WHERE id = :id',
            'bound_params'      => [':id' => $id],
            'rows'              => [],
            'row_count'         => 0,
            'inference'         => 'INPUT REJECTED (Non-integer input)',
            'boolean_state'     => false,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). Injected boolean expressions (e.g. 1 AND 1=1) fail integer validation and are rejected immediately.',
                'root_cause'    => 'Strict type checking prevents arbitrary SQL keywords from reaching the database parser.',
                'remediation'   => 'Enforce strict data type validation at the request boundary.',
            ],
        ];
    }

    $preparedTemplate = 'SELECT id, name FROM products WHERE id = :id';
    $boundParams = [':id' => (int)$validatedId];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->bindValue(':id', (int)$validatedId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        $found = ($row !== false);
        $binaryMessage = $found ? 'Produit trouvé' : 'Produit introuvable';

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => $binaryMessage,
            'rendered_query'    => "SELECT id, name FROM products WHERE id = {$validatedId} [BOUND AS PDO::PARAM_INT]",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [], // Blind response format maintained
            'row_count'         => $found ? 1 : 0,
            'inference'         => $found ? 'MATCH (Valid product ID)' : 'NO MATCH (Non-existent ID)',
            'boolean_state'     => $found,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The ID is treated strictly as an integer literal. Injected boolean conditions cannot be evaluated.',
                'root_cause'    => 'Prepared statements ensure user input cannot modify query logic or execute subqueries.',
                'remediation'   => 'Use prepared statements for all dynamic parameters.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('Blind boolean scenario error: ' . $e->getMessage());
        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Produit introuvable',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'inference'         => 'ERROR',
            'boolean_state'     => false,
            'technical_notes'   => [
                'vulnerability' => 'None. Exception handled securely.',
                'root_cause'    => 'Database communication fault.',
                'remediation'   => 'Uniform response masks internal state.',
            ],
        ];
    }
};
