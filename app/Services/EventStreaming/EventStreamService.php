<?php

namespace App\Services\EventStreaming;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class EventStreamService
{
    protected string $streamPrefix = 'darkexposure:events:';
    protected int $maxStreamLength = 10000;

    /**
     * Publish event to stream
     */
    public function publish(string $event, array $data, ?string $teamId = null): string
    {
        $streamKey = $this->getStreamKey($teamId);
        $eventId = $this->generateEventId();

        $eventData = [
            'id' => $eventId,
            'event' => $event,
            'data' => json_encode($data),
            'timestamp' => now()->toISOString(),
            'team_id' => $teamId,
        ];

        // Add to Redis stream
        Redis::xadd($streamKey, '*', $eventData);

        // Trim stream to max length
        Redis::xtrim($streamKey, 'MAXLEN', '~', $this->maxStreamLength);

        // Also publish to Pub/Sub for real-time subscribers
        Redis::publish($this->getChannelName($teamId), json_encode([
            'event' => $event,
            'data' => $data,
            'timestamp' => now()->toISOString(),
        ]));

        return $eventId;
    }

    /**
     * Subscribe to events (returns generator)
     */
    public function subscribe(?string $teamId = null, array $events = [], int $timeout = 60): \Generator
    {
        $streamKey = $this->getStreamKey($teamId);
        $lastId = '$';

        $startTime = time();

        while (time() - $startTime < $timeout) {
            $messages = Redis::xread(['COUNT' => 10, 'BLOCK' => 1000, 'STREAM' => $streamKey, $lastId]);

            if ($messages) {
                foreach ($messages[$streamKey] ?? [] as $id => $message) {
                    $lastId = $id;

                    $event = $message['event'] ?? null;
                    if (empty($events) || in_array($event, $events)) {
                        yield [
                            'id' => $id,
                            'event' => $event,
                            'data' => json_decode($message['data'] ?? '{}', true),
                            'timestamp' => $message['timestamp'] ?? null,
                        ];
                    }
                }
            }

            usleep(100000); // 100ms
        }
    }

    /**
     * Read events from stream
     */
    public function readEvents(?string $teamId = null, string $fromId = '0', int $count = 100): array
    {
        $streamKey = $this->getStreamKey($teamId);

        $messages = Redis::xrange($streamKey, $fromId, '+', $count);

        return array_map(function ($id, $message) {
            return [
                'id' => $id,
                'event' => $message['event'] ?? null,
                'data' => json_decode($message['data'] ?? '{}', true),
                'timestamp' => $message['timestamp'] ?? null,
            ];
        }, array_keys($messages), $messages);
    }

    /**
     * Create consumer group
     */
    public function createConsumerGroup(string $groupName, ?string $teamId = null, string $startId = '0'): bool
    {
        $streamKey = $this->getStreamKey($teamId);

        try {
            Redis::xgroup('CREATE', $streamKey, $groupName, $startId, 'MKSTREAM');
            return true;
        } catch (\Exception $e) {
            // Group already exists
            return false;
        }
    }

    /**
     * Read from consumer group
     */
    public function readFromGroup(string $groupName, string $consumerName, ?string $teamId = null, int $count = 10): array
    {
        $streamKey = $this->getStreamKey($teamId);

        $messages = Redis::xreadgroup(
            'GROUP', $groupName, $consumerName,
            'COUNT', $count,
            'STREAMS', $streamKey, '>'
        );

        if (!$messages) {
            return [];
        }

        return array_map(function ($id, $message) {
            return [
                'id' => $id,
                'event' => $message['event'] ?? null,
                'data' => json_decode($message['data'] ?? '{}', true),
                'timestamp' => $message['timestamp'] ?? null,
            ];
        }, array_keys($messages[$streamKey] ?? []), $messages[$streamKey] ?? []);
    }

    /**
     * Acknowledge message
     */
    public function acknowledge(string $groupName, string $eventId, ?string $teamId = null): bool
    {
        $streamKey = $this->getStreamKey($teamId);
        Redis::xack($streamKey, $groupName, $eventId);
        return true;
    }

    /**
     * Get stream length
     */
    public function getStreamLength(?string $teamId = null): int
    {
        $streamKey = $this->getStreamKey($teamId);
        return Redis::xlen($streamKey);
    }

    /**
     * Get pending messages for consumer group
     */
    public function getPending(string $groupName, ?string $teamId = null): array
    {
        $streamKey = $this->getStreamKey($teamId);

        $pending = Redis::xpending($streamKey, $groupName);

        if (!$pending) {
            return [];
        }

        return $pending;
    }

    /**
     * Claim pending messages
     */
    public function claimPending(string $groupName, string $consumerName, int $minIdleTime = 60000, ?string $teamId = null): array
    {
        $streamKey = $this->getStreamKey($teamId);

        $pending = $this->getPending($groupName, $teamId);

        if (empty($pending)) {
            return [];
        }

        $messageIds = [];
        $messages = Redis::xpending($streamKey, $groupName, '-', '+', 10);

        foreach ($messages ?? [] as $message) {
            if ($message[1] > $minIdleTime) { // idle time in ms
                $messageIds[] = $message[0];
            }
        }

        if (empty($messageIds)) {
            return [];
        }

        return Redis::xclaim($streamKey, $groupName, $consumerName, $minIdleTime, ...$messageIds);
    }

    /**
     * Get stream key
     */
    protected function getStreamKey(?string $teamId): string
    {
        return $teamId 
            ? "{$this->streamPrefix}team:{$teamId}"
            : "{$this->streamPrefix}global";
    }

    /**
     * Get channel name for Pub/Sub
     */
    protected function getChannelName(?string $teamId): string
    {
        return $teamId 
            ? "darkexposure:channel:team:{$teamId}"
            : "darkexposure:channel:global";
    }

    /**
     * Generate unique event ID
     */
    protected function generateEventId(): string
    {
        return uniqid('evt_', true);
    }

    /**
     * Get event types
     */
    public function getEventTypes(): array
    {
        return [
            'leak.created',
            'leak.confirmed',
            'leak.resolved',
            'leak.false_positive',
            'target.created',
            'target.updated',
            'target.deleted',
            'alert.sent',
            'alert.failed',
            'evidence.generated',
            'export.completed',
            'export.failed',
            'webhook.delivered',
            'webhook.failed',
            'team.created',
            'team.updated',
            'user.created',
            'user.updated',
        ];
    }
}