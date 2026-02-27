@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <a href="{{ route('webhooks.index') }}" class="text-blue-400 hover:text-blue-300 mb-2">← Back to Webhooks</a>
            <h1 class="text-3xl font-bold text-white">Webhook Deliveries</h1>
            <p class="text-gray-400">{{ $webhook->name }}</p>
        </div>
    </div>

    <div class="bg-gray-800 rounded-lg border border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-900 border-b border-gray-700">
                    <tr>
                        <th class="text-left text-gray-400 px-6 py-3">Event</th>
                        <th class="text-left text-gray-400 px-6 py-3">Status</th>
                        <th class="text-left text-gray-400 px-6 py-3">Attempt</th>
                        <th class="text-left text-gray-400 px-6 py-3">Sent At</th>
                        <th class="text-left text-gray-400 px-6 py-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deliveries as $delivery)
                        <tr class="border-b border-gray-700 hover:bg-gray-700/50">
                            <td class="px-6 py-3 text-white">{{ $delivery->event }}</td>
                            <td class="px-6 py-3">
                                @if($delivery->completed_at && $delivery->wasSuccessful())
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-green-500/20 text-green-400">Success</span>
                                @elseif($delivery->completed_at)
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-red-500/20 text-red-400">Failed</span>
                                @else
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-yellow-500/20 text-yellow-400">Pending</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-gray-400">{{ $delivery->attempt }}</td>
                            <td class="px-6 py-3 text-gray-400">{{ $delivery->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-3">
                                <button onclick="showDetails({{ $delivery->id }})" class="text-blue-400 hover:text-blue-300 font-semibold">Details</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">No deliveries yet</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-gray-900 px-6 py-4 border-t border-gray-700">
            {{ $deliveries->links('pagination::tailwind') }}
        </div>
    </div>
</div>

@push('scripts')
<script>
function showDetails(deliveryId) {
    // This would typically open a modal or navigate to a details page
    alert('Details for delivery: ' + deliveryId);
}
</script>
@endpush
@endsection
