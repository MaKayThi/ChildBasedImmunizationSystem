
@extends('layouts.app')

@section('title', 'View Health Education Article')
@section('description', 'View health education article details.')

@section('content')
<section aria-labelledby="show-article-heading">
    <div class="mb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">
            Administration / Health Education
        </p>

        <h2 id="show-article-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
            Article Details
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            View the health education article information.
        </p>
    </div>

    <div class="surface-card mx-auto max-w-4xl p-5 sm:p-7 space-y-6">
        <div>
            <p class="text-sm font-medium text-slate-500">Article Title</p>
            <h3 class="mt-1 text-xl font-semibold text-slate-900">
                {{ $article->title }}
            </h3>
        </div>
                @if ($article->media->isNotEmpty())
            <div>
                <img
                    src="{{ route('role.health-education.image', $article->getKey()) }}"
                    alt="{{ $article->title }}"
                    class="max-h-96 w-full rounded-xl object-contain bg-slate-50"
                >
            </div>
        @endif

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <p class="text-sm font-medium text-slate-500">Category</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $article->category?->label ?? 'Uncategorized' }}
                </p>
            </div>

            <div>
                <p class="text-sm font-medium text-slate-500">Status</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $article->status?->label ?? 'Unknown' }}
                </p>
            </div>

            <div>
                <p class="text-sm font-medium text-slate-500">Author</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $article->author?->full_name ?? 'Unknown' }}
                </p>
            </div>
        </div>

        <div>
            <p class="text-sm font-medium text-slate-500">Created Date</p>
            <p class="mt-1 text-sm text-slate-800">
                {{ $article->created_at?->format('d M Y, h:i A') ?? 'Not available' }}
            </p>
        </div>

        <div class="border-t border-slate-100 pt-5">
            <h4 class="text-sm font-semibold text-slate-700">
                Article Content
            </h4>

            <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-700">
                {{ $article->body ?: 'No article content provided.' }}
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.health-education.index') }}"
               class="btn-secondary">
                Back to Articles
            </a>

            <a href="{{ route('role.health-education.edit', $article->getKey()) }}"
               class="btn-primary">
                <x-icon name="edit" class="h-4 w-4" />
                Edit Article
            </a>
        </div>
    </div>
</section>
@endsection
