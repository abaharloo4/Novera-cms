@extends('novera-default::layouts.app')

@section('content')
    <section class="space-y-8">
        <header class="border-b border-stone-200 dark:border-stone-800 pb-6">
            <h1 class="text-3xl font-bold leading-relaxed">{{ $heading }}</h1>
            @if(! empty($subheading))
                <p class="mt-2 text-stone-600 dark:text-stone-400">{{ $subheading }}</p>
            @endif
        </header>

        @if($items->isEmpty())
            <div class="rounded-xl border border-stone-200 dark:border-stone-800 p-8 text-center text-stone-500">
                هنوز محتوایی در این بخش منتشر نشده است.
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($items as $item)
                    <article class="rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900 p-6 flex flex-col justify-between gap-4 hover:border-teal-500 transition-colors">
                        <div class="space-y-2">
                            <div class="text-xs text-stone-500">
                                {{ $item['published_at'] ?? '' }}
                            </div>
                            <h2 class="text-lg font-semibold leading-relaxed">
                                <a href="{{ $item['url'] }}" class="hover:text-teal-600 transition-colors">
                                    {{ $item['title'] }}
                                </a>
                            </h2>
                            @if(! empty($item['excerpt']))
                                <p class="text-sm text-stone-600 dark:text-stone-400 line-clamp-3">
                                    {{ $item['excerpt'] }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ $item['url'] }}" class="text-sm font-medium text-teal-700 dark:text-teal-400 hover:underline">
                            ادامه مطلب ←
                        </a>
                    </article>
                @endforeach
            </div>

            @if($paginator !== null)
                <div class="pt-4">
                    {{ $paginator->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
