/**
 * sqli-lab :: Application Security Engineering Laboratory
 * Frontend Controller (Vanilla JavaScript)
 * Constraints: Zero Emojis Anywhere; Asynchronous Multi-Panel Inspector Workflow
 */

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const form = document.getElementById('scenarioForm');
    const btnSubmit = document.getElementById('btnSubmitRequest');
    const btnReset = document.getElementById('btnResetDefaults');
    const presetButtons = document.querySelectorAll('.btn-preset');
    const modeButtons = document.querySelectorAll('.mode-btn');

    // Telemetry & Inspector elements
    const elTelemetryLatency = document.getElementById('telemetryLatency');
    const elTelemetryRows = document.getElementById('telemetryRows');
    const elCodeRenderedQuery = document.getElementById('codeRenderedQuery');
    const elCodePreparedTemplate = document.getElementById('codePreparedTemplate');
    const elCodeBoundParams = document.getElementById('codeBoundParams');

    // Response elements
    const elBadgeResponseStatus = document.getElementById('badgeResponseStatus');
    const elResponseBanner = document.getElementById('responseBanner');
    const elResponseBannerText = document.getElementById('responseBannerText');
    const elResponseContainer = document.getElementById('responseContainer');

    // Analysis elements
    const elAnalysisVulnerability = document.getElementById('analysisVulnerability');
    const elAnalysisRootCause = document.getElementById('analysisRootCause');
    const elAnalysisRemediation = document.getElementById('analysisRemediation');

    /**
     * Handle Preset Clicks
     * Populates form inputs with the preset dictionary and triggers immediate execution.
     */
    presetButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const rawData = btn.getAttribute('data-preset');
            if (!rawData) return;

            try {
                const values = JSON.parse(rawData);
                for (const key in values) {
                    if (Object.prototype.hasOwnProperty.call(values, key)) {
                        const input = document.getElementById('param_' + key);
                        if (input) {
                            input.value = values[key];
                            // Flash input field briefly to indicate selection
                            input.classList.add('flash-highlight');
                            setTimeout(function () {
                                input.classList.remove('flash-highlight');
                            }, 350);
                        }
                    }
                }
                // Automatically execute request with chosen preset
                executeScenarioRequest();
            } catch (err) {
                console.error('[sqli-lab] Failed to parse preset values:', err);
            }
        });
    });

    /**
     * Reset inputs to initial baseline
     */
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            const inputs = form.querySelectorAll('.input-field');
            inputs.forEach(function (input) {
                const defaultVal = input.getAttribute('placeholder') || '';
                if (defaultVal) {
                    input.value = defaultVal.replace(/^Enter [^:]+ \(e\.g\. (.*)\)$/, '$1');
                }
            });
        });
    }

    /**
     * Intercept form submission for smooth in-page execution telemetry
     */
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            executeScenarioRequest();
        });
    }

    /**
     * Asynchronous scenario execution handler
     */
    function executeScenarioRequest() {
        if (!form) return;

        const formData = new FormData(form);
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const actionUrl = form.getAttribute('action') || window.location.href;

        // Set visual loading state
        const originalBtnText = btnSubmit.innerHTML;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="loading-spinner"></span> EXECUTING...';

        let fetchUrl = actionUrl;
        const fetchOptions = {
            method: method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        };

        if (method === 'GET') {
            const urlObj = new URL(actionUrl, window.location.origin);
            urlObj.searchParams.set('format', 'json');
            formData.forEach(function (value, key) {
                urlObj.searchParams.set(key, value);
            });
            fetchUrl = urlObj.toString();
        } else {
            // POST method: append format=json to query string
            const urlObj = new URL(actionUrl, window.location.origin);
            urlObj.searchParams.set('format', 'json');
            fetchUrl = urlObj.toString();
            fetchOptions.body = formData;
        }

        fetch(fetchUrl, fetchOptions)
            .then(function (response) {
                if (!response.ok && response.status !== 500) {
                    throw new Error('HTTP Status ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                renderExecutionTelemetry(data);
            })
            .catch(function (error) {
                console.error('[sqli-lab] Execution failed:', error);
                if (elResponseBannerText) {
                    elResponseBannerText.textContent = 'Execution network error: ' + error.message;
                }
            })
            .finally(function () {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalBtnText;
            });
    }

    /**
     * Render received JSON telemetry into inspector panes
     */
    function renderExecutionTelemetry(data) {
        const result = data.result || {};
        const scenario = data.scenario || {};

        // 1. Update Telemetry Chips (Panel 02)
        if (elTelemetryLatency) {
            elTelemetryLatency.textContent = (result.execution_time_ms !== undefined)
                ? Number(result.execution_time_ms).toFixed(2) + ' ms'
                : '0.00 ms';
        }
        if (elTelemetryRows) {
            elTelemetryRows.textContent = result.row_count !== undefined ? result.row_count : '0';
        }

        // 2. Update Rendered & Prepared Query Code Blocks
        if (elCodeRenderedQuery) {
            elCodeRenderedQuery.textContent = result.rendered_query || 'N/A';
        }

        const templateParent = elCodePreparedTemplate ? elCodePreparedTemplate.closest('.query-block') : null;
        if (templateParent) {
            if (result.prepared_template) {
                templateParent.style.display = 'flex';
                elCodePreparedTemplate.textContent = result.prepared_template;
            } else {
                templateParent.style.display = 'none';
            }
        }

        const boundParent = elCodeBoundParams ? elCodeBoundParams.closest('.query-block') : null;
        if (boundParent) {
            if (result.bound_params && Object.keys(result.bound_params).length > 0) {
                boundParent.style.display = 'flex';
                elCodeBoundParams.textContent = JSON.stringify(result.bound_params, null, 2);
            } else {
                boundParent.style.display = 'none';
            }
        }

        // 3. Update Response Status & Banner (Panel 03)
        const statusStr = (result.status || 'unknown').toLowerCase();
        if (elBadgeResponseStatus) {
            elBadgeResponseStatus.className = 'status-indicator-badge status-' + statusStr;
            elBadgeResponseStatus.textContent = 'STATUS: ' + statusStr.toUpperCase();
        }

        if (elResponseBanner) {
            elResponseBanner.className = 'response-message-banner banner-' + statusStr;
        }
        if (elResponseBannerText) {
            elResponseBannerText.textContent = result.message || '';
        }

        // 4. Update Dynamic Output Sections (Auth Card, Inference, Error, Tables)
        updateOutputPane(result, scenario);

        // 5. Update Remediation Notes (Panel 04)
        if (result.technical_notes) {
            if (elAnalysisVulnerability) {
                elAnalysisVulnerability.textContent = result.technical_notes.vulnerability || 'N/A';
            }
            if (elAnalysisRootCause) {
                elAnalysisRootCause.textContent = result.technical_notes.root_cause || 'N/A';
            }
            if (elAnalysisRemediation) {
                elAnalysisRemediation.textContent = result.technical_notes.remediation || 'N/A';
            }
        }
    }

    /**
     * Reconstruct and update Panel 03 content
     */
    function updateOutputPane(result, scenario) {
        // Remove existing dynamic sub-blocks while preserving message banner
        const dynamicSelectors = ['.auth-card', '.inference-card', '.error-trace-block', '.table-container', '.empty-results-box'];
        dynamicSelectors.forEach(function (sel) {
            const el = elResponseContainer.querySelector(sel);
            if (el) el.remove();
        });

        // A. Auth Card if present
        if (scenario.id === 'auth' && result.auth_user) {
            const authCard = document.createElement('div');
            authCard.className = 'auth-card';
            authCard.innerHTML = [
                '<div class="auth-card-header">AUTHENTICATED IDENTITY PROFILE</div>',
                '<div class="auth-card-body">',
                '  <div class="auth-prop"><span class="auth-key">USER ID:</span><span class="auth-val">' + escapeHtml(result.auth_user.id) + '</span></div>',
                '  <div class="auth-prop"><span class="auth-key">USERNAME:</span><span class="auth-val bold">' + escapeHtml(result.auth_user.username) + '</span></div>',
                '  <div class="auth-prop"><span class="auth-key">SECURITY ROLE:</span><span class="auth-val badge-role">' + escapeHtml(result.auth_user.role) + '</span></div>',
                '</div>'
            ].join('');
            elResponseContainer.appendChild(authCard);
        }

        // B. Inference Card if present
        if (result.inference) {
            const infCard = document.createElement('div');
            infCard.className = 'inference-card';
            infCard.innerHTML = [
                '<div class="inference-title">INFERENCE EVALUATION STATE:</div>',
                '<div class="inference-val">' + escapeHtml(result.inference) + '</div>'
            ].join('');
            elResponseContainer.appendChild(infCard);
        }

        // C. Raw Error Trace if present
        if (result.raw_error) {
            const errorBlock = document.createElement('div');
            errorBlock.className = 'error-trace-block';
            errorBlock.innerHTML = [
                '<div class="error-trace-header">RAW DATABASE EXCEPTION TRACE (INFORMATION DISCLOSURE)</div>',
                '<pre class="error-trace-body">' + escapeHtml(result.raw_error) + '</pre>'
            ].join('');
            elResponseContainer.appendChild(errorBlock);
        }

        // D. Result Data Table or Empty Notice
        if (result.rows && Array.isArray(result.rows) && result.rows.length > 0) {
            const tableWrap = document.createElement('div');
            tableWrap.className = 'table-container';

            const table = document.createElement('table');
            table.className = 'data-table';

            // Headers
            const thead = document.createElement('thead');
            const trHead = document.createElement('tr');
            const columns = Object.keys(result.rows[0]);
            columns.forEach(function (col) {
                const th = document.createElement('th');
                th.textContent = col;
                trHead.appendChild(th);
            });
            thead.appendChild(trHead);
            table.appendChild(thead);

            // Body
            const tbody = document.createElement('tbody');
            result.rows.forEach(function (row) {
                const tr = document.createElement('tr');
                columns.forEach(function (col) {
                    const td = document.createElement('td');
                    td.textContent = row[col] !== null ? String(row[col]) : 'NULL';
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });
            table.appendChild(tbody);

            tableWrap.appendChild(table);
            elResponseContainer.appendChild(tableWrap);
        } else if (!result.auth_user && !result.raw_error && !result.inference) {
            const emptyBox = document.createElement('div');
            emptyBox.className = 'empty-results-box';
            emptyBox.innerHTML = [
                '<span class="empty-title">NO RECORD ROWS RETURNED</span>',
                '<span class="empty-desc">The query returned zero records or operated in blind/boolean evaluation context.</span>'
            ].join('');
            elResponseContainer.appendChild(emptyBox);
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
