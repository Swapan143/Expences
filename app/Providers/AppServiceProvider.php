<?php

namespace App\Providers;

use App\Models\Discussion;
use App\Models\DiscussionReply;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Meeting;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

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
        Model::preventLazyLoading(! app()->isProduction());
        Paginator::useBootstrapFive();

        Relation::morphMap([
            'expense' => Expense::class,
            'user' => User::class,
            'category' => ExpenseCategory::class,
            'setting' => Setting::class,
            'meeting' => Meeting::class,
            'discussion' => Discussion::class,
            'reply' => DiscussionReply::class,
        ]);

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return url(route('admin.password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));
        });
    }
}
