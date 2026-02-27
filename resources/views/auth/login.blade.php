<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DarkExposure | Secure Core Access</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&display=swap');

        body {
            font-family: 'JetBrains Mono', monospace;
            background-color: #020617;
        }

        .cyber-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid #1e293b;
            box-shadow: 0 0 20px rgba(14, 165, 233, 0.1);
        }

        .cyber-glow:focus {
            box-shadow: 0 0 10px rgba(14, 165, 233, 0.5);
        }

        .crt::before {
            content: " ";
            display: block;
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.25) 50%), linear-gradient(90deg, rgba(255, 0, 0, 0.06), rgba(0, 255, 0, 0.02), rgba(0, 0, 118, 0.06));
            z-index: 2;
            background-size: 100% 2px, 3px 100%;
            pointer-events: none;
        }
    </style>
</head>

<body
    class="crt min-h-screen flex items-center justify-center p-6 bg-[url('https://grainy-gradients.vercel.app/noise.svg')] bg-fixed">
    <div class="max-w-md w-full cyber-card rounded-lg p-8 relative overflow-hidden">
        <!-- Decoration -->
        <div class="absolute top-0 right-0 p-2 text-[10px] text-sky-500/30 uppercase">Secure Link Authorization</div>

        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-white tracking-tighter mb-2">DARK<span
                    class="text-sky-500">EXPOSURE</span></h1>
            <p class="text-slate-400 text-sm">Enter your registered email to receive a secure access node.</p>
        </div>

        @if (session('status'))
            <div class="bg-sky-500/10 border border-sky-500/50 text-sky-400 p-3 rounded mb-6 text-xs">
                {{ session('status') }}
            </div>
        @endif

        <form action="/login" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[10px] uppercase text-slate-500 mb-1">Authorization Email</label>
                <input type="email" name="email" required placeholder="name@company.onion"
                    class="w-full bg-slate-900 border border-slate-800 text-white p-3 rounded cyber-glow outline-none transition-all placeholder:text-slate-700">
            </div>

            <button type="submit"
                class="w-full bg-sky-600 hover:bg-sky-500 text-white font-bold p-3 rounded transition-all shadow-[0_0_15px_rgba(14,165,233,0.3)] uppercase text-xs tracking-widest">
                Generate Access Link
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-600 uppercase">ACCESS ONLY PERMITTED VIA AUTHORIZED GATEWAY</p>
        </div>
    </div>
</body>

</html>