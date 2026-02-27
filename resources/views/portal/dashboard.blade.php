@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Dashboard</h1>
        <p class="text-gray-400">Welcome back, {{ Auth::user()->name }}!</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <!-- Stats Cards -->
        <div class="bg-gray-800 rounded-lg p-6 border border-gray-700">
            <div class="text-gray-400 text-sm">Total Leaks</div>
            <div class="text-3xl font-bold text-white mt-2">{{ $leaksCount }}</div>
        </div>

        <div class="bg-gray-800 rounded-lg p-6 border border-gray-700">
            <div class="text-gray-400 text-sm">Monitored Targets</div>
            <div class="text-3xl font-bold text-white mt-2">{{ $targetsCount }}</div>
        </div>

        <div class="bg-gray-800 rounded-lg p-6 border border-gray-700">
            <div class="text-gray-400 text-sm">Active Webhooks</div>
            <div class="text-3xl font-bold text-white mt-2">{{ Auth::user()->team->webhooks()->where('is_active', true)->count() }}</div>
        </div>

        <div class="bg-gray-800 rounded-lg p-6 border border-gray-700">
            <div class="text-gray-400 text-sm">Team Members</div>
            <div class="text-3xl font-bold text-white mt-2">{{ Auth::user()->team->users()->count() }}</div>
        </div>
    </div>

    <!-- Recent Leaks -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
        <h2 class="text-xl font-bold text-white mb-4">Recent Leaks</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="text-left text-gray-400 py-2">Title</th>
                        <th class="text-left text-gray-400 py-2">Severity</th>
                        <th class="text-left text-gray-400 py-2">Status</th>
                        <th class="text-left text-gray-400 py-2">Date</th>
                        <th class="text-left text-gray-400 py-2">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLeaks as $leak)
                        <tr class="border-b border-gray-700 hover:bg-gray-700/50">
                            <td class="py-3 text-white">{{ Str::limit($leak->title, 50) }}</td>
                            <td class="py-3">
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-{{ $leak->severity }}-500/20 text-{{ $leak->severity }}-400">
                                    {{ ucfirst($leak->severity) }}
                                </span>
                            </td>
                            <td class="py-3 text-gray-400">{{ ucfirst($leak->status) }}</td>
                            <td class="py-3 text-gray-400">{{ $leak->created_at->format('M d, Y') }}</td>
                            <td class="py-3">
                                <a href="{{ route('leaks.show', $leak) }}" class="text-blue-400 hover:text-blue-300">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-gray-400">No leaks detected yet</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
