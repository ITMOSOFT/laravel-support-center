<?php

namespace ItmoSoft\SupportCenter;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class SupportCenterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/support-center.php', 'support-center');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/support-center.php' => config_path('support-center.php'),
        ], 'itmosoft-support-center-config');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (config('support-center.route.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if (class_exists(Broadcast::class)) {
            Broadcast::channel('support.conversation.{conversation}', function ($user, $conversationId) {
                return \ItmoSoft\SupportCenter\Models\SupportConversation::query()
                    ->whereKey($conversationId)
                    ->where(function ($query) use ($user) {
                        $query->where(function ($q) use ($user) {
                            $q->where('customer_type', $user->getMorphClass())
                                ->where('customer_id', $user->getKey());
                        })->orWhere(function ($q) use ($user) {
                            $q->where('assigned_agent_type', $user->getMorphClass())
                                ->where('assigned_agent_id', $user->getKey());
                        })->orWhereHas('participants', function ($q) use ($user) {
                            $q->where('participant_type', $user->getMorphClass())
                                ->where('participant_id', $user->getKey());
                        });
                    })->exists();
            });
        }
    }
}
