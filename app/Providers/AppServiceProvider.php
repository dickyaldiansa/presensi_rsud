<?php

namespace App\Providers;

use App\Models\AttendanceCorrection;
use App\Models\FacePhotoRequest;
use App\Models\InstitutionSetting;
use App\Models\LeaveRequest;
use App\Models\LkhReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Carbon::setLocale('id');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('login')).'|'.$request->ip()),
        ]);

        View::composer('*', function ($view) {
            $view->with('institution', InstitutionSetting::current());
        });

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $unreadMessageCount = $user ? $user->receivedMessages()->whereNull('read_at')->count() : 0;
            $pendingFaceCount = $user?->is_admin ? FacePhotoRequest::where('status', 'pending')->count() : 0;
            $pendingCorrectionCount = $user?->is_admin ? AttendanceCorrection::where('status', 'pending')->count() : 0;
            $pendingLeaveCount = $user?->is_admin ? LeaveRequest::where('status', 'pending')->where('type', 'leave')->count() : 0;
            $pendingPermissionCount = $user?->is_admin ? LeaveRequest::where('status', 'pending')->where('type', 'permission')->count() : 0;
            $pendingRegistrationCount = $user?->is_admin ? User::where('is_admin', false)->where('account_status', 'pending')->count() : 0;
            $pendingLkhCount = $user?->is_admin ? LkhReport::where('status', 'pending')->count() : 0;
            $view->with(compact('unreadMessageCount', 'pendingFaceCount', 'pendingCorrectionCount', 'pendingLeaveCount', 'pendingPermissionCount', 'pendingRegistrationCount', 'pendingLkhCount'));
        });
    }
}
