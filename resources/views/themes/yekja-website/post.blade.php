@extends('themes.yekja-website.layout')

{{-- the template has no single-article design: built from the terms/guide page structure (page-hero + prose-card) --}}
@section('title', $post->title . ' | وبلاگ یکجا')

@section('meta')
  <meta name="description" content="{{ $post->excerpt }}" />
  <link rel="canonical" href="{{ $post->url }}" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="article" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="{{ $post->title }}" />
  <meta property="og:description" content="{{ $post->excerpt }}" />
  <meta property="og:url" content="{{ $post->url }}" />
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/pages.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
@endpush

@section('content')
  <main>
    <section class="page-hero">
      <div class="container page-hero-inner">
        <span class="eyebrow num">
          @if($post->category)<a href="{{ $post->category->url }}" style="color:inherit;">{{ $post->category->name }}</a> • @endif
          {{ $post->published_at?->format('Y-m-d') ?? $post->created_at->format('Y-m-d') }} • {{ $post->reading_time ?? 5 }} دقیقه مطالعه
        </span>
        <h1>{{ $post->title }}</h1>
        @if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
      </div>
    </section>

    <section class="page-band">
      <div class="container">
        <div class="prose-card">
          @if($post->cover_image)
            <img src="{{ asset('storage/' . $post->cover_image) }}" alt="{{ $post->title }}" style="width:100%;height:auto;border-radius:16px;" />
          @endif

          <div>{!! $post->body_html !!}</div>

          @if(!empty($post->gallery))
            <div class="cards-grid-3">
              @foreach($post->gallery as $img)
                <img src="{{ asset('storage/' . $img) }}" alt="" loading="lazy" style="width:100%;height:auto;border-radius:12px;" />
              @endforeach
            </div>
          @endif

          @if($post->tags->isNotEmpty())
            <div class="blog-meta">
              @foreach($post->tags as $tag)<a href="{{ $tag->url }}" class="blog-tag">#{{ $tag->name }}</a>@endforeach
            </div>
          @endif
        </div>

        @if($post->allow_comments && \Modules\ContentForge\Entities\ContentSetting::getValue('general.enable_comments', 'true') === 'true')
          <div class="prose-card" style="margin-top:22px;">
            @livewire('contentforge::web.comment-form', ['post' => $post])
            @livewire('contentforge::web.comment-list', ['post' => $post])
          </div>
        @endif
      </div>
    </section>
  </main>
@endsection
