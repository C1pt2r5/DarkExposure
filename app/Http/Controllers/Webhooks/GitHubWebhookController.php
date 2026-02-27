<?php

namespace App\Http\Controllers\Webhooks;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class GitHubWebhookController extends \App\Http\Controllers\Controller
{
    /**
     * Handle incoming GitHub webhook
     */
    public function handle(Request $request): JsonResponse
    {
        // Verify GitHub signature
        if (!$this->verifyGitHubSignature($request)) {
            Log::error('GitHub webhook signature verification failed');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $payload = $request->json()->all();
        $eventType = $request->header('X-GitHub-Event');

        // Handle different event types
        switch ($eventType) {
            case 'push':
                $this->handlePushEvent($payload);
                break;
            case 'repository':
                $this->handleRepositoryEvent($payload);
                break;
            case 'issues':
                $this->handleIssuesEvent($payload);
                break;
            case 'pull_request':
                $this->handlePullRequestEvent($payload);
                break;
            default:
                Log::info('Unhandled GitHub event type: ' . $eventType);
        }

        return response()->json(['status' => 'received'], 200);
    }

    /**
     * Verify GitHub webhook signature
     */
    protected function verifyGitHubSignature(Request $request): bool
    {
        $signature = $request->header('X-Hub-Signature-256');
        $payload = $request->getContent();
        $secret = config('services.github.webhook_secret');

        if (!$signature || !$secret) {
            return false;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Handle push events
     */
    protected function handlePushEvent(array $payload): void
    {
        $repository = $payload['repository']['full_name'];
        $branch = $payload['ref'];
        $commits = $payload['commits'];

        Log::info('GitHub push event', [
            'repository' => $repository,
            'branch' => $branch,
            'commit_count' => count($commits),
        ]);

        // Process commits for potential credential leaks
        foreach ($commits as $commit) {
            $this->scanCommitForLeaks($commit, $repository);
        }
    }

    /**
     * Handle repository events
     */
    protected function handleRepositoryEvent(array $payload): void
    {
        $action = $payload['action'];
        $repository = $payload['repository']['full_name'];

        Log::info('GitHub repository event', [
            'action' => $action,
            'repository' => $repository,
        ]);

        // Handle repository creation, deletion, etc.
        match($action) {
            'created' => $this->handleRepositoryCreated($payload),
            'deleted' => $this->handleRepositoryDeleted($payload),
            default => null,
        };
    }

    /**
     * Handle issues events
     */
    protected function handleIssuesEvent(array $payload): void
    {
        $action = $payload['action'];
        $issue = $payload['issue'];
        $repository = $payload['repository']['full_name'];

        Log::info('GitHub issues event', [
            'action' => $action,
            'repository' => $repository,
            'issue_number' => $issue['number'],
        ]);

        // Scan issue content for potential leaks
        if (in_array($action, ['opened', 'edited'])) {
            $this->scanIssueForLeaks($issue, $repository);
        }
    }

    /**
     * Handle pull request events
     */
    protected function handlePullRequestEvent(array $payload): void
    {
        $action = $payload['action'];
        $pullRequest = $payload['pull_request'];
        $repository = $payload['repository']['full_name'];

        Log::info('GitHub pull request event', [
            'action' => $action,
            'repository' => $repository,
            'pr_number' => $pullRequest['number'],
        ]);

        // Scan PR content for potential leaks
        if (in_array($action, ['opened', 'edited', 'reopened'])) {
            $this->scanPullRequestForLeaks($pullRequest, $repository);
        }
    }

    /**
     * Scan commit for potential credential leaks
     */
    protected function scanCommitForLeaks(array $commit, string $repository): void
    {
        $message = $commit['message'];
        $author = $commit['author']['email'] ?? $commit['author']['name'];

        // Check commit message for potential leaks
        if ($this->containsPotentialLeak($message)) {
            $this->createLeakFromCommit($commit, $repository);
        }

        // Check commit diff (would need to fetch from GitHub API)
        // This is a simplified version - in production you'd fetch the diff
        Log::info('Scanning commit for leaks', [
            'commit' => $commit['id'],
            'repository' => $repository,
            'message' => $message,
        ]);
    }

    /**
     * Handle repository creation
     */
    protected function handleRepositoryCreated(array $payload): void
    {
        $repository = $payload['repository'];
        
        // Could trigger monitoring setup for new repositories
        Log::info('New repository created', [
            'repository' => $repository['full_name'],
            'owner' => $repository['owner']['login'],
        ]);
    }

    /**
     * Handle repository deletion
     */
    protected function handleRepositoryDeleted(array $payload): void
    {
        $repository = $payload['repository'];
        
        Log::info('Repository deleted', [
            'repository' => $repository['full_name'],
        ]);
    }

    /**
     * Scan issue content for leaks
     */
    protected function scanIssueForLeaks(array $issue, string $repository): void
    {
        $title = $issue['title'];
        $body = $issue['body'] ?? '';

        if ($this->containsPotentialLeak($title) || $this->containsPotentialLeak($body)) {
            $this->createLeakFromIssue($issue, $repository);
        }
    }

    /**
     * Scan pull request content for leaks
     */
    protected function scanPullRequestForLeaks(array $pullRequest, string $repository): void
    {
        $title = $pullRequest['title'];
        $body = $pullRequest['body'] ?? '';

        if ($this->containsPotentialLeak($title) || $this->containsPotentialLeak($body)) {
            $this->createLeakFromPullRequest($pullRequest, $repository);
        }
    }

    /**
     * Check if text contains potential credential leaks
     */
    protected function containsPotentialLeak(string $text): bool
    {
        // Simple pattern matching for potential leaks
        $patterns = [
            '/password\s*[:=]\s*[^\s]+/i',
            '/api[_-]?key\s*[:=]\s*[^\s]+/i',
            '/secret\s*[:=]\s*[^\s]+/i',
            '/token\s*[:=]\s*[^\s]+/i',
            '/private[_-]?key/i',
            '/BEGIN RSA PRIVATE KEY/',
            '/BEGIN PRIVATE KEY/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create leak record from commit
     */
    protected function createLeakFromCommit(array $commit, string $repository): void
    {
        // This would create a leak record in the database
        // Simplified for this example
        Log::warning('Potential leak detected in commit', [
            'commit' => $commit['id'],
            'repository' => $repository,
            'message' => $commit['message'],
        ]);
    }

    /**
     * Create leak record from issue
     */
    protected function createLeakFromIssue(array $issue, string $repository): void
    {
        Log::warning('Potential leak detected in issue', [
            'issue' => $issue['number'],
            'repository' => $repository,
            'title' => $issue['title'],
        ]);
    }

    /**
     * Create leak record from pull request
     */
    protected function createLeakFromPullRequest(array $pullRequest, string $repository): void
    {
        Log::warning('Potential leak detected in pull request', [
            'pr' => $pullRequest['number'],
            'repository' => $repository,
            'title' => $pullRequest['title'],
        ]);
    }
}