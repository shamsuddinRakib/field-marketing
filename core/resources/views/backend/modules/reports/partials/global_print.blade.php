<script>
    window.ReportPrint = (function() {
        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderCells(cells, tag) {
            return cells.map(function(cell) {
                if (cell !== null && typeof cell === 'object') {
                    const attrs = [];
                    if (cell.colspan) attrs.push('colspan="' + Number(cell.colspan) + '"');
                    if (cell.rowspan) attrs.push('rowspan="' + Number(cell.rowspan) + '"');
                    const align = cell.align ? 'text-' + cell.align : '';
                    const cls = [align, cell.className || ''].filter(Boolean).join(' ');
                    if (cls) attrs.push('class="' + esc(cls) + '"');
                    const content = cell.html !== undefined ? cell.html : esc(cell.text ?? '');
                    return '<' + tag + (attrs.length ? ' ' + attrs.join(' ') : '') + '>' + content +
                        '</' + tag + '>';
                }
                return '<' + tag + '>' + esc(cell) + '</' + tag + '>';
            }).join('');
        }

        function buildTableHtml(sec) {
            let html = '';
            if (sec.sectionTitle) {
                html += '<div class="rp-section-title">' + esc(sec.sectionTitle) + '</div>';
            }

            html += '<table class="rp-table">';

            const headerRows = sec.headerRows || (sec.columns ? [sec.columns] : []);
            if (headerRows.length) {
                html += '<thead>';
                headerRows.forEach(function(hRow) {
                    html += '<tr>' + renderCells(hRow, 'th') + '</tr>';
                });
                html += '</thead>';
            }

            html += '<tbody>';
            const rows = sec.rows || [];
            if (!rows.length) {
                const colCount = (headerRows[headerRows.length - 1] || []).length || 1;
                html += '<tr><td colspan="' + colCount +
                    '" class="text-center rp-muted">No records found.</td></tr>';
            } else {
                rows.forEach(function(row) {
                    html += '<tr>' + renderCells(row, 'td') + '</tr>';
                });
            }
            html += '</tbody>';

            const footerRows = sec.footerRows || [];
            if (footerRows.length) {
                html += '<tfoot>';
                footerRows.forEach(function(fRow) {
                    const trCls = (fRow && !Array.isArray(fRow) && fRow.className) ? ' class="' + esc(
                        fRow.className) + '"' : '';
                    const cells = Array.isArray(fRow) ? fRow : (fRow.cells || []);
                    html += '<tr' + trCls + '>' + renderCells(cells, 'td') + '</tr>';
                });
                html += '</tfoot>';
            }

            html += '</table>';
            return html;
        }

        function print(opts) {
            opts = opts || {};
            const company = opts.company || 'The Royal Scientific Publications';
            const department = opts.department || 'Field Marketing Department';
            const title = opts.title || 'Report';
            const subtitle = opts.subtitle || '';
            const orientation = opts.orientation === 'landscape' ? 'landscape' : 'portrait';
            const note = opts.note || '';

            const sections = opts.sections && opts.sections.length ?
                opts.sections :
                [{
                    headerRows: opts.headerRows,
                    columns: opts.columns,
                    rows: opts.rows || [],
                    footerRows: opts.footerRows || []
                }];

            const tablesHtml = sections.map(function(sec) {
                return '<div class="rp-section">' + buildTableHtml(sec) + '</div>';
            }).join('');

            const docHtml = `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>${esc(title)}</title>
    <style>
        @page { size: A4 ${orientation}; margin: 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            margin: 0;
            padding: 0;
            font-size: 11px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .rp-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .rp-company {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 2px;
            color: #0f172a;
        }
        .rp-dept {
            font-size: 12px;
            font-weight: 600;
            margin: 0 0 2px;
            color: #1e293b;
        }
        .rp-title {
            font-size: 13px;
            font-weight: 700;
            margin: 2px 0;
            color: #0f172a;
        }
        .rp-subtitle {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin: 2px 0 0;
        }
        .rp-section {
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .rp-section-title {
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            margin: 8px 0 6px;
            color: #0f172a;
        }
        .rp-table {
            width: 100%;
            border-collapse: collapse;
        }
        .rp-table th {
            background-color: #2c4a6b !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 10.5px;
            padding: 6px 6px;
            border: 1px solid #cbd5e1;
            text-align: center;
        }
        .rp-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 10.5px;
        }
        .rp-table tbody tr:nth-child(even) td {
            background-color: #f8fafc !important;
        }
        .rp-table tfoot tr td {
            background-color: #e2e8f0 !important;
            font-weight: 700;
        }
        .rp-table tfoot tr.rp-progress-row td {
            background-color: #f8fafc !important;
            font-weight: 700;
        }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right, .text-end { text-align: right !important; }
        .fw-bold { font-weight: 700 !important; }
        .rp-up { color: #15803d !important; font-weight: 700; }
        .rp-down { color: #dc2626 !important; font-weight: 700; }
        .rp-muted { color: #64748b !important; }
        .rp-note {
            margin-top: 10px;
            font-size: 10px;
            font-weight: 700;
            color: #334155;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="rp-header">
        <div class="rp-company">${esc(company)}</div>
        <div class="rp-dept">${esc(department)}</div>
        <div class="rp-title">${esc(title)}</div>
        ${subtitle ? '<div class="rp-subtitle">' + esc(subtitle) + '</div>' : ''}
    </div>
    ${tablesHtml}
    ${note ? '<div class="rp-note">' + esc(note) + '</div>' : ''}
</body>
</html>`;

            const oldFrame = document.getElementById('globalReportPrintFrame');
            if (oldFrame) oldFrame.remove();

            const iframe = document.createElement('iframe');
            iframe.id = 'globalReportPrintFrame';
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(docHtml);
            doc.close();

            setTimeout(function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
                setTimeout(function() {
                    iframe.remove();
                }, 1000);
            }, 250);
        }

        return {
            print: print
        };
    })();
</script>
