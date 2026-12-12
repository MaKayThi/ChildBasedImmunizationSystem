<?php

namespace App\Contracts;

use App\Models\HealthEducationArticle;
use Illuminate\Database\Eloquent\Collection;

interface HealthEducationInterface extends BaseInterface
{
    public function articleData(array $filters): array;

    public function findArticle(int $id): HealthEducationArticle;

    public function publishedArticles(int $limit = 3): Collection;
    
    public function findPublishedArticle(int $id): HealthEducationArticle;

    public function categoryOptions(): Collection;

    public function statusOptions(): Collection;
}