<?php

namespace App\Jobs;

use App\Models\Export;
use App\Models\Leak;
use App\Models\Target;
use App\Models\AlertLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ExportCompleted;
use Carbon\Carbon;
use Exception;

class GenerateExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $exportId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $exportId)
    {
        $this->exportId = $exportId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $export = Export::find($this->exportId);

        if (!$export) {
            return;
        }

        $export->markAsProcessing();

        try {
            $data = $this->fetchData($export);
            $content = $this->generateContent($export->format, $data);
            $filePath = $this->saveFile($export, $content);

            $export->markAsCompleted(
                $filePath,
                $this->getFileName($export),
                strlen($content),
                count($data)
            );

            if ($export->notify_on_complete) {
                Notification::send(
                    $export->user,
                    new ExportCompleted($export)
                );
            }
        } catch (Exception $e) {
            $export->markAsFailed($e->getMessage());
        }
    }

    /**
     * Fetch data based on export type
     */
    protected function fetchData(Export $export): array
    {
        $filters = $export->filters ?? [];
        $teamId = $export->team_id;

        return match ($export->type) {
            'leaks' => $this->fetchLeaks($teamId, $filters),
            'targets' => $this->fetchTargets($teamId, $filters),
            'alerts' => $this->fetchAlerts($teamId, $filters),
            'evidence' => $this->fetchEvidence($teamId, $filters),
            'all' => $this->fetchAll($teamId, $filters),
            default => [],
        };
    }

    /**
     * Fetch leaks data
     */
    protected function fetchLeaks(string $teamId, array $filters): array
    {
        $query = Leak::where('team_id', $teamId);

        $this->applyFilters($query, $filters);

        return $query->with(['target', 'attachments', 'snapshots'])
            ->get()
            ->map(fn($leak) => $this->transformLeak($leak))
            ->toArray();
    }

    /**
     * Fetch targets data
     */
    protected function fetchTargets(string $teamId, array $filters): array
    {
        $query = Target::where('team_id', $teamId);

        $this->applyFilters($query, $filters);

        return $query->with(['keywords'])
            ->get()
            ->map(fn($target) => [
                'id' => $target->id,
                'name' => $target->name,
                'type' => $target->type,
                'value' => $target->value,
                'status' => $target->status,
                'monitored_since' => $target->created_at?->toISOString(),
                'last_checked' => $target->last_checked_at?->toISOString(),
                'keywords' => $target->keywords->pluck('keyword')->toArray(),
            ])
            ->toArray();
    }

    /**
     * Fetch alerts data
     */
    protected function fetchAlerts(string $teamId, array $filters): array
    {
        $query = AlertLog::where('team_id', $teamId);

        $this->applyFilters($query, $filters);

        return $query->get()
            ->map(fn($alert) => [
                'id' => $alert->id,
                'type' => $alert->type,
                'severity' => $alert->severity,
                'message' => $alert->message,
                'status' => $alert->status,
                'sent_at' => $alert->created_at?->toISOString(),
            ])
            ->toArray();
    }

    /**
     * Fetch evidence data
     */
    protected function fetchEvidence(string $teamId, array $filters): array
    {
        $query = Leak::where('team_id', $teamId);

        $this->applyFilters($query, $filters);

        return $query->with(['attachments', 'snapshots'])
            ->whereHas('attachments')
            ->orWhereHas('snapshots')
            ->get()
            ->map(fn($leak) => [
                'leak_id' => $leak->id,
                'leak_title' => $leak->title,
                'attachments' => $leak->attachments->map(fn($a) => [
                    'filename' => $a->filename,
                    'type' => $a->type,
                    'size' => $a->size,
                    'created_at' => $a->created_at?->toISOString(),
                ])->toArray(),
                'snapshots' => $leak->snapshots->map(fn($s) => [
                    'url' => $s->url,
                    'captured_at' => $s->captured_at?->toISOString(),
                ])->toArray(),
            ])
            ->toArray();
    }

    /**
     * Fetch all data
     */
    protected function fetchAll(string $teamId, array $filters): array
    {
        return [
            'leaks' => $this->fetchLeaks($teamId, $filters),
            'targets' => $this->fetchTargets($teamId, $filters),
            'alerts' => $this->fetchAlerts($teamId, $filters),
            'exported_at' => now()->toISOString(),
        ];
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, array $filters): void
    {
        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to']));
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['severity'])) {
            $query->whereIn('severity', (array) $filters['severity']);
        }

        if (!empty($filters['target_id'])) {
            $query->where('target_id', $filters['target_id']);
        }
    }

    /**
     * Transform leak data
     */
    protected function transformLeak($leak): array
    {
        return [
            'id' => $leak->id,
            'title' => $leak->title,
            'description' => $leak->description,
            'source' => $leak->source,
            'url' => $leak->url,
            'severity' => $leak->severity,
            'status' => $leak->status,
            'detected_at' => $leak->detected_at?->toISOString(),
            'confirmed_at' => $leak->confirmed_at?->toISOString(),
            'resolved_at' => $leak->resolved_at?->toISOString(),
            'target' => $leak->target?->name,
            'has_evidence' => $leak->attachments->isNotEmpty() || $leak->snapshots->isNotEmpty(),
        ];
    }

    /**
     * Generate content based on format
     */
    protected function generateContent(string $format, array $data): string
    {
        return match ($format) {
            'json' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'csv' => $this->toCsv($data),
            'xml' => $this->toXml($data),
            default => json_encode($data, JSON_PRETTY_PRINT),
        };
    }

    /**
     * Convert data to CSV
     */
    protected function toCsv(array $data): string
    {
        if (empty($data)) {
            return '';
        }

        $headers = $this->getCsvHeaders($data);
        $lines = [implode(',', $headers)];

        foreach ($data as $item) {
            $values = [];
            foreach ($headers as $header) {
                $value = $item[$header] ?? '';
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $values[] = '"' . str_replace('"', '""', (string) $value) . '"';
            }
            $lines[] = implode(',', $values);
        }

        return implode("\n", $lines);
    }

    /**
     * Get CSV headers from data
     */
    protected function getCsvHeaders(array $data): array
    {
        $allKeys = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $allKeys = array_merge($allKeys, array_keys($item));
            }
        }
        return array_unique(array_filter($allKeys, fn($key) => !is_numeric($key)));
    }

    /**
     * Convert data to XML
     */
    protected function toXml(array $data): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<export>' . "\n";
        $xml .= '  <exported_at>' . now()->toISOString() . '</exported_at>' . "\n";

        foreach ($data as $key => $item) {
            $xml .= '  <item>' . "\n";
            $xml .= $this->arrayToXml($item, '    ');
            $xml .= '  </item>' . "\n";
        }

        $xml .= '</export>';
        return $xml;
    }

    /**
     * Convert array to XML string
     */
    protected function arrayToXml(array $data, string $indent = ''): string
    {
        $xml = '';
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $xml .= $indent . '<' . $key . '>' . "\n";
                $xml .= $this->arrayToXml($value, $indent . '  ');
                $xml .= $indent . '</' . $key . '>' . "\n";
            } else {
                $xml .= $indent . '<' . $key . '>' . htmlspecialchars((string) $value) . '</' . $key . '>' . "\n";
            }
        }
        return $xml;
    }

    /**
     * Save file to storage
     */
    protected function saveFile(Export $export, string $content): string
    {
        $filename = $this->getFileName($export);
        $path = 'exports/' . $export->team_id . '/' . $filename;

        Storage::put($path, $content);

        return $path;
    }

    /**
     * Get filename for export
     */
    protected function getFileName(Export $export): string
    {
        return sprintf(
            '%s_%s_%s.%s',
            $export->type,
            now()->format('Y-m-d_His'),
            $export->id,
            $export->format
        );
    }

    /**
     * Handle job failure
     */
    public function failed(Exception $exception): void
    {
        $export = Export::find($this->exportId);

        if ($export) {
            $export->markAsFailed($exception->getMessage());
        }
    }
}