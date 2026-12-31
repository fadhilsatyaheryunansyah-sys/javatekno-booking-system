@extends('layouts.customer')
@section('title', $post->title.' - Javatekno')
@section('content')
<article class="mx-auto max-w-3xl px-4 py-10">
    @if ($post->imageUrl())<img src="{{ $post->imageUrl() }}" alt="" class="mb-6 w-full rounded-2xl">@endif
    <h1 class="text-3xl font-semibold">{{ $post->title }}</h1>
    @if ($post->ends_at)<p class="mt-2 text-sm text-[#1257E3]">Berlaku sampai {{ $post->ends_at->format('d/m/Y') }}</p>@endif
    <p class="mt-5 whitespace-pre-line">{{ $post->body }}</p>
    @if ($post->terms)<h2 class="mt-6 font-semibold">Ketentuan</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $post->terms }}</p>@endif
</article>
@endsection
