@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Notification Preferences</h1>
        <p class="text-gray-400">Control how and when you receive notifications</p>
    </div>

    @if(session('success'))
        <div class="bg-green-500/20 border border-green-500 text-green-400 px-4 py-3 rounded mb-6">
            {{ session('success') }}
        </div>
    @endif

    <div class="max-w-4xl">
        <form action="{{ route('notification-preferences.update') }}" method="POST" class="space-y-6">
            @csrf

            @foreach($preferences as $pref)
                <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-white">{{ $notificationTypes[$pref->notification_type] ?? ucfirst(str_replace('_', ' ', $pref->notification_type)) }}</h3>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                        <!-- Channels -->
                        <div class="space-y-3">
                            <p class="text-gray-400 font-semibold text-sm">Notification Channels</p>
                            @foreach($channels as $channel)
                                <label class="flex items-center text-gray-300">
                                    <input type="checkbox" 
                                           name="preferences[{{ $pref->id }}][{{ $channel }}_enabled]"
                                           value="1"
                                           @if($pref->isChannelEnabled($channel)) checked @endif
                                           class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded">
                                    <span class="ml-2 capitalize">{{ str_replace('_', ' ', $channel) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <!-- Frequency -->
                        <div>
                            <label class="block text-gray-400 font-semibold text-sm mb-2">Notification Frequency</label>
                            <select name="preferences[{{ $pref->id }}][frequency]"
                                    class="w-full bg-gray-700 text-white px-4 py-2 rounded border border-gray-600 focus:border-blue-500 outline-none">
                                @foreach($frequencies as $freq)
                                    <option value="{{ $freq }}" @selected($pref->frequency === $freq)>
                                        {{ ucfirst($freq) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="preferences[{{ $pref->id }}][notification_type]" value="{{ $pref->notification_type }}">
                </div>
            @endforeach

            <div class="flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded font-semibold">
                    Save Preferences
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
