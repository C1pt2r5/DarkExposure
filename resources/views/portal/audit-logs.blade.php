@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Audit Logs</h1>
        <p class="text-gray-400">Track all actions and changes in your team</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-8">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Action</label>
                <select name="action" class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                    <option value="">All Actions</option>
                    @foreach($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ ucfirst($action) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Model Type</label>
                <select name="model_type" class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                    <option value="">All Models</option>
                    @foreach($modelTypes as $model)
                        <option value="{{ $model }}" @selected(request('model_type') === $model)>{{ $model }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-sm font-semibold mb-2">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" 
                       class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold">
                    Filter
                </button>
            </div>
        </form>

        <div class="mt-4">
            <a href="{{ route('audit-logs.export', request()->query()) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded font-semibold">
                Export as CSV
            </a>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-900 border-b border-gray-700">
                    <tr>
                        <th class="text-left text-gray-400 px-6 py-3">Date</th>
                        <th class="text-left text-gray-400 px-6 py-3">User</th>
                        <th class="text-left text-gray-400 px-6 py-3">Action</th>
                        <th class="text-left text-gray-400 px-6 py-3">Model</th>
                        <th class="text-left text-gray-400 px-6 py-3">Description</th>
                        <th class="text-left text-gray-400 px-6 py-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr class="border-b border-gray-700 hover:bg-gray-700/50">
                            <td class="px-6 py-3 text-white">{{ $log->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-3 text-gray-400">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-blue-500/20 text-blue-400">
                                    {{ ucfirst($log->action) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-gray-400">{{ $log->model_type }}</td>
                            <td class="px-6 py-3 text-gray-400">{{ Str::limit($log->description, 40) }}</td>
                            <td class="px-6 py-3">
                                <a href="{{ route('audit-logs.show', $log) }}" class="text-blue-400 hover:text-blue-300 font-semibold">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-400">No audit logs found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-gray-900 px-6 py-4 border-t border-gray-700">
            {{ $logs->links('pagination::tailwind') }}
        </div>
    </div>
</div>
@endsection
