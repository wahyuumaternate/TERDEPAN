<?php

namespace Modules\Penugasan\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Penugasan\Console\Commands\HitungRekapKinerja;
use Modules\Penugasan\Console\Commands\KirimReminderDeadlinePenugasan;
use Modules\Penugasan\Console\Commands\KunciPeriodeKinerja;
use Modules\Penugasan\Console\Commands\PurgeTugasDitolak;
use Modules\Penugasan\Console\Commands\TandaiTugasTerlambat;
use Modules\Penugasan\Data\LaporanBulanan;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Policies\LaporanBulananPolicy;
use Modules\Penugasan\Policies\PenilaianPeriodikPolicy;
use Modules\Penugasan\Policies\PenugasanPolicy;
use Modules\Penugasan\Policies\SkpPolicy;
use Modules\Penugasan\Policies\UmpanBalikPerilakuPolicy;
use Nwidart\Modules\Traits\PathNamespace;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class PenugasanServiceProvider extends ServiceProvider
{
    use PathNamespace;

    protected string $name = 'Penugasan';

    protected string $nameLower = 'penugasan';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerPolicies();
        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));
    }

    /**
     * Register the policies.
     */
    protected function registerPolicies(): void
    {
        Gate::policy(Penugasan::class, PenugasanPolicy::class);
        Gate::policy(Skp::class, SkpPolicy::class);
        Gate::policy(UmpanBalikPerilaku::class, UmpanBalikPerilakuPolicy::class);
        Gate::policy(PenilaianPeriodik::class, PenilaianPeriodikPolicy::class);
        Gate::policy(LaporanBulanan::class, LaporanBulananPolicy::class);
        Gate::policy(RealisasiTeks::class, LaporanBulananPolicy::class);
        Gate::policy(BuktiDukungLink::class, LaporanBulananPolicy::class);
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        $this->commands([
            TandaiTugasTerlambat::class,
            PurgeTugasDitolak::class,
            KirimReminderDeadlinePenugasan::class,
            HitungRekapKinerja::class,
            KunciPeriodeKinerja::class,
        ]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command(TandaiTugasTerlambat::class)->everyFiveMinutes()->withoutOverlapping();
            $schedule->command(PurgeTugasDitolak::class)->hourly();
            $schedule->command(KirimReminderDeadlinePenugasan::class)->dailyAt('08:00');
            $schedule->command(KunciPeriodeKinerja::class)->dailyAt('00:10')->withoutOverlapping();
            $schedule->command(HitungRekapKinerja::class)->dailyAt('01:00')->withoutOverlapping();
        });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/'.$this->nameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->nameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->name, 'lang'), $this->nameLower);
            $this->loadJsonTranslationsFrom(module_path($this->name, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $configPath = module_path($this->name, config('modules.paths.generator.config.path'));

        if (is_dir($configPath)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configPath));

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $config = str_replace($configPath.DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $config_key = str_replace([DIRECTORY_SEPARATOR, '.php'], ['.', ''], $config);
                    $segments = explode('.', $this->nameLower.'.'.$config_key);

                    // Remove duplicated adjacent segments
                    $normalized = [];
                    foreach ($segments as $segment) {
                        if (end($normalized) !== $segment) {
                            $normalized[] = $segment;
                        }
                    }

                    $key = ($config === 'config.php') ? $this->nameLower : implode('.', $normalized);

                    $this->publishes([$file->getPathname() => config_path($config)], 'config');
                    $this->merge_config_from($file->getPathname(), $key);
                }
            }
        }
    }

    /**
     * Merge config from the given path recursively.
     */
    protected function merge_config_from(string $path, string $key): void
    {
        $existing = config($key, []);
        $module_config = require $path;

        config([$key => array_replace_recursive($existing, $module_config)]);
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->nameLower);
        $sourcePath = module_path($this->name, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->nameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->nameLower);

        Blade::componentNamespace(config('modules.namespace').'\\'.$this->name.'\\View\\Components', $this->nameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->nameLower)) {
                $paths[] = $path.'/modules/'.$this->nameLower;
            }
        }

        return $paths;
    }
}
