@extends('novera-default::layouts.app')

@section('content')
    <section class="max-w-3xl mx-auto space-y-6">
        <header class="space-y-4">
            <h1 class="text-3xl font-bold">جستجو در سایت</h1>
            <form action="/search" method="get" class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    placeholder="عبارت مورد نظر را بنویسید..."
                    class="flex-1 rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                <button type="submit" class="rounded-lg bg-teal-700 text-white px-5 py-2.5 text-sm font-medium hover:bg-teal-800 transition-colors">
                    جستجو
                </button>
            </form>
        </header>

        @if($query !== '')
            <div class="text-sm text-stone-500">
                نتایج برای «{{ $query }}»: {{ count($results) }} مورد
            </div>

            @if(empty($results))
                <div class="rounded-xl border border-stone-200 dark:border-stone-800 p-8 text-center text-stone-500">
                    موردی مطابق جستجوی شما یافت نشد.
                </div>
            @else
                <ul class="space-y-4">
                    @foreach($results as $item)
                        <li class="rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900 p-5">
                            <a href="{{ $item['url'] ?? '#' }}" class="text-lg font-semibold text-teal-700 dark:text-teal-400 hover:underline">
                                {{ $item['title'] ?? '' }}
                            </a>
                            <div class="text-xs text-stone-500 mt-1">{{ $item['document_type'] ?? '' }} — {{ $item['url'] ?? '' }}</div>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>
@endsection
