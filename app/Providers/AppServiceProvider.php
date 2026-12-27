<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $login = strtolower((string) $request->input('login', ''));
            return Limit::perMinute(5)->by($login . '|' . $request->ip());
        });

        Queue::createPayloadUsing(function () {
            $context = app(TenantContext::class);
            return $context->hasTenant() ? [
                'tenant_empresa_id' => $context->empresaId(),
                'tenant_filial_id' => $context->filialId(),
            ] : [];
        });

        Queue::before(function (JobProcessing $event) {
            $payload = $event->job->payload();
            $context = app(TenantContext::class);
            if (!empty($payload['tenant_empresa_id'])) {
                $context->set((int) $payload['tenant_empresa_id'], $payload['tenant_filial_id'] ?? null);
                $context->enforce(true);
            } else {
                $context->clear();
            }
        });

        Queue::after(function (JobProcessed $event) {
            app(TenantContext::class)->clear();
        });
    }
}
