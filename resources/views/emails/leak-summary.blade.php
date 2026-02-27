<!DOCTYPE html>
<html>
<head>
    <style>
        .summary-box {
            border: 2px solid #0ea5e9;
            padding: 20px;
            font-family: sans-serif;
        }
        .info-badge {
            background: #e0f2fe;
            color: #0ea5e9;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="summary-box">
        <h1 style="color: #0ea5e9;">🔎 Leak Summary Report</h1>
        <p>Summary for leak affecting <strong>{{ $leak->client->name }}</strong>.</p>
        <p><strong>Title:</strong> {{ $leak->title }}</p>
        <p><strong>Risk Score:</strong> <span class="info-badge">{{ $leak->risk_score }}/100</span></p>
        <p><strong>Source:</strong> {{ $leak->source_forum }}</p>
        <p><strong>Discovered:</strong> {{ $leak->discovered_at->format('Y-m-d H:i') }}</p>
        <hr>
        <p>{{ $leak->summary ?? $leak->content }}</p>
        <p><a href="{{ route('filament.admin.resources.leaks.view', $leak) }}"
                style="background: #0ea5e9; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">View Leak in Dashboard</a></p>
    </div>
</body>
</html>
