<?php

namespace App\Repositories;

use App\Contracts\HealthEducationInterface;
use App\Models\HealthEducationArticle;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;

class HealthEducationRepository extends BaseRepository implements HealthEducationInterface
{
    public function __construct()
    {
        parent::__construct('HealthEducationArticle');
    }

    public function articleData(array $filters): array
    {
        $query = HealthEducationArticle::query()
            ->with($this->getEagerLoads())
            ->orderByDesc('created_at');

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category_value_id'])) {
            $query->where(
                'category_value_id',
                $filters['category_value_id']
            );
        }

        if (!empty($filters['status_value_id'])) {
            $query->where(
                'status_value_id',
                $filters['status_value_id']
            );
        }

        return [
            'articles' => $query->paginate(10)->withQueryString(),
            'filters' => [
                'search' => $search,
                'category_value_id' => $filters['category_value_id'] ?? '',
                'status_value_id' => $filters['status_value_id'] ?? '',
            ],
        ];
    }
    
     public function findArticle(int $id): HealthEducationArticle
        {
            return HealthEducationArticle::query()
            ->with($this->getEagerLoads())
            ->findOrFail($id);
        }

    public function categoryOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', function ($query): void {
                $query->where('key', 'health-education-category');
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function publishedArticles(int $limit = 3): Collection
    {
        return HealthEducationArticle::query()
            ->with($this->getEagerLoads())
            ->whereHas('status', function ($query): void {
             $query->where('key', 'published');
            })
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function findPublishedArticle(int $id): HealthEducationArticle
    {
        return HealthEducationArticle::query()
            ->with($this->getEagerLoads())
            ->whereHas('status', function ($query): void {
            $query->where('key', 'published');
            })
            ->whereNotNull('published_at')
            ->findOrFail($id);
    }

    public function statusOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', function ($query): void {
                $query->where('key', 'status');
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
