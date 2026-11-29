<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/ScenarioRunner.php';

// Detect active scenario and mode from GET or POST
$scenarios = ScenarioRunner::getScenarios();
$scenarioKeys = array_keys($scenarios);
$defaultScenario = $scenarioKeys[0];

$activeScenarioId = (string)($_GET['scenario'] ?? $_POST['scenario'] ?? $defaultScenario);
if (!isset($scenarios[$activeScenarioId])) {
    $activeScenarioId = $defaultScenario;
}
$activeScenario = $scenarios[$activeScenarioId];

// Active security mode: 'vulnerable' vs 'patched'
$activeMode = (string)($_GET['mode'] ?? $_POST['mode'] ?? 'vulnerable');
$activeMode = ($activeMode === 'patched') ? 'patched' : 'vulnerable';

// Determine if this request is submitting an execution
$isSubmission = false;
$requestParams = [];

if ($activeScenario['method'] === 'POST') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $isSubmission = true;
        foreach ($activeScenario['parameters'] as $param) {
            $name = $param['name'];
            $requestParams[$name] = (string)($_POST[$name] ?? $param['default']);
        }
    }
} else {
    // GET method scenarios: submit when 'action=run' is present or parameters supplied
    if (isset($_GET['action']) && $_GET['action'] === 'run') {
        $isSubmission = true;
    }
    foreach ($activeScenario['parameters'] as $param) {
        $name = $param['name'];
        if (isset($_GET[$name])) {
            $isSubmission = true;
            $requestParams[$name] = (string)$_GET[$name];
        } else {
            $requestParams[$name] = (string)$param['default'];
        }
    }
}

// Fallback to defaults if no execution requested yet
if (!$isSubmission) {
    foreach ($activeScenario['parameters'] as $param) {
        $requestParams[$param['name']] = (string)$param['default'];
    }
}

// Execute scenario
$executionResult = ScenarioRunner::run($activeScenarioId, $activeMode, $requestParams);

// Check if JSON response is requested (AJAX fetch)
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_GET['format']) && $_GET['format'] === 'json');

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'scenario' => $activeScenario,
        'mode'     => $activeMode,
        'params'   => $requestParams,
        'result'   => $executionResult,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Check Database health
