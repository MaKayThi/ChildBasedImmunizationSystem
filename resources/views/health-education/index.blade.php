
@extends('layouts.app')

@section('title', 'Health Education')
@section('description', 'Manage health education articles and publication status.')

@section('content')
<section aria-labelledby="health-education-heading">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">
                Administration / Content Management
            </p>
            <h2 id="health-education-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Health Education
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Create and manage health education articles for the community.
            </p>
        </div>

        <a href="{{ route('role.health-education.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Create Article
        </a>
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="article-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 id="article-list-heading" class="text-base font-semibold text-slate-900">
                    Health Education Articles
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Browse and manage published and unpublished content.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('role.health-education.index') }}"
                  class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">

                <label>
                    <span class="sr-only">Filter by category</span>
                    <select name="category_value_id"
                            class="input-control min-w-40"
                            onchange="this.form.submit()">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) $filters['category_value_id'] === (string) $category->id)>
                                {{ $category->label }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="sr-only">Filter by status</span>
                    <select name="status_value_id"
                            class="input-control min-w-36"
                            onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}"
                                @selected((string) $filters['status_value_id'] === (string) $status->id)>
                                {{ $status->label }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="relative min-w-0 sm:w-52">
                    <span class="sr-only">Search articles</span>
                    <x-icon name="search"
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Search articles..."
                           class="input-control !pl-9">
                </label>

                <button type="submit" class="btn-secondary">Search</button>
            </form>
        </div>

        @if ($articles->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Article</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Category</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Author</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Created</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($articles as $article)
                            @php
                                $statusKey = $article->status?->key;
                            @endphp

                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="max-w-xs px-5 py-4 sm:px-6">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $article->title }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Article #{{ $article->getKey() }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $article->category?->label ?? 'Uncategorized' }}
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $article->author?->full_name ?? 'Unknown' }}
                                </td>

                                <td class="px-5 py-4">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                                        'bg-slate-100 text-slate-700' => $statusKey === 'draft',
                                        'bg-emerald-50 text-emerald-700' => $statusKey === 'published',
                                        'bg-rose-50 text-rose-700' => $statusKey === 'archived',
                                        'bg-sky-50 text-sky-700' => ! in_array($statusKey, ['draft', 'published', 'archived'], true),
                                    ])>
                                        {{ $article->status?->label ?? 'Unknown' }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                    {{ $article->created_at?->format('d M Y') ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <div class="flex justify-end gap-2">
    {{-- View --}}
    <a href="{{ route('role.health-education.show', $article->getKey()) }}"
       class="btn-secondary !px-3 !py-2"
       aria-label="View article">
        <x-icon name="eye" class="h-4 w-4" />
    </a>

    {{-- Edit --}}
    <a href="{{ route('role.health-education.edit', $article->getKey()) }}"
       class="btn-secondary !px-3 !py-2"
       aria-label="Edit article">
        <x-icon name="pencil" class="h-4 w-4" />
    </a>

    {{-- Publish --}}
    @if ($statusKey === 'draft')
        <form method="POST"
              action="{{ route('role.health-education.publish', $article->getKey()) }}">
            @csrf
            <button type="submit" class="btn-primary !px-3 !py-2">
                Publish
            </button>
        </form>
    @endif

    {{-- Unpublish --}}
    @if ($statusKey === 'published')
        <form method="POST"
              action="{{ route('role.health-education.unpublish', $article->getKey()) }}">
            @csrf
            <button type="submit" class="btn-secondary !px-3 !py-2">
                Unpublish
            </button>
        </form>
    @endif

    {{-- Archive --}}
    @if (in_array($statusKey, ['draft', 'published'], true))
        <form method="POST"
              action="{{ route('role.health-education.archive', $article->getKey()) }}">
            @csrf
            <button type="submit" class="btn-secondary !px-3 !py-2">
                Archive
            </button>
        </form>
    @endif
</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">
                    Showing {{ $articles->firstItem() }}–{{ $articles->lastItem() }}
                    of {{ number_format($articles->total()) }} articles
                </p>

                {{ $articles->links() }}
            </div>
        @else
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700">
                    <x-icon name="book-open" class="h-6 w-6" />
                </span>

                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                    No health education articles found
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Try another search or filter, or create your first article.
                </p>
            </div>
        @endif
    </section>

    <footer class="mt-5 text-xs text-slate-400">
        {{ config('app.name', 'CBIMS') }} · Child Immunization Management System
    </footer>
</section>
@endsection
