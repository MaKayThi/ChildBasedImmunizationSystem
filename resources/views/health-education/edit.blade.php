
@extends('layouts.app')

@section('title', 'Edit Health Education Article')
@section('description', 'Update a health education article.')

@section('content')
<section aria-labelledby="edit-article-heading">
    <div class="mb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">
            Administration / Health Education
        </p>

        <h2 id="edit-article-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
            Edit Article
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Update the article information and content.
        </p>
    </div>

    <div class="surface-card mx-auto max-w-4xl p-5 sm:p-7">
        <form method="POST"
              action="{{ route('role.health-education.update', $article->getKey()) }}"
              enctype="multipart/form-data"
              class="space-y-6">

            @csrf
            @method('PUT')

            <div>
                <label for="title" class="mb-2 block text-sm font-medium text-slate-700">
                    Article Title <span class="text-rose-500">*</span>
                </label>

                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $article->title) }}"
                       maxlength="255"
                       required
                       class="input-control">

                @error('title')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category_value_id" class="mb-2 block text-sm font-medium text-slate-700">
                    Article Category <span class="text-rose-500">*</span>
                </label>

                <select id="category_value_id"
                        name="category_value_id"
                        required
                        class="input-control">

                    <option value="">Select a category</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected((string) old('category_value_id', $article->category_value_id) === (string) $category->id)>
                            {{ $category->label }}
                        </option>
                    @endforeach
                </select>

                @error('category_value_id')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="body" class="mb-2 block text-sm font-medium text-slate-700">
                    Article Content
                </label>

                <textarea id="body"
                          name="body"
                          rows="10"
                          class="input-control min-h-56 resize-y">{{ old('body', $article->body) }}</textarea>

                @error('body')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="image" class="mb-2 block text-sm font-medium text-slate-700">
                    Replace Article Image
                </label>

                <input type="file"
                       id="image"
                       name="image"
                       accept=".jpg,.jpeg,.png,.webp"
                       class="input-control">

                <p class="mt-1 text-xs text-slate-500">
                    Accepted formats: JPG, JPEG, PNG, WEBP. Maximum size: 2 MB.
                    Leave empty to keep the current image.
                </p>

                @error('image')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('role.health-education.index') }}"
                   class="btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn-primary">
                    <x-icon name="save" class="h-4 w-4" />
                    Update Article
                </button>
            </div>
        </form>
    </div>
</section>
@endsection