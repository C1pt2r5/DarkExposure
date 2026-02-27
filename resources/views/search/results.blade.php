<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results | DarkLeak Search</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-color: #050505;
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
        }

        .result-card {
            background: #0a0a0a;
            border: 1px solid #1a1a1a;
            transition: all 0.2s;
        }

        .result-card:hover {
            border-color: #0ea5e9;
            box-shadow: 0 0 15px rgba(14, 165, 233, 0.1);
        }
    </style>
</head>

<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center gap-8 mb-12">
            <h1 class="text-2xl font-bold tracking-tighter"><a href="/search">DARK<span
                        class="text-sky-500">LEAK</span></a></h1>
            <form action="/search/results" class="flex-1 flex gap-2">
                <input type="text" name="q" value="{{ $query }}"
                    class="w-full bg-slate-900 border border-slate-800 p-2 rounded px-4 text-sm outline-none focus:border-sky-500">
                <button type="submit"
                    class="bg-sky-600 px-4 py-2 rounded text-xs font-bold uppercase hover:bg-sky-500">Update</button>
            </form>
        </div>

        <div class="mb-6 flex justify-between items-end">
            <p class="text-xs text-slate-500 uppercase tracking-widest">Found {{ $leaks->total() }} results for
                "{{ $query }}"</p>
            <div class="text-[10px] text-sky-500 font-bold">SORT BY RELEVANCE ▼</div>
        </div>

        <div class="space-y-4">
            @forelse($leaks as $leak)
                <div class="result-card rounded-lg p-6">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-lg font-bold text-sky-400">{{ $leak->title }}</h3>
                        <span class="bg-slate-900 border border-slate-800 text-[10px] px-2 py-1 rounded">RISK ID:
                            {{ $leak->risk_score }}</span>
                    </div>
                    <div class="text-xs text-slate-500 font-mono mb-4">{{ $leak->source_forum }} | Detected:
                        {{ $leak->discovered_at->diffForHumans() }}</div>
                    <p class="text-sm text-slate-400 line-clamp-2 leading-relaxed mb-4">
                        {{ $leak->summary ?: Str::limit($leak->content, 200) }}
                    </p>
                    <div class="flex gap-4">
                        @if($leak->has_credentials)
                            <span
                                class="text-[9px] bg-red-500/10 text-red-500 border border-red-500/30 px-2 py-0.5 rounded font-bold uppercase">Credentials
                                Included</span>
                        @endif
                        @if($leak->has_source_code)
                            <span
                                class="text-[9px] bg-sky-500/10 text-sky-500 border border-sky-500/30 px-2 py-0.5 rounded font-bold uppercase">Source
                                Code</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-20 border border-dashed border-slate-800 rounded">
                    <p class="text-slate-500 uppercase text-xs tracking-widest">No Intelligence Matching Query Found</p>
                </div>
            @endforelse
        </div>

        <div class="mt-12">
            {{ $leaks->links() }}
        </div>
    </div>
</body>

</html>