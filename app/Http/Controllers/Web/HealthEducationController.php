<?php

namespace App\Http\Controllers\Web;

use App\Models\HealthEducationArticle;
use App\Http\Controllers\Controller;
use App\Http\Requests\HealthEducationRequest;
use App\Services\HealthEducationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HealthEducationController extends Controller
{
    private HealthEducationService $healthEducationService;

    public function __construct(HealthEducationService $service)
    {
        $this->healthEducationService = $service;

        parent::__construct($service);
    }

    public function articlesIndex(HealthEducationRequest $request): View
    {
        $this->authorize('viewAny', HealthEducationArticle::class);
        return view('health-education.index', [
            ...$this->healthEducationService->articleData(
                $request->validated()
            ),
            'categories' => $this->healthEducationService->categoryOptions(),
            'statuses' => $this->healthEducationService->statusOptions(),
        ]);
    }

    public function createArticle(): View
    {
        $this->authorize('create', HealthEducationArticle::class);
        return view('health-education.create', [
            'categories' => $this->healthEducationService->categoryOptions(),
        ]);
    }
    public function showArticle(string $roleSlug, string $article): View
{
    $this->authorize('view', HealthEducationArticle::class);
    return view('health-education.show', [
        'article' => $this->healthEducationService->findArticle((int) $article),
    ]);
}

public function editArticle(string $roleSlug, string $article): View
{
    $this->authorize('view', HealthEducationArticle::class);
    return view('health-education.edit', [
        'article' => $this->healthEducationService->findArticle((int) $article),
        'categories' => $this->healthEducationService->categoryOptions(),
    ]);
}


public function articleImage(
    string $roleSlug,
    string $article
): StreamedResponse {
    $this->authorize('view', HealthEducationArticle::class);
    $article = $this->healthEducationService->findArticle((int) $article);

    $media = $article->media->first();

    if (! $media || ! Storage::disk('private')->exists($media->url)) {
        abort(404);
    }

    $stream = Storage::disk('private')->readStream($media->url);

    abort_unless(is_resource($stream), 404);

    return response()->streamDownload(
        static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        },
        $media->original_filename,
        ['Cache-Control' => 'private, max-age=3600']
    );
}

    public function storeArticle(HealthEducationRequest $request): RedirectResponse
    {
        	$this->authorize('create', HealthEducationArticle::class);
        $data = $request->validated();

        $draftStatus = $this->healthEducationService
            ->statusOptions()
            ->firstWhere('key', 'draft');

        abort_unless($draftStatus, 500, 'Draft status is not configured.');

        $data['author_user_id'] = $request->user()->getKey();
        $data['status_value_id'] = $draftStatus->getKey();

        $this->healthEducationService->create($data);

        return redirect()
            ->route('role.health-education.index')
            ->with('success', 'Health education article created successfully.');
    }

    public function updateArticle(
    string $roleSlug,
    string $article,
    HealthEducationRequest $request
): RedirectResponse {
    $this->authorize('update', HealthEducationArticle::class);
    $this->healthEducationService->update(
        (int) $article,
        $request->validated()
    );

    return redirect()
        ->route('role.health-education.index')
        ->with('success', 'Health education article updated successfully.');
}

public function publishArticle(string $roleSlug, string $article): RedirectResponse
{
    $this->authorize('publish', HealthEducationArticle::class);
    $this->healthEducationService->updateArticleStatus(
        (int) $article,
        'published'
    );

    return redirect()
        ->route('role.health-education.index')
        ->with('success', 'Article published successfully.');
}

public function unpublishArticle(string $roleSlug, string $article): RedirectResponse
{
    $this->authorize('publish', HealthEducationArticle::class);
    $this->healthEducationService->updateArticleStatus(
        (int) $article,
        'draft'
    );

    return redirect()
        ->route('role.health-education.index')
        ->with('success', 'Article unpublished successfully.');
}

public function archiveArticle(string $roleSlug, string $article): RedirectResponse
{
    $this->authorize('archive', HealthEducationArticle::class);
    $this->healthEducationService->updateArticleStatus(
        (int) $article,
        'archived'
    );

    return redirect()
        ->route('role.health-education.index')
        ->with('success', 'Article archived successfully.');
}


}
