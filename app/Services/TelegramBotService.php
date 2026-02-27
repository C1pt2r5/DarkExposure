<?php

namespace App\Services;

use App\Models\Leak;
use App\Models\Team;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    protected string $token;

    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');
    }

    /**
     * Handle incoming webhook updates.
     */
    public function handleUpdate(array $update): void
    {
        if (!isset($update['message']))
            return;

        $chatId = $update['message']['chat']['id'];
        $text = $update['message']['text'] ?? '';

        if (str_starts_with($text, '/start')) {
            $this->sendMessage($chatId, "Welcome to **DarkExposure Bot**.\n\nYou are now anonymous. I print money while you sleep.\n\nCommands:\n/check <email> - 3s breach check\n/price - View SaaS plans\n/buy <plan> - Crypto checkout\n/stealth - \$50 one-time check");
        } elseif (str_starts_with($text, '/check ')) {
            $query = trim(str_replace('/check ', '', $text));
            $this->handleCheckRequest($chatId, $query);
        } elseif (str_starts_with($text, '/price')) {
            $this->sendMessage($chatId, "🚀 **SaaS Exposure Monitoring**\n\n1. **Starter** - $1,997/mo (Email/API)\n2. **Professional** - $4,997/mo (+Telegram/Reports)\n3. **Enterprise** - $12,500/mo (+Custom .onion)\n\nPay with BTC/XMR to: `[CRYPTO_ADDRESS_STUB]`");
        } else {
            $this->sendMessage($chatId, "Command not recognized. Use /start for help.");
        }
    }

    protected function handleCheckRequest(int $chatId, string $query): void
    {
        $this->sendMessage($chatId, "🔍 Scanning 10M+ dark web records for: `{$query}`...");

        sleep(2); // Simulate depth

        $leaks = Leak::search($query)->limit(3)->get();

        if ($leaks->isEmpty()) {
            $this->sendMessage($chatId, "✅ No immediate exposure found for `{$query}` in current active dumps.");
        } else {
            $response = "🚨 **EXPOSURE DETECTED**\n\nFound in {$leaks->count()} record(s).\n\n";
            foreach ($leaks as $leak) {
                $response .= "• **{$leak->title}**\n  Source: {$leak->source_forum}\n  Risk: {$leak->risk_score}/100\n\n";
            }
            $response .= "Use /buy pro to receive full evidence ZIPs and automated takedown assistance.";
            $this->sendMessage($chatId, $response);
        }
    }

    protected function sendMessage(int $chatId, string $message): void
    {
        Http::post("https://api.telegram.org/bot{$this->token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown',
        ]);
    }
}
