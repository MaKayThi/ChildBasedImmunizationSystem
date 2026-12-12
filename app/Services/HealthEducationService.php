<?php

namespace App\Services;

use App\Contracts\HealthEducationInterface;
use Illuminate\Database\Eloquent\Collection;

class HealthEducationService extends Common
{
    private HealthEducationInterface $healthEducationRepository;

    public function __construct(HealthEducationInterface $repository)
    {
        parent::__construct($repository);

        $this->healthEducationRepository = $repository;
    }

    public function articleData(array $filters): array
    {
        return $this->healthEducationRepository->articleData($filters);
    }
    public function findArticle(int $id)
    {

    return $this->healthEducationRepository->findArticle($id);

    }
    public function publishedArticles(int $limit = 3): Collection
    {
        return $this->healthEducationRepository->publishedArticles($limit);
    }
    public function findPublishedArticle(int $id)
    {
        return $this->healthEducationRepository->findPublishedArticle($id);
    }   

    public function categoryOptions(): Collection
    {
        return $this->healthEducationRepository->categoryOptions();
    }

    public function statusOptions(): Collection
    {
        return $this->healthEducationRepository->statusOptions();
    }
    
    public function updateArticleStatus(int $id, string $statusKey): void
{
    $status = $this->statusOptions()->firstWhere('key', $statusKey);

    abort_unless($status, 500, 'Article status is not configured.');

    $data = [
        'status_value_id' => $status->getKey(),
    ];

    if ($statusKey === 'published') {
        $data['published_at'] = now();
    }

    if ($statusKey === 'draft') {
        $data['published_at'] = null;
    }

    $this->update($id, $data);
}
}
