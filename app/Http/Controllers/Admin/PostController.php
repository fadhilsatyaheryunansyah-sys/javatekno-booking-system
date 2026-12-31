<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->is_super_admin, 403);

        return view('content.admin', [
            'posts' => Post::latest('id')->get(),
            'editing' => $request->query('edit') ? Post::findOrFail($request->query('edit')) : null,
        ]);
    }

    public function save(Request $request, ?Post $post = null)
    {
        abort_unless($request->user()->is_super_admin, 403);
        $data = $request->validate([
            'type' => ['required', 'in:promo,article'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        unset($data['image']);
        $data['active'] = $request->boolean('active');
        $post ??= new Post;
        if ($request->hasFile('image')) {
            if ($post->image_path) {
                Storage::disk('public')->delete($post->image_path);
            }
            $data['image_path'] = $request->file('image')->store('posts', 'public');
        }
        $post->fill($data)->save();

        return redirect()->route('admin.posts.index')->with('status', 'Konten disimpan.');
    }

    public function destroy(Request $request, Post $post)
    {
        abort_unless($request->user()->is_super_admin, 403);
        if ($post->image_path) {
            Storage::disk('public')->delete($post->image_path);
        }
        $post->delete();

        return back()->with('status', 'Konten dihapus.');
    }
}
