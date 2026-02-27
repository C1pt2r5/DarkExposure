@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center">
        <a href="{{ route('webhooks.index') }}" class="text-blue-400 hover:text-blue-300 mr-3">← Back to Webhooks</a>
        <h1 class="text-3xl font-bold text-white">Create Webhook</h1>
    </div>

    <div class="max-w-2xl">
        <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
            <form action="{{ route('webhooks.store') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Webhook Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="e.g., Slack Notifications"
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Webhook URL</label>
                    <input type="url" name="url" value="{{ old('url') }}" required
                           placeholder="https://example.com/webhooks/darkexposure"
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none @error('url') border-red-500 @enderror">
                    @error('url')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Events to Listen To</label>
                    <div class="space-y-2">
                        @foreach($availableEvents as $eventKey => $eventLabel)
                            <label class="flex items-center text-gray-300">
                                <input type="checkbox" name="events[]" value="{{ $eventKey }}" 
                                       @if(in_array($eventKey, old('events', []))) checked @endif
                                       class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                                <span class="ml-2">{{ $eventLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('events')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Retry Count (0-10)</label>
                    <input type="number" name="retry_count" value="{{ old('retry_count', 3) }}" min="0" max="10"
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Timeout (seconds, 1-300)</label>
                    <input type="number" name="timeout" value="{{ old('timeout', 30) }}" min="1" max="300"
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Custom Headers (JSON)</label>
                    <textarea name="headers" rows="3"
                              placeholder='{"Authorization": "Bearer token", "X-Custom-Header": "value"}'
                              class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">{{ old('headers') }}</textarea>
                    <p class="text-gray-500 text-sm mt-1">Optional. Enter valid JSON format.</p>
                </div>

                <div class="flex items-center">
                    <label class="flex items-center text-gray-300">
                        <input type="checkbox" name="is_active" value="1" checked
                               class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                        <span class="ml-2">Activate webhook immediately</span>
                    </label>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded font-semibold">
                        Create Webhook
                    </button>
                    <a href="{{ route('webhooks.index') }}" class="bg-gray-700 hover:bg-gray-600 text-white px-6 py-2 rounded font-semibold">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
