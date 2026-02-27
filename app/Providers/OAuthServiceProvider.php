<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Passport\Passport;
use Laravel\Passport\Client;
use Carbon\Carbon;

class OAuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Configure Passport
        Passport::routes(function ($router) {
            $router->forAccessTokens();
            $router->forPersonalAccessTokens();
            $router->forTransientTokens();
        });

        // Set token expiration times
        Passport::tokensExpireIn(Carbon::now()->addHours(24));
        Passport::refreshTokensExpireIn(Carbon::now()->addDays(30));
        Passport::personalAccessTokensExpireIn(Carbon::now()->addMonths(6));

        // Enable password grant for resource owner credentials
        Passport::enablePasswordGrant();

        // Enable client credentials grant
        Passport::enableClientCredentialsGrant();

        // Enable authorization code grant
        Passport::enableImplicitGrant();

        // Enable refresh token grant
        Passport::enableRefreshTokenGrant();

        // Register custom grant types
        Passport::tokensCan([
            'leak:read' => 'Read leak information',
            'leak:write' => 'Create and update leaks',
            'leak:delete' => 'Delete leaks',
            'target:read' => 'Read target information',
            'target:write' => 'Create and update targets',
            'target:delete' => 'Delete targets',
            'webhook:read' => 'Read webhook information',
            'webhook:write' => 'Create and update webhooks',
            'webhook:delete' => 'Delete webhooks',
            'export:read' => 'Read export information',
            'export:write' => 'Create exports',
            'evidence:read' => 'Read evidence information',
            'evidence:write' => 'Create evidence packages',
            'team:read' => 'Read team information',
            'team:write' => 'Create and update teams',
            'admin' => 'Full administrative access',
            'monitoring' => 'Monitoring and scanning access',
            'analytics' => 'Analytics and reporting access',
        ]);

        // Register event listeners for OAuth events
        Passport::tokensTypeMap([
            'access_token' => \Laravel\Passport\Token::class,
            'refresh_token' => \Laravel\Passport\RefreshToken::class,
        ]);

        // Custom token revocation logic
        Passport::tokensRevokedCallback(function ($token) {
            // Log token revocation
            \Log::info('OAuth token revoked', [
                'token_id' => $token->id,
                'user_id' => $token->user_id,
                'client_id' => $token->client_id,
                'revoked_at' => now(),
            ]);
        });

        // Custom token creation logic
        Passport::afterCreatingAccessToken(function ($token, $client, $user) {
            // Log successful token creation
            \Log::info('OAuth token created', [
                'token_id' => $token->id,
                'user_id' => $user->id,
                'client_id' => $client->id,
                'created_at' => now(),
            ]);

            // Update client usage statistics
            $client->increment('access_token_count');
            $client->last_used_at = now();
            $client->save();
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}