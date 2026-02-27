@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2">{{ $leak->title }}</h1>
            <p class="text-gray-400">Leak Details</p>
        </div>
        <a href="{{ route('leaks.index') }}" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded">
            ← Back to Leaks
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Leak Information -->
            <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
                <h2 class="text-xl font-bold text-white mb-4">Information</h2>
                <dl class="space-y-4">
                    <div>
                        <dt class="text-gray-400 text-sm font-semibold">Description</dt>
                        <dd class="text-gray-200 mt-1">{{ $leak->description }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400 text-sm font-semibold">Severity Level</dt>
                        <dd class="mt-1">
                            <span class="px-3 py-1 rounded text-sm font-semibold bg-{{ $leak->severity }}-500/20 text-{{ $leak->severity }}-400">
                                {{ ucfirst($leak->severity) }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-400 text-sm font-semibold">Status</dt>
                        <dd class="text-gray-200 mt-1">{{ ucfirst(str_replace('_', ' ', $leak->status)) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400 text-sm font-semibold">Records Affected</dt>
                        <dd class="text-gray-200 mt-1">{{ number_format($leak->record_count ?? 0) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400 text-sm font-semibold">Detected</dt>
                        <dd class="text-gray-200 mt-1">{{ $leak->created_at->format('M d, Y H:i') }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Attachments -->
            @if($leak->attachments->count())
                <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
                    <h2 class="text-xl font-bold text-white mb-4">Attachments</h2>
                    <ul class="space-y-2">
                        @foreach($leak->attachments as $attachment)
                            <li class="flex items-center gap-2 text-gray-400 hover:text-gray-200">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"></path>
                                    <path d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7a1 1 0 00-1 1v6.05A2.5 2.5 0 0115.95 16H17a1 1 0 001-1v-5a1 1 0 00-.293-.707l-2-2A1 1 0 0015 7h-1z"></path>
                                </svg>
                                <a href="{{ $attachment->file_url }}" target="_blank" class="text-blue-400 hover:text-blue-300">
                                    {{ $attachment->filename }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Team Info -->
            <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
                <h3 class="text-lg font-bold text-white mb-4">Team</h3>
                <p class="text-gray-400">{{ $team->name }}</p>
            </div>

            <!-- Quick Actions -->
            <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
                <h3 class="text-lg font-bold text-white mb-4">Actions</h3>
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold mb-2">
                    Generate Report
                </button>
                <button class="w-full bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded font-semibold">
                    Share Leak
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
