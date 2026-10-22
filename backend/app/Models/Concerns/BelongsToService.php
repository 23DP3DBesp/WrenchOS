<?php

namespace App\Models\Concerns;

use App\Models\Client;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToService
{
    protected static function bootBelongsToService(): void
    {
        static::addGlobalScope('service', function (Builder $builder): void {
            $serviceId = request()->attributes->get('service_id');
            if ($serviceId === null && auth()->user()?->client_id !== null) {
                return;
            }

            if ($serviceId === null) {
                $defaultService = Service::defaultForLegacyWorkspaceOrNull();
                if ($defaultService === null) {
                    $builder->whereRaw('1 = 0');

                    return;
                }
                $serviceId = $defaultService->id;
            }
            $builder->where($builder->getModel()->qualifyColumn('service_id'), $serviceId);
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('service_id') !== null) {
                return;
            }

            $serviceId = request()->attributes->get('service_id');
            if ($serviceId !== null) {
                $model->setAttribute('service_id', $serviceId);

                return;
            }

            if ($model instanceof Client) {
                // Driver accounts are platform-wide and do not need to choose a workshop.
                $services = Service::query()->orderBy('id')->limit(2)->get(['id']);
                $model->setAttribute('service_id', $services->count() === 1 ? $services->first()->id : null);

                return;
            }

            $defaultService = Service::defaultForLegacyWorkspaceOrNull();
            if ($defaultService !== null) {
                $model->setAttribute('service_id', $defaultService->id);

                return;
            }

            throw new \LogicException('An active service must be selected before creating this record.');
        });
    }

    public function scopeForService(Builder $query, int $serviceId): Builder
    {
        return $query->where($query->getModel()->qualifyColumn('service_id'), $serviceId);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
