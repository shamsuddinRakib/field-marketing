<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use App\Models\backend\CompanySetting;
use App\Models\backend\WebsiteSetting;
use Illuminate\Support\Facades\URL;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::if(
            'perm',
            fn($keyOrRoute, $ability = 'view') =>
            auth()->check()
                && method_exists(auth()->user(), 'canDo')
                && auth()->user()->canDo($keyOrRoute, $ability)
        );

        // Multiple prefix supported: @permgroup(['usermanage.users.','usermanage.rbac.'])
        Blade::if('permgroup', function ($prefixes, array $abilities = null) {
            $u = auth()->user();
            if (! $u || ! method_exists($u, 'canAnyPrefix')) {
                return false;
            }

            $abilities = $abilities ?? ['view', 'add', 'edit', 'delete', 'export'];
            $prefixes  = is_array($prefixes) ? $prefixes : [$prefixes];

            foreach ($prefixes as $p) {
                if ($u->canAnyPrefix(rtrim($p, '.'), $abilities)) { // ⬅️ এখানে rtrim
                    return true;
                }
            }
            return false;
        });

        // Share active company setting with all views (logo, name, phone etc.)
        try {
            $companySettings = null;
            if (class_exists(WebsiteSetting::class)) {
                $companySettings = WebsiteSetting::first();
            }
            view()->share('companySettings', $companySettings);
        } catch (\Exception $e) {
            // Ignore DB errors during install/migrations
        }

        //froce https in production
        //     if (request()->header('x-forwarded-proto') == 'https') {
        // \URL::forceScheme('https');
        // }


        Scramble::configure()
            ->withOperationTransformers(function (Operation $operation) {
                $schemaType = new StringType();

                $parameter = Parameter::make('X-API-KEY', 'header')
                    ->required(true)
                    ->description('Application API key header');

                // Auto-fill X-API-KEY only in local environment so production never exposes secrets
                if (app()->isLocal() && filled(config('app.api_key'))) {
                    $apiKey = (string) config('app.api_key');
                    $schemaType->default($apiKey);
                    $parameter->example($apiKey);
                }

                $parameter->setSchema(Schema::fromType($schemaType));

                $operation->addParameters([$parameter]);
            });
    }
}
