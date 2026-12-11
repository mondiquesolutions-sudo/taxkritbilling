<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CMA Data Report - {{ $cmaData['company_name'] ?? 'ABC Foods Pvt Ltd' }}</title>
    <style>
        @page {
            margin: 12mm 10mm 14mm 10mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        /* Tables */
        table.cma-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
            font-size: 7.5pt;
        }
        table.cma-table th {
            background-color: #0f172a;
            color: #ffffff;
            border: 0.5pt solid #334155;
            padding: 4.5pt 3.5pt;
            text-align: right;
            font-size: 7pt;
        }
        table.cma-table th.col-particulars {
            text-align: left;
            width: 32%;
        }
        table.cma-table td {
            border: 0.5pt solid #cbd5e1;
            padding: 3.5pt 3pt;
            text-align: right;
        }
        table.cma-table td.col-particulars {
            text-align: left;
        }
        table.cma-table tr.header-row td {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0f172a;
        }
        table.cma-table tr.highlight-row td {
            background-color: #ecfdf5;
            font-weight: bold;
            color: #047857;
        }

        /* Cover Page */
        .cover-box {
            border: 4pt solid #facc15;
            margin: 60px 40px;
            padding: 90px 30px;
            text-align: center;
        }
        .cover-title {
            font-size: 38pt;
            font-weight: 900;
            color: #1e3a8a;
            margin: 0 0 10px 0;
            letter-spacing: -1px;
        }
        .cover-subtitle {
            font-size: 18pt;
            font-weight: bold;
            color: #475569;
            margin-bottom: 60px;
        }
        .cover-entity-box {
            border: 2pt solid #1e3a8a;
            background-color: #ffffff;
            padding: 18px 24px;
            display: inline-block;
            margin-top: 50px;
            min-width: 320px;
        }
        .cover-entity-name {
            font-size: 18pt;
            font-weight: bold;
            color: #0f172a;
        }
        .cover-entity-loc {
            font-size: 11pt;
            color: #64748b;
            margin-top: 4px;
        }

        /* Section Headers */
        .section-header {
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .section-meta {
            font-size: 8pt;
            color: #64748b;
            margin-top: 2px;
        }

        /* Executive Cards */
        .summary-card {
            border: 1pt solid #cbd5e1;
            background: #f8fafc;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 12px;
        }
        .summary-metric {
            display: inline-block;
            width: 23%;
            text-align: center;
        }
        .metric-title {
            font-size: 7.5pt;
            color: #64748b;
            text-transform: uppercase;
        }
        .metric-val {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }

        /* Footer */
        .cma-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 4px;
            font-size: 7pt;
            color: #94a3b8;
            display: flex;
            justify-content: space-between;
        }
    </style>
