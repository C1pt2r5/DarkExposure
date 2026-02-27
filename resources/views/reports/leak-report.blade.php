<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leak Exposure Report</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #1e293b; line-height: 1.5; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 20px; margin-bottom: 30px; }
        .confidential { color: #dc2626; font-weight: bold; text-align: center; border: 1px solid #dc2626; padding: 5px; margin-bottom: 20px; text-transform: uppercase; }
        .logo { max-height: 60px; float: left; }
        .report-info { float: right; text-align: right; font-size: 12px; }
        .clear { clear: both; }
        .section { margin-bottom: 40px; }
        h1, h2, h3 { color: #0f172a; margin-top: 0; }
        .risk-meter { height: 20px; background: #e2e8f0; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .risk-fill { height: 100%; }
        .risk-low { background: #10b981; }
        .risk-medium { background: #f59e0b; }
        .risk-high { background: #ef4444; }
        .risk-critical { background: #7f1d1d; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; font-size: 12px; }
        th { background: #f8fafc; }
        .screenshot { max-width: 100%; margin-top: 10px; border: 1px solid #cbd5e1; }
        .redacted { background: #000; color: #000; px: 5px; }
        .recommendation { background: #f0f9ff; border-left: 4px solid #0ea5e9; padding: 15px; margin-bottom: 10px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="confidential">CONFIDENTIAL - DO NOT DISTRIBUTE</div>

    <div class="header">
        <div class="logo">
            <!-- Simulated Logo -->
            <h2 style="margin:0; color: #ef4444;">DARK EXPOSURE</h2>
        </div>
        <div class="report-info">
            <strong>Client:</strong> {{ $client->name }}<br>
            <strong>Report ID:</strong> {{ $reportId }}<br>
            <strong>Generated:</strong> {{ $generatedAt }}
        </div>
        <div class="clear"></div>
    </div>

    <div class="section">
        <h1>Executive Exposure Summary</h1>
        <p>{{ $client->description ?: "Automated analysis of dark web exposure for {$client->company} over the last {$period} days." }}</p>
        
        <h3>Overall Risk Level: {{ round($avgRisk) }}/100</h3>
        <div class="risk-meter">
            @php
                $color = 'risk-low';
                if($avgRisk > 75) $color = 'risk-critical';
                elseif($avgRisk > 50) $color = 'risk-high';
                elseif($avgRisk > 25) $color = 'risk-medium';
            @endphp
            <div class="risk-fill {{ $color }}" style="width: {{ $avgRisk }}%;"></div>
        </div>
    </div>

    <div class="section">
        <h2>Top 5 High-Impact Leaks</h2>
        @foreach($topLeaks as $leak)
            <div style="margin-bottom: 30px; page-break-inside: avoid;">
                <h3 style="margin-bottom: 5px;">{{ $leak->title }}</h3>
                <div style="font-size: 11px; color: #64748b; margin-bottom: 10px;">
                    Source: {{ $leak->source_forum }} | Detected: {{ $leak->discovered_at->format('Y-m-d') }} | Risk Score: {{ $leak->risk_score }}
                </div>
                <p><strong>Summary:</strong> {{ $leak->summary ?: 'No AI summary available for this entry.' }}</p>
                
                @if($leak->snapshots->count() > 0)
                    <img src="{{ storage_path('app/public/' . $leak->snapshots->first()->path) }}" class="screenshot">
                @endif
            </div>
        @endforeach
    </div>

    <div class="section" style="page-break-before: always;">
        <h2>Credential Redacted Audit</h2>
        <table>
            <thead>
                <tr>
                    <th>Domain/Target</th>
                    <th>Type</th>
                    <th>Extracted Credentials (Filtered)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($leaks as $leak)
                    @if($leak->has_credentials)
                    <tr>
                        <td>{{ $leak->target->value ?? 'General' }}</td>
                        <td>{{ $leak->source_type }}</td>
                        <td>
                            <code>user: <span class="redacted">REDACTED</span> | pass: <span class="redacted">REDACTED</span></code>
                        </td>
                    </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Strategic Recommendations</h2>
        <div class="recommendation">
            <strong>Immediate Password Rotation:</strong> Based on detected credentials, we recommend a mandatory reset for all accounts associated with the leaked domains.
        </div>
        <div class="recommendation">
            <strong>Enable MFA:</strong> Ensure Multi-Factor Authentication is enabled on all corporate endpoints to mitigate account takeover risks from leaked passwords.
        </div>
        <div class="recommendation">
            <strong>Dark Web Monitoring:</strong> Continue active monitoring for the identified keywords and domains to detect re-posts and subsequent sales of data.
        </div>
    </div>

    <div class="footer">
        &copy; {{ date('Y') }} DarkExposure Intelligence Platform - Generated for Internal Security Audit Only.
    </div>
</body>
</html>
