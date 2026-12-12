
@extends('layouts.public')

@section('title', $article->title)

@section('content')
<section class="bg-slate-50 py-12 sm:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        {{-- Back to Home --}}
        <a
            href="{{ route('home') }}#health-education"
            class="inline-flex items-center gap-2 text-sm font-semibold text-sky-700 hover:text-sky-900"
        >
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Health Education
        </a>

        <article class="mt-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

            {{-- Article Image --}}
            @if ($article->media->isNotEmpty())
                <img
                    src="{{ route('health-education.image', $article->getKey()) }}"
                    alt="{{ $article->title }}"
                    class="max-h-[460px] w-full object-cover"
                >
            @endif

            <div class="p-6 sm:p-10">

                {{-- Category --}}
                <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
                    {{ $article->category?->label ?? 'Health Education' }}
                </span>

                {{-- Title --}}
                <h1 class="mt-5 text-2xl font-extrabold leading-tight text-[#173d68] sm:text-4xl">
                    {{ $article->title }}
                </h1>

                {{-- Published Date --}}
                @if ($article->published_at)
                    <p class="mt-4 text-sm text-slate-500">
                        Published {{ $article->published_at->format('F j, Y') }}
                    </p>
                @endif

                <div class="my-8 border-t border-slate-100"></div>

                {{-- Article Content --}}
                <div class="whitespace-pre-line text-base leading-8 text-slate-700">
                    {{ $article->body }}
                </div>

            </div>
        </article>

        {{-- Back to Home --}}
        <div class="mt-8 text-center">
            <a
                href="{{ route('home') }}#health-education"
                class="inline-flex items-center gap-2 rounded-full bg-sky-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-sky-800"
            >
                Back to Health Education
            </a>
        </div>

    </div>
</section>
@endsection
