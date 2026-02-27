<?php

namespace App\Http\Controllers\Webhooks;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends WebhookController
{
    /**
     * Handle incoming Stripe webhook
     */
    public function handle(Request $request): Response
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Handle different event types
        switch ($event->type) {
            case 'invoice.payment_succeeded':
                $this->handlePaymentSucceeded($event);
                break;
            case 'invoice.payment_failed':
                $this->handlePaymentFailed($event);
                break;
            case 'customer.subscription.created':
                $this->handleSubscriptionCreated($event);
                break;
            case 'customer.subscription.updated':
                $this->handleSubscriptionUpdated($event);
                break;
            case 'customer.subscription.deleted':
                $this->handleSubscriptionDeleted($event);
                break;
            default:
                Log::info('Unhandled Stripe event type: ' . $event->type);
        }

        return response()->json(['status' => 'received'], 200);
    }

    /**
     * Handle successful payment
     */
    protected function handlePaymentSucceeded($event): void
    {
        $invoice = $event->data->object;
        $customerId = $invoice->customer;
        
        // Find team by Stripe customer ID
        $team = \App\Models\Team::where('stripe_customer_id', $customerId)->first();
        
        if ($team) {
            // Update subscription status
            $team->subscription->update([
                'status' => 'active',
                'last_payment_at' => now(),
                'next_billing_at' => $invoice->next_payment_attempt_at ? \Carbon\Carbon::createFromTimestamp($invoice->next_payment_attempt_at) : null,
            ]);

            Log::info('Payment succeeded for team', [
                'team_id' => $team->id,
                'amount' => $invoice->amount_paid,
                'currency' => $invoice->currency,
            ]);
        }
    }

    /**
     * Handle failed payment
     */
    protected function handlePaymentFailed($event): void
    {
        $invoice = $event->data->object;
        $customerId = $invoice->customer;
        
        $team = \App\Models\Team::where('stripe_customer_id', $customerId)->first();
        
        if ($team) {
            // Mark subscription as past_due
            $team->subscription->update([
                'status' => 'past_due',
                'failed_payment_attempts' => $team->subscription->failed_payment_attempts + 1,
            ]);

            Log::warning('Payment failed for team', [
                'team_id' => $team->id,
                'amount' => $invoice->amount_due,
                'currency' => $invoice->currency,
                'attempts' => $team->subscription->failed_payment_attempts,
            ]);
        }
    }

    /**
     * Handle subscription creation
     */
    protected function handleSubscriptionCreated($event): void
    {
        $subscription = $event->data->object;
        $customerId = $subscription->customer;
        
        $team = \App\Models\Team::where('stripe_customer_id', $customerId)->first();
        
        if ($team) {
            // Create or update subscription record
            $team->subscription()->updateOrCreate(
                ['stripe_subscription_id' => $subscription->id],
                [
                    'plan_id' => $subscription->items->data[0]->price->product,
                    'status' => $subscription->status,
                    'current_period_end' => \Carbon\Carbon::createFromTimestamp($subscription->current_period_end),
                    'current_period_start' => \Carbon\Carbon::createFromTimestamp($subscription->current_period_start),
                ]
            );

            Log::info('Subscription created for team', [
                'team_id' => $team->id,
                'subscription_id' => $subscription->id,
                'plan' => $subscription->items->data[0]->price->product,
            ]);
        }
    }

    /**
     * Handle subscription updates
     */
    protected function handleSubscriptionUpdated($event): void
    {
        $subscription = $event->data->object;
        
        $team = \App\Models\Team::where('stripe_subscription_id', $subscription->id)->first();
        
        if ($team) {
            $team->subscription->update([
                'status' => $subscription->status,
                'current_period_end' => \Carbon\Carbon::createFromTimestamp($subscription->current_period_end),
            ]);

            Log::info('Subscription updated for team', [
                'team_id' => $team->id,
                'subscription_id' => $subscription->id,
                'status' => $subscription->status,
            ]);
        }
    }

    /**
     * Handle subscription deletion
     */
    protected function handleSubscriptionDeleted($event): void
    {
        $subscription = $event->data->object;
        
        $team = \App\Models\Team::where('stripe_subscription_id', $subscription->id)->first();
        
        if ($team) {
            $team->subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            Log::info('Subscription cancelled for team', [
                'team_id' => $team->id,
                'subscription_id' => $subscription->id,
            ]);
        }
    }
}