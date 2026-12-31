<div class="mt-5 grid gap-5 md:grid-cols-3">
    @forelse ($posts as $post)
        <a href="{{ route('post.show', $post) }}" class="surface block overflow-hidden rounded-2xl">
            @if ($post->imageUrl())<img src="{{ $post->imageUrl() }}" alt="" class="h-40 w-full object-cover" loading="lazy">@endif
            <div class="p-5">
                <h3 class="font-semibold">{{ $post->title }}</h3>
                <p class="mt-2 text-sm text-[#5A6475]">{{ \Illuminate\Support\Str::limit($post->body, 100) }}</p>
                @if ($post->ends_at)<p class="mt-2 text-xs text-[#1257E3]">Berlaku sampai {{ $post->ends_at->format('d/m/Y') }}</p>@endif
            </div>
        </a>
    @empty
        <p class="text-sm text-[#5A6475]">{{ $empty }}</p>
    @endforelse
</div>
