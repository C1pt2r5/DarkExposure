<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DarkLeak Search | The Shodan of Breaches</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;700&display=swap');

        body {
            font-family: 'Space Grotesk', sans-serif;
            background-color: #050505;
            color: #fff;
        }

        .search-container {
            max-width: 600px;
            width: 100%;
        }

        .glow-input:focus {
            box-shadow: 0 0 30px rgba(14, 165, 233, 0.4);
            border-color: #0ea5e9;
        }

        .stats-ticker {
            color: #0ea5e9;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
    </style>
</head>

<body
    class="min-h-screen flex flex-col items-center justify-center p-6 bg-[url('https://grainy-gradients.vercel.app/noise.svg')]">

    <div class="search-container text-center">
        <div class="stats-ticker mb-8 animate-pulse">
            12,430,921 LEAKS INDEXED | SYSTEM STABLE | {{ now()->format('H:i:s') }} UTC
        </div>

        <h1 class="text-6xl font-bold tracking-tighter mb-4">DARK<span class="text-sky-500">LEAK</span></h1>
        <p class="text-slate-500 mb-10 text-sm">Autonomous search across forums, telegram channels, and encrypted chats.
        </p>

        <form action="/search/results" method="GET" class="relative group">
            <input type="text" name="q" placeholder="Search domains, emails, nicknames..."
                class="w-full bg-slate-900/50 border border-slate-800 p-5 rounded-full text-lg glow-input outline-none transition-all duration-300">

            <button type="submit"
                class="absolute right-4 top-1/2 -translate-y-1/2 bg-sky-600 hover:bg-sky-500 text-white px-6 py-2 rounded-full text-sm font-bold transition-all">
                SEARCH
            </button>

            <div class="flex justify-center gap-6 mt-6 text-[11px] text-slate-500 font-bold uppercase tracking-widest">
                <label class="flex items-center gap-2 cursor-pointer hover:text-sky-400">
                    <input type="checkbox" name="has_credentials"
                        class="rounded border-slate-800 bg-slate-900 text-sky-600"> CREDENTIALS ONLY
                </label>
                <label class="flex items-center gap-2 cursor-pointer hover:text-sky-400">
                    <input type="checkbox" name="has_sourcecode"
                        class="rounded border-slate-800 bg-slate-900 text-sky-600"> SOURCE CODE
                </label>
            </div>
        </form>

        <div class="mt-20 flex justify-center gap-12">
            <div class="text-center">
                <div class="text-sky-500 font-bold text-xl">10M+</div>
                <div class="text-[10px] text-slate-600 uppercase">Posts Indexed</div>
            </div>
            <div class="text-center">
                <div class="text-sky-500 font-bold text-xl">140+</div>
                <div class="text-[10px] text-slate-600 uppercase">Onion Sources</div>
            </div>
            <div class="text-center">
                <div class="text-sky-500 font-bold text-xl">5Sec</div>
                <div class="text-[10px] text-slate-600 uppercase">Alert Response</div>
            </div>
        </div>
    </div>

    <footer class="absolute bottom-8 text-[10px] text-slate-700 uppercase flex gap-6">
        <span>&copy; 2026 DarkLeak Intel</span>
        <a href="#" class="hover:text-slate-400">API Access</a>
        <a href="#" class="hover:text-slate-400">Telegram Bot</a>
        <a href="#" class="hover:text-slate-400">Onion Node</a>
    </footer>
</body>

</html>