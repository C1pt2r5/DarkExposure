New Leak Alert for {{ $leak->client->name }}

Title: {{ $leak->title }}
Risk Score: {{ $leak->risk_score }}/100
Source: {{ $leak->source_forum }}

View Leak: {{ route('filament.admin.resources.leaks.view', $leak) }}
