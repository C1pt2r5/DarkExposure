<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sentry Node | DarkExposure Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&display=swap');

        body {
            font-family: 'JetBrains Mono', monospace;
            background-color: #020617;
            color: #f8fafc;
        }

        .cyber-panel {
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid #1e293b;
        }

        .risk-glow-high {
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
            border-color: rgba(239, 68, 68, 0.5);
        }

        .sidebar-item:hover {
            background: rgba(14, 165, 233, 0.1);
            border-left: 2px solid #0ea5e9;
        }
    </style>
</head>

<body class="bg-[url('https://grainy-gradients.vercel.app/noise.svg')]">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 border-r border-slate-800 flex flex-col">
            <div class="p-6 border-b border-slate-800">
                <h1 class="font-bold text-xl tracking-tighter">DARK<span class="text-sky-500">EXPOSURE</span></h1>
                <div class="text-[10px] text-slate-500 uppercase mt-1">Tenant Node: {{ auth()->user()->team->id }}</div>
            </div>

            <nav class="flex-1 p-4 space-y-2">
                <a href="#" class="block p-3 rounded sidebar-item text-sky-500">DASHBOARD</a>
                <a href="#" class="block p-3 rounded sidebar-item text-slate-400">EXPOSURE ARCHIVE</a>
                <a href="#" class="block p-3 rounded sidebar-item text-slate-400">TARGETS</a>
                <a href="{{ route('billing') }}" class="block p-3 rounded sidebar-item text-slate-400">BILLING</a>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <div class="text-[10px] text-emerald-500 uppercase flex items-center">
                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-2 animate-pulse"></span> Systems Operational
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-auto p-10">
            <div class="flex justify-between items-start mb-10">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">SECURITY POSTURE</h2>
                    <p class="text-slate-500">Executive reconnaissance summary for {{ auth()->user()->team->company }}
                    </p>
                </div>
                <div class="flex gap-4">
                    <div class="cyber-panel p-4 rounded text-center">
                        <div class="text-[10px] text-slate-500 uppercase">Days Since Breach</div>
                        <div class="text-2xl font-bold text-emerald-500">14</div>
                    </div>
                    <div class="cyber-panel p-4 rounded text-center risk-glow-high">
                        <div class="text-[10px] text-slate-500 uppercase">Active Threats</div>
                        <div class="text-2xl font-bold text-red-500">03</div>
                    </div>
                </div>
            </div>

            <!-- Charts & Metrics -->
            <div class="grid grid-cols-3 gap-6 mb-6">
                <div class="col-span-2 cyber-panel p-6 rounded-lg">
                    <h3 class="text-xs uppercase text-slate-500 mb-4 tracking-widest">Exposure Timeline (30D)</h3>
                    <div id="chart"></div>
                </div>
                <div class="cyber-panel p-6 rounded-lg flex flex-col justify-center items-center text-center">
                    <h3 class="text-xs uppercase text-slate-500 mb-6 tracking-widest">Composite Risk Score</h3>
                    <div class="relative flex items-center justify-center">
                        <svg class="w-40 h-40">
                            <circle cx="80" cy="80" r="70" fill="none" stroke="#1e293b" stroke-width="10" />
                            <circle cx="80" cy="80" r="70" fill="none" stroke="#ef4444" stroke-width="10"
                                stroke-dasharray="440" stroke-dashoffset="110" stroke-linecap="round" />
                        </svg>
                        <div class="absolute text-4xl font-bold">75</div>
                    </div>
                    <div class="text-red-500 mt-4 text-xs font-bold uppercase">High Risk Intensity</div>
                </div>
            </div>

            <!-- Recent Leaks -->
            <div class="cyber-panel rounded-lg overflow-hidden">
                <div class="p-4 border-b border-slate-800 flex justify-between items-center">
                    <h3 class="text-xs uppercase text-slate-400 tracking-widest">Recent Intelligence Feed</h3>
                    <button class="text-[10px] text-sky-500 hover:text-sky-400">REFRESH STREAM</button>
                </div>
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-800">
                            <th class="p-4 uppercase text-[10px]">Incident</th>
                            <th class="p-4 uppercase text-[10px]">Source</th>
                            <th class="p-4 uppercase text-[10px]">Severity</th>
                            <th class="p-4 uppercase text-[10px]">Status</th>
                            <th class="p-4 uppercase text-[10px]">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <tr class="hover:bg-slate-800/20 transition-colors">
                            <td class="p-4">
                                <div class="font-bold">Credential Dump #419</div>
                                <div class="text-[10px] text-slate-500">Detected: 2h ago</div>
                            </td>
                            <td class="p-4 text-xs font-mono text-slate-400">breach_v3.onion</td>
                            <td class="p-4">
                                <span
                                    class="bg-red-500/10 text-red-500 px-2 py-1 rounded text-[10px] border border-red-500/50">CRITICAL</span>
                            </td>
                            <td class="p-4">
                                <span class="text-emerald-500 text-[10px] uppercase">Monitoring</span>
                            </td>
                            <td class="p-4">
                                <button class="text-sky-500 hover:text-sky-300 text-[10px] uppercase">Report
                                    PDF</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        var options = {
            series: [{
                name: 'Leaks',
                data: [0, 4, 3, 10, 5, 12, 8]
            }],
            chart: {
                height: 250,
                type: 'line',
                toolbar: { show: false },
                foreColor: '#64748b'
            },
            stroke: { curve: 'smooth', colors: ['#0ea5e9'] },
            grid: { borderColor: '#1e293b' },
            xaxis: { categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] }
        };

        var chart = new ApexCharts(document.querySelector("#chart"), options);
        chart.render();
    </script>
</body>

</html>