@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center">
        <a href="{{ route('webhooks.index') }}" class="text-blue-400 hover:text-blue-300 mr-3">← Back</a>
        <h1 class="text-3xl font-bold text-white">Edit Webhook</h1>
    </div>

    <div class="max-w-2xl">
        <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
            <form action="{{ route('webhooks.update', $webhook) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Webhook Name</label>
                    <input type="text" name="name" value="{{ old('name', $webhook->name) }}" required
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Webhook URL</label>
                    <input type="url" name="url" value="{{ old('url', $webhook->url) }}" required
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Secret</label>
                    <input type="text" value="{{ $webhook->secret }}" disabled
                           class="w-full bg-gray-700 text-gray-400 px-4 py-2 rounded border border-gray-600 cursor-not-allowed">
                    <p class="text-gray-500 text-sm mt-1">Secret cannot be changed. Use this to verify webhook signatures.</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Events to Listen To</label>
                    <div class="space-y-2">
                        @foreach($availableEvents as $eventKey => $eventLabel)
                            <label class="flex items-center text-gray-300">
                                <input type="checkbox" name="events[]" value="{{ $eventKey }}" 
                                       @if(in_array($eventKey, $webhook->events)) checked @endif
                                       class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded">
                                <span class="ml-2">{{ $eventLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center">
                    <label class="flex items-center text-gray-300">
                        <input type="checkbox" name="is_active" value="1" @if($webhook->is_active) checked @endif
                               class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded">
                        <span class="ml-2">Webhook is active</span>
                    </label>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded font-semibold">
                        Update Webhook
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
