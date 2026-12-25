@extends('layouts.public')

@section('title', $child->full_name)

@section('content')
<div class="bg-slate-50 py-6 sm:py-8">
    <div class="mx-auto w-full max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
        <div class="print:hidden">
            <a href="{{ route('parent.children.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-sky-700 hover:text-sky-900">
                <x-icon name="arrow-left" class="h-4 w-4" /> Back to My Children
            </a>
        </div>

        <x-vaccination-card :child="$child" />
    </div>
</div>
@endsection
