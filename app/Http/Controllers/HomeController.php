<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Route as TravelRoute;
use App\Models\Vehicle;

class HomeController extends Controller
{
    public function index()
    {
        return view('content.home', [
            'routes' => TravelRoute::where('active', true)->orderBy('name')->get(),
            'vehicles' => Vehicle::with(['vehicleType', 'facilities'])->where('status', 'available')->latest('id')->take(3)->get(),
            'promos' => Post::visible()->where('type', 'promo')->latest('id')->take(3)->get(),
            'articles' => Post::visible()->where('type', 'article')->latest('id')->take(3)->get(),
        ]);
    }

    public function posts(string $type)
    {
        return view('content.posts', [
            'title' => $type === 'promo' ? 'Promo' : 'Informasi & Artikel',
            'posts' => Post::visible()->where('type', $type === 'promo' ? 'promo' : 'article')->latest('id')->paginate(9),
        ]);
    }

    public function post(Post $post)
    {
        abort_unless(Post::visible()->whereKey($post->id)->exists(), 404);

        return view('content.post', compact('post'));
    }
}
