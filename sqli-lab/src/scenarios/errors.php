<?php
declare(strict_types=1);

/**
 * Scenario 4: Error-Based SQL Injection (errors.php)
 * Vulnerability: String interpolation in LIKE query + detailed raw database error exposure.
 * Remediation: Parameterized LIKE query + centralized internal logging with generic user error response.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $q = (string)($params['q'] ?? 'Security');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of unescaped search string into LIKE clause
        $renderedQuery = "SELECT id, name, price FROM products WHERE name LIKE '%{$q}%'";

        try {
            $stmt = $pdo->query($renderedQuery);
            $rows = $stmt->fetchAll();

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => sprintf('Search completed successfully. Found %d matching item(s).', count($rows)),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => $rows,
                'row_count'         => count($rows),
                'raw_error'         => null,
                'technical_notes'   => [
                    'vulnerability' => 'The search query interpolates unescaped input inside quotes. An attacker can break out with a single quote and use error-triggering functions (e.g. EXTRACTVALUE or UPDATEXML) to exfiltrate database data directly inside error messages.',
                    'root_cause'    => 'Unsanitized string interpolation and dangerous display of raw database exception messages directly to the client.',
                    'remediation'   => 'Use parameterized queries for LIKE clauses and suppress raw database stack traces in production responses.',
                ],
            ];
        } catch (PDOException $e) {
            // VULNERABLE PRACTICE: Exposing full internal database error and stack trace
            $fullTrace = sprintf(
                "PDOException [Code %s] (SQLSTATE %s):\nMessage: %s\nFailed Query: %s\nStack Trace:\n%s",
                (string)$e->getCode(),
                $e->errorInfo[0] ?? 'N/A',
                $e->getMessage(),
                $renderedQuery,
                $e->getTraceAsString()
            );

            return [
                'status'            => 'sql_error',
                'success'           => false,
                'message'           => 'Database Query Failure: ' . $e->getMessage(),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'raw_error'         => $fullTrace,
                'technical_notes'   => [
                    'vulnerability' => 'CRITICAL INFORMATION DISCLOSURE: Detailed database error exposed. If an XPath function like EXTRACTVALUE(1, CONCAT(0x7e, @@version, 0x7e)) was used, the exfiltrated data is embedded directly in the error message.',
                    'root_cause'    => 'Application catches database exceptions and renders them unfiltered to the client view.',
                    'remediation'   => 'Never display raw database exceptions. Log them internally to secure system logs and return a uniform generic error message.',
                ],
            ];
        }
    }

    // PATCHED: Parameterized LIKE statement with wildcards in bound value
    $preparedTemplate = 'SELECT id, name, price FROM products WHERE name LIKE :q';
    $likeParam = '%' . $q . '%';
    $boundParams = [':q' => $likeParam];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->execute($boundParams);
        $rows = $stmt->fetchAll();

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => sprintf('Secure search completed. Found %d matching item(s).', count($rows)),
            'rendered_query'    => "SELECT id, name, price FROM products WHERE name LIKE :q [BOUND: :q = '{$likeParam}']",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => $rows,
            'row_count'         => count($rows),
            'raw_error'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The search parameter is bound strictly as data. Single quotes, percent signs, and function calls are treated as literal characters.',
                'root_cause'    => 'Parameterization ensures user input cannot escape the literal string context or trigger syntax errors.',
                'remediation'   => 'Always attach LIKE wildcards (%) in the PHP value binding rather than interpolating them in SQL syntax.',
            ],
        ];
    } catch (PDOException $e) {
        // SECURE PRACTICE: Log details internally, return clean generic message to client
        error_log(sprintf('SQL Error in search scenario: %s [Query: %s]', $e->getMessage(), $preparedTemplate));

        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Search service error: Unable to process request. Please refine your query.',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'raw_error'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). Technical database errors are logged internally to error_log() and suppressed from HTTP output.',
                'root_cause'    => 'Proper error abstraction prevents database fingerprinting and error-based data extraction.',
                'remediation'   => 'Maintain generic customer-facing error messages across all API and web endpoints.',
            ],
        ];
    }
};
