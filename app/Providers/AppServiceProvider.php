<?php

namespace App\Providers;

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\Contracts\PrivacyAgent;
use App\Agents\Contracts\SafetyAgent;
use App\Agents\Contracts\TriageAgent;
use App\Agents\Implementations\GeminiSafetyAgent;
use App\Agents\Implementations\GeminiTriageAgent;
use App\Agents\Implementations\NullOrchestratorAgent;
use App\Agents\Implementations\NullPrivacyAgent;
use App\Agents\Implementations\NullSafetyAgent;
use App\Agents\Implementations\NullTriageAgent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $aiEnabled = (bool) config('agents.ai.enabled', false);
        $aiProvider = (string) config('agents.ai.provider', 'gemini');
        $geminiKeyConfigured = (string) config('services.gemini.api_key', '') !== '';

        if ($aiEnabled && $aiProvider === 'gemini' && $geminiKeyConfigured) {
            $this->app->bind(TriageAgent::class, GeminiTriageAgent::class);
            $this->app->bind(SafetyAgent::class, GeminiSafetyAgent::class);
        } else {
            $this->app->bind(TriageAgent::class, NullTriageAgent::class);
            $this->app->bind(SafetyAgent::class, NullSafetyAgent::class);
        }

        $this->app->bind(PrivacyAgent::class, NullPrivacyAgent::class);
        $this->app->bind(OrchestratorAgent::class, NullOrchestratorAgent::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
