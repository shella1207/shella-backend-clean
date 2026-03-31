<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Mail\MailManager;
use App\Mail\CustomSmtpTransportFactory;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Set SSL context defaults early (before mail config is loaded)
        // This is a fallback in case Symfony Mailer doesn't use our custom context
        stream_context_set_default([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fix SSL certificate verification issue for SMTP
        // This handles cases where the certificate CN doesn't match the hostname
        // (e.g., Hostinger SMTP where cert CN is ipv6.srv745718.hstgr.cloud but hostname is smtp.hostinger.com)
        
        // Ensure SSL context is set globally (as fallback)
        stream_context_set_default([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);

        // Configure mail manager to use custom transport factory with SSL context
        // Use afterResolving to ensure ConfigServiceProvider has already loaded mail config
        $this->app->afterResolving(MailManager::class, function ($mailManager) {
            $mailManager->extend('smtp', function ($config) {
                // Log that our factory is being called
                \Log::info('AppServiceProvider: MailManager extend callback called', [
                    'config_keys' => array_keys($config),
                    'host' => $config['host'] ?? 'not set',
                    'username' => $config['username'] ?? 'not set',
                ]);
                // Use our custom factory that sets SSL context on the socket stream
                // Return transport directly - MailManager won't call configureSmtpTransport on custom creators
                $transport = CustomSmtpTransportFactory::create($config);
                
                // Manually configure stream options if needed (bypass MailManager's configureSmtpTransport)
                // This prevents any issues with MailManager trying to configure the stream
                return $transport;
            });
        });
        
        // Titan Board Implementation: Register Observers for proactive cache warming
        // When models are updated, cache is warmed BEFORE users request it (0ms cold start)
        \App\Models\Store::observe(\App\Observers\StoreObserver::class);
        \App\Models\Banner::observe(\App\Observers\BannerObserver::class);
        \App\Models\Category::observe(\App\Observers\CategoryObserver::class);
    }
}
