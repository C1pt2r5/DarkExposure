<!DOCTYPE html>
<html>

<head>
    <style>
        .alert-box {
            border: 2px solid #dc2626;
            padding: 20px;
            font-family: sans-serif;
        }

        .risk-badge {
            background: #fee2e2;
            color: #dc2626;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="alert-box">
        <h1 style="color: #dc2626;">🚨 CRITICAL LEAK DETECTED</h1>
        <p>A new high-risk leak has been identified for <strong>{{ $leak->client->name }}</strong>.</p>

        <p><strong>Title:</strong> {{ $leak->title }}</p>
        <p><strong>Risk Score:</strong> <span class="risk-badge">{{ $leak->risk_score }}/100</span></p>
        <p><strong>Source:</strong> {{ $leak->source_forum }}</p>

        <hr>
        <p><a href="{{ route('filament.admin.resources.leaks.view', $leak) }}"
                style="background: #0f172a; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">View
                Leak in Dashboard</a></p>
    </div>
</body>

</html>