$dbHealth = Database::ping();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="author" content="QWlzc2EvQmFkcm8gRG9uZQ==">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>sqli-lab :: Application Security Engineering Laboratory</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="theme-burp">
    <!-- Top Application Bar -->
    <header class="app-header">
        <div class="header-branding">
            <div class="logo-box">
                <span class="logo-mark">PORT</span>
                <span class="logo-name">sqli-lab</span>
            </div>
            <span class="header-divider"></span>
            <div class="target-indicator">
                <span class="target-label">TARGET:</span>
                <span class="target-host">127.0.0.1:8080</span>
                <span class="target-badge">LOCAL-ONLY</span>
            </div>
            <div class="db-indicator">
                <span class="db-status-dot <?= ($dbHealth['status'] === 'connected') ? 'online' : 'offline' ?>"></span>
                <span class="db-label">DB: <?= ($dbHealth['status'] === 'connected') ? 'MYSQL 8.0 (SELECT-ONLY)' : 'DISCONNECTED' ?></span>
            </div>
        </div>

        <div class="header-controls">
            <!-- Security Mode Selector -->
            <div class="mode-toggle-group">
                <span class="mode-label">SECURITY MODE:</span>
                <a href="?scenario=<?= urlencode($activeScenarioId) ?>&mode=vulnerable" 
                   class="mode-btn btn-vulnerable <?= ($activeMode === 'vulnerable') ? 'active' : '' ?>">
                    <span class="indicator-sq"></span> VULNERABLE
                </a>
                <a href="?scenario=<?= urlencode($activeScenarioId) ?>&mode=patched" 
                   class="mode-btn btn-patched <?= ($activeMode === 'patched') ? 'active' : '' ?>">
                    <span class="indicator-sq"></span> PATCHED / CORRIGE
                </a>
            </div>
        </div>
    </header>

    <!-- App Shell (Navigation Rail + Main Workspace) -->
    <div class="app-shell">
        <!-- Left Navigation Rail -->
        <nav class="nav-rail">
            <div class="rail-header">
                <span class="rail-title">INSPECTION SUITE</span>
                <span class="rail-counter">7 SCENARIOS</span>
            </div>
            <ul class="scenario-list">
                <?php foreach ($scenarios as $key => $sc): 
                    $isActive = ($key === $activeScenarioId);
                ?>
                    <li class="scenario-item <?= $isActive ? 'active' : '' ?>">
                        <a href="?scenario=<?= urlencode($key) ?>&mode=<?= urlencode($activeMode) ?>" class="scenario-link">
                            <div class="scenario-meta-line">
                                <span class="method-tag tag-<?= strtolower($sc['method']) ?>"><?= htmlspecialchars($sc['method']) ?></span>
                                <span class="cwe-tag"><?= htmlspecialchars($sc['id']) ?></span>
                            </div>
                            <span class="scenario-name"><?= htmlspecialchars($sc['title']) ?></span>
                            <span class="scenario-subtext"><?= htmlspecialchars($sc['vulnerability']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="rail-footer">
                <div class="privilege-box">
                    <span class="priv-title">SECURITY BOUNDARY</span>
                    <p class="priv-desc">Application user [sqli_user] restricted strictly to SELECT. DROP, FILE, and administrative operations are revoked at database initialization.</p>
                </div>
            </div>
        </nav>

        <!-- Main Workspace -->
        <main class="workspace">
            <!-- Workspace Action Toolbar -->
            <div class="workspace-toolbar">
                <div class="toolbar-left">
                    <span class="scenario-badge">SCENARIO <?= strtoupper(htmlspecialchars($activeScenario['id'])) ?></span>
                    <h1 class="scenario-headline"><?= htmlspecialchars($activeScenario['title']) ?></h1>
                    <span class="meta-tag"><?= htmlspecialchars($activeScenario['cwe']) ?></span>
                    <span class="meta-tag"><?= htmlspecialchars($activeScenario['owasp']) ?></span>
                </div>
                <div class="toolbar-right">
                    <span class="mode-pill <?= ($activeMode === 'vulnerable') ? 'pill-vulnerable' : 'pill-patched' ?>">
                        MODE: <?= ($activeMode === 'vulnerable') ? 'VULNERABLE EXECUTION' : 'PATCHED (SECURE EXECUTION)' ?>
                    </span>
                </div>
            </div>

            <!-- Workspace Grid -->
            <div class="workspace-grid">
                <!-- Column 1: Attack Surface & Request Builder -->
                <section class="panel-section request-panel">
                    <div class="panel-head">
                        <div class="panel-head-title">
                            <span class="panel-tag">PANEL 01</span>
                            <h2>Attack Surface & Request Builder</h2>
                        </div>
                        <span class="http-badge"><?= htmlspecialchars($activeScenario['method']) ?> <?= htmlspecialchars($activeScenario['endpoint']) ?></span>
                    </div>

                    <div class="panel-body">
                        <p class="scenario-desc"><?= htmlspecialchars($activeScenario['summary']) ?></p>

                        <!-- Preset Buttons -->
                        <div class="preset-section">
                            <span class="section-subhead">PAYLOAD TEMPLATES / PRESETS:</span>
                            <div class="preset-button-bar">
                                <?php foreach ($activeScenario['presets'] as $pKey => $preset): ?>
                                    <button type="button" 
                                            class="btn-preset" 
                                            data-preset="<?= htmlspecialchars(json_encode($preset['values'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>"
                                            title="<?= htmlspecialchars($preset['desc']) ?>">
                                        <?= htmlspecialchars($preset['label']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Parameter Form -->
                        <form id="scenarioForm" 
                              action="?scenario=<?= urlencode($activeScenarioId) ?>&mode=<?= urlencode($activeMode) ?>" 
                              method="<?= ($activeScenario['method'] === 'POST') ? 'POST' : 'GET' ?>" 
                              class="request-form">
                            <input type="hidden" name="scenario" value="<?= htmlspecialchars($activeScenarioId) ?>">
                            <input type="hidden" name="mode" id="formModeInput" value="<?= htmlspecialchars($activeMode) ?>">
                            <?php if ($activeScenario['method'] === 'GET'): ?>
                                <input type="hidden" name="action" value="run">
                            <?php endif; ?>

                            <div class="form-fields">
                                <?php foreach ($activeScenario['parameters'] as $param): 
                                    $val = (string)($requestParams[$param['name']] ?? $param['default']);
                                ?>
                                    <div class="form-group">
                                        <div class="label-row">
                                            <label for="param_<?= htmlspecialchars($param['name']) ?>"><?= htmlspecialchars($param['label']) ?></label>
                                            <span class="param-type-badge"><?= htmlspecialchars($param['type']) ?></span>
                                        </div>
                                        <input type="<?= htmlspecialchars($param['type']) ?>" 
                                               id="param_<?= htmlspecialchars($param['name']) ?>" 
                                               name="<?= htmlspecialchars($param['name']) ?>" 
                                               value="<?= htmlspecialchars($val) ?>" 
                                               placeholder="<?= htmlspecialchars($param['placeholder']) ?>"
                                               class="input-field" 
                                               required>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="form-actions">
                                <button type="submit" id="btnSubmitRequest" class="btn-execute">
                                    <span class="btn-icon"></span> SEND REQUEST
                                </button>
                                <button type="button" id="btnResetDefaults" class="btn-secondary">RESET INPUTS</button>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- Column 2: SQL Query & Latency Inspector -->
                <section class="panel-section inspector-panel">
                    <div class="panel-head">
                        <div class="panel-head-title">
                            <span class="panel-tag">PANEL 02</span>
                            <h2>SQL Execution & Latency Telemetry</h2>
                        </div>
                        <div class="telemetry-chips">
                            <span class="chip-metric">
                                <span class="chip-label">LATENCY:</span>
                                <span class="chip-val" id="telemetryLatency"><?= number_format((float)$executionResult['execution_time_ms'], 2) ?> ms</span>
                            </span>
                            <span class="chip-metric">
                                <span class="chip-label">ROWS:</span>
                                <span class="chip-val" id="telemetryRows"><?= (int)$executionResult['row_count'] ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="panel-body">
                        <!-- Query View Selector -->
                        <div class="query-block">
                            <div class="query-block-header">
                                <span class="query-title">RENDERED / EXECUTED SQL QUERY</span>
                                <span class="query-mode-badge <?= ($activeMode === 'vulnerable') ? 'badge-raw' : 'badge-prepared' ?>">
                                    <?= ($activeMode === 'vulnerable') ? 'DYNAMIC STRING CONCATENATION' : 'PREPARED / PARAMETERIZED' ?>
                                </span>
                            </div>
                            <pre class="code-view"><code id="codeRenderedQuery"><?= htmlspecialchars((string)($executionResult['rendered_query'] ?? '')) ?></code></pre>
                        </div>

                        <?php if (!empty($executionResult['prepared_template'])): ?>
                            <div class="query-block">
                                <div class="query-block-header">
                                    <span class="query-title">PREPARED STATEMENT TEMPLATE</span>
                                    <span class="query-mode-badge badge-template">SERVER-SIDE PREPARED</span>
                                </div>
                                <pre class="code-view code-template"><code id="codePreparedTemplate"><?= htmlspecialchars((string)$executionResult['prepared_template']) ?></code></pre>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($executionResult['bound_params'])): ?>
                            <div class="query-block">
                                <div class="query-block-header">
                                    <span class="query-title">BOUND PARAMETERS (LITERAL DATA BINDINGS)</span>
                                </div>
                                <pre class="code-view code-params"><code id="codeBoundParams"><?= htmlspecialchars(json_encode($executionResult['bound_params'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></code></pre>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Column 3: Response & Data Output -->
                <section class="panel-section response-panel">
                    <div class="panel-head">
                        <div class="panel-head-title">
                            <span class="panel-tag">PANEL 03</span>
                            <h2>HTTP Response & Database Output</h2>
                        </div>
                        <span class="status-indicator-badge status-<?= htmlspecialchars($executionResult['status']) ?>" id="badgeResponseStatus">
                            STATUS: <?= strtoupper(htmlspecialchars($executionResult['status'])) ?>
                        </span>
                    </div>

                    <div class="panel-body" id="responseContainer">
                        <!-- Message Box -->
                        <div class="response-message-banner banner-<?= htmlspecialchars($executionResult['status']) ?>" id="responseBanner">
                            <span class="banner-title"><?= ($executionResult['success']) ? 'REQUEST EXECUTED' : 'EXECUTION NOTICE' ?>:</span>
                            <span class="banner-text" id="responseBannerText"><?= htmlspecialchars($executionResult['message']) ?></span>
                        </div>

                        <!-- Special Output: Authentication Card -->
                        <?php if ($activeScenarioId === 'auth' && !empty($executionResult['auth_user'])): ?>
                            <div class="auth-card" id="authResultCard">
                                <div class="auth-card-header">AUTHENTICATED IDENTITY PROFILE</div>
                                <div class="auth-card-body">
                                    <div class="auth-prop">
                                        <span class="auth-key">USER ID:</span>
                                        <span class="auth-val"><?= htmlspecialchars((string)$executionResult['auth_user']['id']) ?></span>
                                    </div>
                                    <div class="auth-prop">
                                        <span class="auth-key">USERNAME:</span>
                                        <span class="auth-val bold"><?= htmlspecialchars((string)$executionResult['auth_user']['username']) ?></span>
                                    </div>
                                    <div class="auth-prop">
                                        <span class="auth-key">SECURITY ROLE:</span>
                                        <span class="auth-val badge-role"><?= htmlspecialchars((string)$executionResult['auth_user']['role']) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Special Output: Blind Boolean / Time Inference -->
                        <?php if (!empty($executionResult['inference'])): ?>
                            <div class="inference-card" id="inferenceCard">
                                <div class="inference-title">INFERENCE EVALUATION STATE:</div>
                                <div class="inference-val" id="inferenceVal"><?= htmlspecialchars($executionResult['inference']) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Special Output: Raw Error Trace -->
                        <?php if (!empty($executionResult['raw_error'])): ?>
                            <div class="error-trace-block" id="rawErrorBlock">
                                <div class="error-trace-header">RAW DATABASE EXCEPTION TRACE (INFORMATION DISCLOSURE)</div>
                                <pre class="error-trace-body" id="rawErrorText"><?= htmlspecialchars($executionResult['raw_error']) ?></pre>
                            </div>
                        <?php endif; ?>

                        <!-- Table of Results -->
                        <?php if (!empty($executionResult['rows'])): ?>
                            <div class="table-container" id="resultsTableContainer">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <?php foreach (array_keys($executionResult['rows'][0]) as $col): ?>
                                                <th><?= htmlspecialchars((string)$col) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="resultsTableBody">
                                        <?php foreach ($executionResult['rows'] as $row): ?>
                                            <tr>
                                                <?php foreach ($row as $val): ?>
                                                    <td><?= htmlspecialchars((string)$val) ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-results-box" id="emptyNotice">
                                <span class="empty-title">NO RECORD ROWS RETURNED</span>
                                <span class="empty-desc">The query returned zero records or operated in blind/boolean evaluation context.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Column 4: Technical Root-Cause & Remediation -->
                <section class="panel-section remediation-panel">
                    <div class="panel-head">
                        <div class="panel-head-title">
                            <span class="panel-tag">PANEL 04</span>
                            <h2>Technical Root-Cause & Remediation Analysis</h2>
                        </div>
                        <span class="remediation-badge">SECURE CODE REVIEW</span>
                    </div>

                    <div class="panel-body">
                        <div class="analysis-card">
                            <h3 class="analysis-heading">VULNERABILITY MECHANISM & EXPLOIT DYNAMICS</h3>
                            <p class="analysis-text" id="analysisVulnerability">
                                <?= htmlspecialchars((string)($executionResult['technical_notes']['vulnerability'] ?? 'N/A')) ?>
                            </p>
                        </div>

                        <div class="analysis-card">
                            <h3 class="analysis-heading">STRUCTURAL ROOT CAUSE</h3>
                            <p class="analysis-text" id="analysisRootCause">
                                <?= htmlspecialchars((string)($executionResult['technical_notes']['root_cause'] ?? 'N/A')) ?>
                            </p>
                        </div>

                        <div class="analysis-card">
                            <h3 class="analysis-heading">DEFENSIVE ENGINEERING REMEDIATION</h3>
                            <p class="analysis-text" id="analysisRemediation">
                                <?= htmlspecialchars((string)($executionResult['technical_notes']['remediation'] ?? 'N/A')) ?>
                            </p>
                        </div>

                        <div class="remediation-guidelines">
                            <span class="guideline-title">SECURE CODING STANDARDS APPLIED IN THIS SCENARIO:</span>
                            <ul class="guidelines-list">
                                <li>Always separate SQL syntax from untrusted data using prepared statements.</li>
                                <li>Bind numeric values with explicit integer types (PDO::PARAM_INT).</li>
                                <li>For clauses where parameters are invalid syntax (ORDER BY, identifiers), enforce strict server-side allowlists.</li>
                                <li>Log detailed database exceptions internally; never display raw stack traces to users.</li>
                            </ul>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- App JavaScript -->
    <script src="assets/app.js"></script>
</body>
</html>