</head>
<body>

    <!-- ================= PAGE 1: COVER PAGE ================= -->
    <div class="cover-box">
        <div class="cover-title">CMA Data</div>
        <div class="cover-subtitle">Report</div>
        
        <div style="height: 120px;"></div>

        <div class="cover-entity-box">
            <div class="cover-entity-name">{{ $cmaData['company_name'] }}</div>
            <div class="cover-entity-loc">{{ $cmaData['location'] }}</div>
            <div style="font-size: 9pt; color: #047857; margin-top: 6px; font-weight: bold;">
                Proposed Limit: {{ $cmaData['proposed_wc_limit'] }}
            </div>
        </div>
    </div>
    <div style="text-align: center; font-size: 8pt; color: #64748b; margin-top: 40px;">
        Generated via TaxKrit CA Portal &bull; Credit Appraisal Suite
    </div>
    <div class="page-break"></div>

    <!-- ================= PAGE 2: EXECUTIVE SUMMARY ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">CMA Data Report</div>
        <div class="section-title">Executive Summary</div>
        <div class="section-meta">{{ $cmaData['company_name'] }} &bull; {{ $cmaData['location'] }}</div>
    </div>

    <div style="margin: 12px 0;">
        <table style="width: 100%; font-size: 9pt; margin-bottom: 12px;">
            <tr>
                <td style="width: 25%; font-weight: bold; color: #475569;">Constitution:</td>
                <td style="width: 25%; font-weight: bold;">{{ $cmaData['constitution'] }}</td>
                <td style="width: 25%; font-weight: bold; color: #475569;">Proposed WC Limit:</td>
                <td style="width: 25%; font-weight: bold; color: #047857; font-size: 11pt;">{{ $cmaData['proposed_wc_limit'] }}</td>
            </tr>
        </table>
    </div>

    <div class="summary-card">
        <div class="bold" style="font-size: 9pt; color: #0f172a; margin-bottom: 8px;">Key Banking Credit Indicators</div>
        <div>
            <div class="summary-metric">
                <div class="metric-title">Current Ratio</div>
                <div class="metric-val" style="color: #047857;">2.14</div>
                <div style="font-size: 6.5pt; color: #64748b;">Benchmark &gt; 1.33</div>
            </div>
            <div class="summary-metric">
                <div class="metric-title">Total Liab / TNW</div>
                <div class="metric-val" style="color: #0284c7;">0.92</div>
                <div style="font-size: 6.5pt; color: #64748b;">Healthy Gearing</div>
            </div>
            <div class="summary-metric">
                <div class="metric-title">Net Sales (Y7)</div>
                <div class="metric-val">₹45,719 L</div>
                <div style="font-size: 6.5pt; color: #047857;">+27.5% YoY Growth</div>
            </div>
            <div class="summary-metric">
                <div class="metric-title">MPBF Assessed</div>
                <div class="metric-val" style="color: #b45309;">₹950 Lacs</div>
                <div style="font-size: 6.5pt; color: #64748b;">Covers ₹600L limit</div>
            </div>
        </div>
    </div>

    @if(!empty($cmaData['ai_analysis_notes']))
        <div style="border: 1pt solid #99f6e4; background: #f0fdf4; padding: 10px; margin-top: 15px; border-radius: 4px;">
            <div style="font-weight: bold; color: #0f766e; font-size: 9pt; margin-bottom: 4px;">AI Banking Credit Appraisal Analysis</div>
            <div style="font-size: 8pt; color: #334155; line-height: 1.4;">{{ $cmaData['ai_analysis_notes'] }}</div>
        </div>
    @endif

    <div style="margin-top: 20px;">
        <div style="font-weight: bold; font-size: 8.5pt; color: #0f172a; margin-bottom: 6px;">Credit Appraisal Highlights:</div>
        <ul style="font-size: 8pt; color: #334155; line-height: 1.5; padding-left: 18px;">
            <li><strong>Working Capital Limit:</strong> The proposed limit of ₹ 600.00 Lacs (₹ 6.00 Crore) is well within the Maximum Permissible Bank Finance (MPBF) of ₹ 950.00 Lacs.</li>
            <li><strong>Liquidity Buffer:</strong> The projected Current Ratio remains robust at <strong>2.08 to 2.14</strong>, significantly above the prudential lending floor of 1.33.</li>
            <li><strong>Operational Track Record:</strong> Net Sales grew from ₹ 11,000 Lacs (Y1) to ₹ 45,719 Lacs (Y7), representing sustained revenue acceleration with a consistent PAT margin of ~5%.</li>
            <li><strong>Zero NWC Shortfall:</strong> Promoters have maintained adequate Net Working Capital (NWC) exceeding the stipulated 25% margin under Tandon Committee norms.</li>
        </ul>
    </div>
    <div class="page-break"></div>

    <!-- ================= PAGE 3: FORM II OPERATING STATEMENT ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Rs. in Lacs</div>
        <div class="section-title">FORM II : OPERATING STATEMENT (PROFIT & LOSS)</div>
        <div class="section-meta">Borrower: {{ $cmaData['company_name'] }}</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Particulars</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['form_2'] as $row)
                <tr class="{{ !empty($row['is_highlight']) ? 'highlight-row' : (!empty($row['is_header']) ? 'header-row' : '') }}">
                    <td class="col-particulars {{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td class="{{ !empty($row['is_bold']) ? 'bold' : '' }}">
                            @if(is_numeric($v))
                                {{ $v < 0 ? '(' . number_format(abs($v), 0) . ')' : number_format($v, 0) }}
                            @else
                                {{ $v }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="page-break"></div>

    <!-- ================= PAGE 4 & 5: FORM III BALANCE SHEET ANALYSIS ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Rs. in Lacs</div>
        <div class="section-title">FORM III : ANALYSIS OF BALANCE SHEET</div>
        <div class="section-meta">Borrower: {{ $cmaData['company_name'] }}</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Particulars</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['form_3'] as $row)
                <tr class="{{ !empty($row['is_highlight']) ? 'highlight-row' : (!empty($row['is_header']) ? 'header-row' : '') }}">
                    <td class="col-particulars {{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td class="{{ !empty($row['is_bold']) ? 'bold' : '' }}">
                            @if(is_numeric($v))
                                {{ $v < 0 ? '(' . number_format(abs($v), (is_float($v) ? 2 : 0)) . ')' : (is_float($v) ? number_format($v, 2) : number_format($v, 0)) }}
                            @else
                                {{ $v }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="page-break"></div>

    <!-- ================= PAGE 6: FORM IV HOLDING PERIODS ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Months Holding</div>
        <div class="section-title">FORM IV : COMPARATIVE STATEMENT OF CURRENT ASSETS & LIABILITIES</div>
        <div class="section-meta">Borrower: {{ $cmaData['company_name'] }}</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Holding Period / Velocity</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['form_4'] as $row)
                <tr>
                    <td class="col-particulars bold">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td>{{ $v }} mos</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 15px;">
        <div class="bold" style="font-size: 8pt; color: #0f172a; margin-bottom: 4px;">Inventory & Receivable Holding Highlights:</div>
        <p style="font-size: 7.5pt; color: #475569; line-height: 1.4;">
            Raw materials inventory holding period is maintained at a lean ~1.03 months throughout the 7 years. Finished goods turnover is maintained under 1 month (0.96 mos in Y7). Export receivables collection velocity improves from 6.00 months to 5.24 months.
        </p>
    </div>
    <div class="page-break"></div>

    <!-- ================= PAGE 7: FORM V MPBF COMPUTATION ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Rs. in Lacs</div>
        <div class="section-title">FORM V : COMPUTATION OF MAXIMUM PERMISSIBLE BANK FINANCE (MPBF)</div>
        <div class="section-meta">First & Second Method of Lending Norms (Tandon Committee)</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Particulars</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['form_5'] as $row)
                <tr class="{{ !empty($row['is_highlight']) ? 'highlight-row' : (!empty($row['is_header']) ? 'header-row' : '') }}">
                    <td class="col-particulars {{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td class="{{ !empty($row['is_bold']) ? 'bold' : '' }}">
                            @if(is_numeric($v))
                                ₹{{ number_format($v, 0) }}
                            @else
                                {{ $v }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="border: 1pt solid #cbd5e1; background: #f8fafc; padding: 8px 12px; margin-top: 10px;">
        <div class="bold" style="font-size: 8pt; color: #047857;">MPBF Lending Conclusion:</div>
        <p style="font-size: 7.5pt; color: #334155; margin: 4px 0 0 0;">
            The Working Capital Gap (WCG) increases from ₹ 4,120 Lacs to ₹ 12,292 Lacs. Both First Method (25% of WCG) and Second Method (25% of Current Assets) compute an MPBF capability of <strong>₹ 950 Lacs</strong>. The proposed limit of <strong>₹ 600 Lacs</strong> has zero shortfall in Net Working Capital.
        </p>
    </div>
    <div class="page-break"></div>

    <!-- ================= PAGE 8: FUNDS FLOW STATEMENT ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Rs. in Lacs</div>
        <div class="section-title">FORM V : FUNDS FLOW STATEMENT</div>
        <div class="section-meta">Sources vs Applications of Funds</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Particulars</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['funds_flow'] as $row)
                <tr class="{{ !empty($row['is_highlight']) ? 'highlight-row' : (!empty($row['is_header']) ? 'header-row' : '') }}">
                    <td class="col-particulars {{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td class="{{ !empty($row['is_bold']) ? 'bold' : '' }}">
                            @if(is_numeric($v))
                                {{ $v < 0 ? '(' . number_format(abs($v), 0) . ')' : number_format($v, 0) }}
                            @else
                                {{ $v }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="page-break"></div>

    <!-- ================= PAGE 9: RATIO ANALYSIS ================= -->
    <div class="section-header">
        <div style="float: right; font-size: 8pt; color: #64748b; font-weight: bold;">Bank Ratios</div>
        <div class="section-title">COMPREHENSIVE RATIO ANALYSIS</div>
        <div class="section-meta">Solvency, Liquidity, Profitability & Turnover Ratios</div>
    </div>

    <table class="cma-table">
        <thead>
            <tr>
                <th class="col-particulars">Ratio Particulars</th>
                <th>31-Mar-19<br>Year 1</th>
                <th>31-Mar-20<br>Year 2</th>
                <th>31-Mar-21<br>Year 3</th>
                <th>31-Mar-22<br>Year 4</th>
                <th>31-Mar-23<br>Year 5</th>
                <th>31-Mar-24<br>Year 6</th>
                <th>31-Mar-25<br>Year 7</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cmaData['ratios'] as $row)
                <tr class="{{ !empty($row['is_highlight']) ? 'highlight-row' : '' }}">
                    <td class="col-particulars {{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $row['name'] }}</td>
                    @foreach($row['vals'] as $v)
                        <td class="{{ !empty($row['is_bold']) ? 'bold' : '' }}">{{ $v }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 30px; border-top: 1pt solid #0f172a; padding-top: 15px;">
        <table style="width: 100%;">
            <tr>
                <td style="width: 50%; font-size: 8pt;">
                    <strong>Prepared By:</strong><br>
                    TaxKrit CA Portal Practice Hub<br>
                    Chartered Accountants & Financial Advisors
                </td>
                <td style="width: 50%; text-align: right; font-size: 8pt;">
                    <strong>For ABC Foods Pvt Ltd</strong><br><br>
                    ___________________________<br>
                    Authorized Signatory / Director
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
