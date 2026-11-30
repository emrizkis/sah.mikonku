<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\GuestRepositoryContract;
use App\Contracts\Repositories\InvitationRepositoryContract;
use App\Contracts\Repositories\RoleRepositoryContract;
use App\Contracts\Repositories\RsvpRepositoryContract;
use App\Contracts\Repositories\UserRepositoryContract;
use App\Contracts\Services\MediaStorageContract;
use App\Contracts\Services\RsvpExporterContract;
use App\Models\Invitation;
use App\Policies\InvitationPolicy;
use App\Repositories\EloquentGuestRepository;
use App\Repositories\EloquentInvitationRepository;
use App\Repositories\EloquentRoleRepository;
use App\Repositories\EloquentRsvpRepository;
use App\Repositories\EloquentUserRepository;
use App\Services\MediaStorageService;
use App\Services\RsvpXlsxExporter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InvitationRepositoryContract::class, EloquentInvitationRepository::class);
        $this->app->bind(RsvpRepositoryContract::class, EloquentRsvpRepository::class);
        $this->app->bind(GuestRepositoryContract::class, EloquentGuestRepository::class);
        $this->app->bind(RoleRepositoryContract::class, EloquentRoleRepository::class);
        $this->app->bind(UserRepositoryContract::class, EloquentUserRepository::class);
        $this->app->bind(RsvpExporterContract::class, RsvpXlsxExporter::class);

        $this->app->singleton(MediaStorageContract::class, function (): MediaStorageService {
            return new MediaStorageService(
                disk: (string) config('wedding.uploads.disk', 'public'),
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(Invitation::class, InvitationPolicy::class);
    }
}
