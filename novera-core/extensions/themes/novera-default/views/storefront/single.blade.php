@extends('novera-default::layouts.app')

@section('content')
    <article class="max-w-3xl mx-auto space-y-6">
        <nav aria-label="مسیر" class="text-xs text-stone-500 flex items-center gap-2">
            <a href="/" class="hover:text-teal-600">خانه</a>
            <span>/</span>
            <a href="/{{ $postType->slug }}" class="hover:text-teal-600">{{ $postType->plural_label }}</a>
            <span>/</span>
            <span class="text-stone-800 dark:text-stone-200">{{ $translation->title }}</span>
        </nav>

        <header class="space-y-3 border-b border-stone-200 dark:border-stone-800 pb-6">
            <h1 class="text-3xl sm:text-4xl font-bold leading-relaxed">{{ $translation->title }}</h1>
            @if($entry->published_at)
                <time datetime="{{ $entry->published_at->toIso8601String() }}" class="block text-sm text-stone-500">
                    انتشار: {{ $entry->published_at->format('Y-m-d') }}
                </time>
            @endif
            @if($translation->excerpt)
                <p class="text-base text-stone-600 dark:text-stone-400">{{ $translation->excerpt }}</p>
            @endif
        </header>

        <div class="prose dark:prose-invert max-w-none leading-relaxed">
            {!! \App\PageBuilder\Domain\ContentSanitizer::sanitizeHtml($translation->content_html ?? '') !!}
        </div>

        @if(! empty($translation->custom_fields_json))
            <section class="rounded-xl border border-stone-200 dark:border-stone-800 p-5 space-y-3">
                <h2 class="text-sm font-semibold text-stone-700 dark:text-stone-300">مشخصات تکمیلی</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    @foreach($translation->custom_fields_json as $key => $value)
                        <div>
                            <dt class="text-stone-500">{{ $key }}</dt>
                            <dd class="font-medium">{{ is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif
    </article>
@endsection
