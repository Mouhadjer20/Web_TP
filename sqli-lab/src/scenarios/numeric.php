<?php
declare(strict_types=1);

/**
 * Scenario 2: Numeric SQL Injection (numeric.php)
 * Vulnerability: Direct interpolation of unquoted numeric parameter into WHERE clause.
 * Remediation: Strict integer type validation + PDO prepared statement with PDO::PARAM_INT.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $id = (string)($params['id'] ?? '1');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of unescaped numeric input
        $renderedQuery = "SELECT id, name, email, department FROM students WHERE id = {$id}";

        try {
            $stmt = $pdo->query($renderedQuery);
            $rows = $stmt->fetchAll();

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => sprintf('Query executed successfully. Retrieved %d record(s).', count($rows)),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => $rows,
                'row_count'         => count($rows),
                'technical_notes'   => [
                    'vulnerability' => 'Because numeric fields in SQL do not require quotation marks, an attacker can append boolean operators or UNION clauses directly without needing to break out of single quotes.',
                    'root_cause'    => 'Unsanitized parameter interpolation into dynamic numeric SQL context.',
                    'remediation'   => 'Enforce strict integer validation using filter_var() or ctype_digit(), and bind the value using PDO::PARAM_INT.',
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'Database Error: ' . $e->getMessage(),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'raw_error'         => $e->getMessage(),
                'technical_notes'   => [
                    'vulnerability' => 'The injected syntax caused a database parsing error.',
                    'root_cause'    => 'Malformed SQL generated from untrusted user input.',
                    'remediation'   => 'Use prepared statements to separate code from input.',
                ],
            ];
        }
    }

    // PATCHED: Strict type casting/validation + PDO prepared statement
    $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($validatedId === false) {
        return [
            'status'            => 'validation_error',
            'success'           => false,
            'message'           => 'Input Validation Error: Parameter [id] must be a strictly positive integer.',
            'rendered_query'    => 'QUERY EXECUTION ABORTED AT VALIDATION LAYER',
            'prepared_template' => 'SELECT id, name, email, department FROM students WHERE id = :id',
            'bound_params'      => [':id' => $id],
            'rows'              => [],
            'row_count'         => 0,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The injection attempt is intercepted and halted before any SQL is generated or sent to the database.',
                'root_cause'    => 'Defense-in-depth: Input validation acts as the first defensive barrier against malformed types.',
                'remediation'   => 'Always validate data types (integers, dates, enums) at the boundary before passing to persistence layer.',
            ],
        ];
    }

    $preparedTemplate = 'SELECT id, name, email, department FROM students WHERE id = :id';
    $boundParams = [':id' => (int)$validatedId];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->bindValue(':id', (int)$validatedId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => sprintf('Secure query executed. Retrieved %d record(s).', count($rows)),
            'rendered_query'    => "SELECT id, name, email, department FROM students WHERE id = {$validatedId} [BOUND AS PDO::PARAM_INT]",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => $rows,
            'row_count'         => count($rows),
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The input is guaranteed to be an integer and is bound strictly as an integer literal.',
                'root_cause'    => 'Combined integer validation and parameterized execution neutralize any SQL injection payload.',
                'remediation'   => 'Standardize on parameterized queries across all database access layers.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('Numeric scenario error: ' . $e->getMessage());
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
                'vulnerability' => 'None. Internal exceptions logged and sanitized.',
                'root_cause'    => 'Unexpected database communication fault.',
                'remediation'   => 'Ensure consistent exception handling across endpoints.',
            ],
        ];
    }
};
