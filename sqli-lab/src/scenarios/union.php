<?php
declare(strict_types=1);

/**
 * Scenario 3: UNION-Based SQL Injection (union.php)
 * Vulnerability: Dynamic parameter interpolation allowing UNION SELECT injection to extract arbitrary tables.
 * Remediation: Strict integer type validation + PDO prepared statement with PDO::PARAM_INT.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $category = (string)($params['category_id'] ?? '1');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of user-controlled category_id
        $renderedQuery = "SELECT id, name, price FROM products WHERE category_id = {$category}";

        try {
            $stmt = $pdo->query($renderedQuery);
            $rows = $stmt->fetchAll();

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => sprintf('Query executed. Retrieved %d record(s).', count($rows)),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => $rows,
                'row_count'         => count($rows),
                'technical_notes'   => [
                    'vulnerability' => 'By injecting a UNION SELECT clause with matching column count (3 columns: id, name, price), an attacker can extract data from unrelated tables such as users (e.g. id, username, password_plain).',
                    'root_cause'    => 'Direct string concatenation in the WHERE clause enables the injection of compound queries.',
                    'remediation'   => 'Enforce strict integer validation and bind the category parameter using a PDO prepared statement.',
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'SQL Error: ' . $e->getMessage(),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'raw_error'         => $e->getMessage(),
                'technical_notes'   => [
                    'vulnerability' => 'Column count mismatch or data type incompatibility in UNION query revealed via database error.',
                    'root_cause'    => 'The injected UNION query must have the exact same number of columns and compatible types as the original query.',
                    'remediation'   => 'Use parameterized queries to render UNION injection syntax completely inert.',
                ],
            ];
        }
    }

    // PATCHED: Strict integer validation + prepared statement
    $validatedCat = filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($validatedCat === false) {
        return [
            'status'            => 'validation_error',
            'success'           => false,
            'message'           => 'Input Validation Error: Parameter [category_id] must be a valid integer.',
            'rendered_query'    => 'QUERY EXECUTION ABORTED AT VALIDATION LAYER',
            'prepared_template' => 'SELECT id, name, price FROM products WHERE category_id = :category_id',
            'bound_params'      => [':category_id' => $category],
            'rows'              => [],
            'row_count'         => 0,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The injection string is stopped at the controller input validation stage.',
                'root_cause'    => 'Non-numeric input is detected and blocked before database dispatch.',
                'remediation'   => 'Combine strict input validation with parameterized queries for complete defense-in-depth.',
            ],
        ];
    }

    $preparedTemplate = 'SELECT id, name, price FROM products WHERE category_id = :category_id';
    $boundParams = [':category_id' => (int)$validatedCat];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->bindValue(':category_id', (int)$validatedCat, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => sprintf('Secure query executed. Retrieved %d record(s).', count($rows)),
            'rendered_query'    => "SELECT id, name, price FROM products WHERE category_id = {$validatedCat} [BOUND AS PDO::PARAM_INT]",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => $rows,
            'row_count'         => count($rows),
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The category ID is bound as an integer literal, making UNION injection syntactically impossible.',
                'root_cause'    => 'Parameterized queries ensure user input cannot modify the query structure.',
                'remediation'   => 'Always use prepared statements for queries involving user parameters.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('UNION scenario error: ' . $e->getMessage());
        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Database query error occurred.',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'raw_error'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None. Errors are captured internally without exposing schema details.',
                'root_cause'    => 'Unexpected database failure.',
                'remediation'   => 'Sanitize all user-facing error outputs.',
            ],
        ];
    }
};
