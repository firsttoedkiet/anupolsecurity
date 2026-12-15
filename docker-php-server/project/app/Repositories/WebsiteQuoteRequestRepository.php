<?php

namespace App\Repositories;

use App\Models\WebsiteQuoteRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class WebsiteQuoteRequestRepository
{
    public function paginateLatest(int $perPage = 25): LengthAwarePaginator
    {
        return WebsiteQuoteRequest::query()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function listLatest(): Collection
    {
        return WebsiteQuoteRequest::query()
            ->orderByDesc('id')
            ->get();
    }

    public function findOrFail(int $id): WebsiteQuoteRequest
    {
        return WebsiteQuoteRequest::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): WebsiteQuoteRequest
    {
        return WebsiteQuoteRequest::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WebsiteQuoteRequest $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(WebsiteQuoteRequest $model): ?bool
    {
        return $model->delete();
    }
}
