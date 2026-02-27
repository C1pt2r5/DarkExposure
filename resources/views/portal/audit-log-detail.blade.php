@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center">
        <a href="{{ route('audit-logs.index') }}" class="text-blue-400 hover:text-blue-300 mr-3">← Back</a>
        <h1 class="text-3xl font-bold text-white">Audit Log Details</h1>
    </div>

    <div class="max-w-2xl">
        <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 space-y-6">
            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Action</label>
                <p class="text-white">{{ ucfirst($log->action) }}</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Model Type</label>
                <p class="text-white">{{ $log->model_type }}</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Model ID</label>
                <p class="text-white font-mono">{{ $log->model_id }}</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">User</label>
                <p class="text-white">{{ $log->user?->name ?? 'System' }} ({{ $log->user?->email }})</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">IP Address</label>
                <p class="text-white font-mono">{{ $log->ip_address ?? 'N/A' }}</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Description</label>
                <p class="text-white">{{ $log->description }}</p>
            </div>

            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Date</label>
                <p class="text-white">{{ $log->created_at->format('M d, Y H:i:s') }}</p>
            </div>

            @if($log->old_values || $log->new_values)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if($log->old_values)
                        <div>
                            <label class="block text-gray-400 text-sm font-semibold mb-2">Old Values</label>
                            <pre class="bg-gray-900 p-3 rounded text-gray-300 text-xs overflow-auto max-h-48">{{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                    @if($log->new_values)
                        <div>
                            <label class="block text-gray-400 text-sm font-semibold mb-2">New Values</label>
                            <pre class="bg-gray-900 p-3 rounded text-gray-300 text-xs overflow-auto max-h-48">{{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
