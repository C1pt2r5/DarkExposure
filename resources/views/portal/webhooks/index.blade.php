@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2">Webhooks</h1>
            <p class="text-gray-400">Manage webhook integrations for your team</p>
        </div>
        <a href="{{ route('webhooks.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
            + Create Webhook
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-500/20 border border-green-500 text-green-400 px-4 py-3 rounded mb-6">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-500/20 border border-red-500 text-red-400 px-4 py-3 rounded mb-6">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6">
        @forelse($webhooks as $webhook)
            <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 hover:border-gray-600">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-white">{{ $webhook->name }}</h3>
                        <p class="text-gray-400 text-sm mt-1">{{ $webhook->url }}</p>
                    </div>
                    <span class="px-3 py-1 rounded text-sm font-semibold {{ $webhook->is_active ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' }}">
                        {{ $webhook->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="mb-4">
                    <p class="text-gray-400 text-sm mb-2 font-semibold">Events:</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($webhook->events as $event)
                            <span class="bg-blue-500/20 text-blue-400 text-xs px-2 py-1 rounded">{{ $event }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('webhooks.edit', $webhook) }}" class="text-blue-400 hover:text-blue-300 font-semibold">Edit</a>
                    <span class="text-gray-600">|</span>
                    <form action="{{ route('webhooks.destroy', $webhook) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-400 hover:text-red-300 font-semibold">Delete</button>
                    </form>
                    <span class="text-gray-600">|</span>
                    <a href="{{ route('webhooks.deliveries', $webhook) }}" class="text-green-400 hover:text-green-300 font-semibold">Deliveries</a>
                    <span class="text-gray-600">|</span>
                    <form action="{{ route('webhooks.test', $webhook) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-yellow-400 hover:text-yellow-300 font-semibold">Test</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-gray-800 rounded-lg border border-gray-700 p-12 text-center">
                <p class="text-gray-400 mb-4">No webhooks configured yet.</p>
                <a href="{{ route('webhooks.create') }}" class="text-blue-400 hover:text-blue-300 font-semibold">Create your first webhook →</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
