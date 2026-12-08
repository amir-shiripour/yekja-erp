@extends('themes.yekja-website.layout')

@section('title', 'وبلاگ یکجا | آموزش فروش آنلاین، نوبت‌دهی و رشد کسب‌وکار')

@section('meta')
  <meta name="description" content="مقالات کاربردی درباره ساخت سایت و فروشگاه اینترنتی، افزایش فروش اینستاگرامی، کاهش کنسلی نوبت‌ها، بیعانه امن و باشگاه مشتریان." />
  <link rel="canonical" href="https://yekja.app/blog" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="وبلاگ یکجا | آموزش فروش آنلاین، نوبت‌دهی و رشد کسب‌وکار" />
  <meta property="og:description" content="مقالات کاربردی درباره جذب مشتری، کاهش کنسلی نوبت‌ها، فروش آنلاین و مدیریت مالی کسب‌وکارها." />
  <meta property="og:url" content="https://yekja.app/blog" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      { "@type": "Blog", "name": "وبلاگ یکجا", "url": "https://yekja.app/blog", "inLanguage": "fa-IR" },
      { "@type": "BreadcrumbList", "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
        { "@type": "ListItem", "position": 2, "name": "وبلاگ", "item": "https://yekja.app/blog" }
      ]}
    ]
  }
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/pages.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
@endpush

@section('content')
  <section class="page-hero">
    <div class="container page-hero-inner">
      <span class="eyebrow">وبلاگ یکجا</span>
      <h1>نکات عملی برای رشد و نظم کسب‌وکار</h1>
      <p>تجربه‌ها، آموزش‌ها و راهکارهای کاربردی برای صاحبان سالن‌ها، کلینیک‌ها، فروشگاه‌ها و کسب‌وکارهای خدماتی.</p>
    </div>
  </section>

  <section class="page-band">
    <div class="container">
      <h2 class="section-h2" style="margin-bottom:22px;">آخرین مقالات آموزشی یکجا</h2>
      <div class="cards-grid-3">
        @forelse($posts as $post)
        <article class="yk-card">
          <div class="blog-meta">@if($post->category)<span class="blog-tag">{{ $post->category->name }}</span>@endif<span class="num">{{ $post->reading_time ?? 5 }} دقیقه مطالعه</span></div>
          <h3><a href="{{ $post->url }}" style="color:inherit;">{{ $post->title }}</a></h3>
          <p>{{ $post->excerpt }}</p>
        </article>
        @empty
        <article class="yk-card">
          <p>هنوز مقاله‌ای منتشر نشده است.</p>
        </article>
        @endforelse
      </div>
      @if($posts->hasPages())
      <div style="display:flex;justify-content:center;gap:10px;margin-top:28px;">
        @if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" class="btn btn-ghost btn-sm">صفحه قبل</a>@endif
        @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" class="btn btn-ghost btn-sm">صفحه بعد</a>@endif
      </div>
      @endif
    </div>
  </section>

  
@endsection
