@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Leaks</h1>
        <p class="text-gray-400">Monitor and manage detected data leaks</p>
    </div>

    <!-- Search and Filters -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-8">
        <form method="GET" action="{{ route('leaks.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Search leaks..." 
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Severity</label>
                    <select name="severity" class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                        <option value="">All Severities</option>
                        @foreach($severities as $severity)
                            <option value="{{ $severity }}" @selected(request('severity') === $severity)>{{ ucfirst($severity) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">Status</label>
                    <select name="status" class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
                        Search
                    </button>
                    <a href="{{ route('leaks.index') }}" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded">
                        Reset
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" 
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" 
                           class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                </div>
            </div>
        </form>

        <div class="mt-4">
            <a href="{{ route('leaks.export', request()->query()) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded font-semibold">
                Export as CSV
            </a>
        </div>
    </div>

    <!-- Leaks Table -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-900 border-b border-gray-700">
                    <tr>
                        <th class="text-left text-gray-400 px-6 py-3">Title</th>
                        <th class="text-left text-gray-400 px-6 py-3">Severity</th>
                        <th class="text-left text-gray-400 px-6 py-3">Status</th>
                        <th class="text-left text-gray-400 px-6 py-3">Detected</th>
                        <th class="text-left text-gray-400 px-6 py-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaks as $leak)
                        <tr class="border-b border-gray-700 hover:bg-gray-700/50">
                            <td class="px-6 py-3 text-white">{{ Str::limit($leak->title, 50) }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-{{ $leak->severity }}-500/20 text-{{ $leak->severity }}-400">
                                    {{ ucfirst($leak->severity) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-gray-400">{{ ucfirst(str_replace('_', ' ', $leak->status)) }}</td>
                            <td class="px-6 py-3 text-gray-400">{{ $leak->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-3">
                                <a href="{{ route('leaks.show', $leak) }}" class="text-blue-400 hover:text-blue-300 font-semibold">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">No leaks found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="bg-gray-900 px-6 py-4 border-t border-gray-700">
            {{ $leaks->links('pagination::tailwind') }}
        </div>
    </div>
</div>
@endsection
