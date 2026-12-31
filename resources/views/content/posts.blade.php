@extends('layouts.customer')
@section('title', $title.' - Javatekno')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 lg:px-8"><h1 class="text-3xl font-semibold">{{ $title }}</h1>@include('content.cards', ['empty' => 'Belum ada konten.'])<div class="mt-6">{{ $posts->links() }}</div></section>
@endsection
