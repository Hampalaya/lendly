<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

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
        if (config('filesystems.disks.local.driver') === 's3') {
            config(['livewire.temporary_file_upload.disk' => 'upload-staging']);
        }

        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());
        Livewire::addPersistentMiddleware([EnsureUserHasRole::class]);

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard !== 'web' || ! request()->hasSession()) {
                return;
            }

            request()->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($event->user->getAuthPassword()));
        });
    }
}
