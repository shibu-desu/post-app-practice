<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function show(Post $post)
    {
        $post->load(['user', 'category', 'replies.user']);

        return view('posts.show', compact('post'));
    }

    // 全投稿を新着順で取得してタイムラインを表示する
    public function index()
    {
        $posts = Post::with(['user', 'category', 'likes'])->latest()->get();

        return view('posts.index', compact('posts'));
    }

    public function edit(Post $post)
    {
        $this->authorize('update', $post);

        $categories = Category::orderBy('id')->get();

        return view('posts.edit', compact('post', 'categories'));
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:140',
            'category_id' => 'required|exists:categories,id',
        ], [
            'content.max' => '本文は140字以内で入力してください。',
        ]);

        $post->update($validated);

        return redirect()->route('posts.index');
    }

    // 投稿を削除して認可チェック後にタイムラインへリダイレクトする
    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $post->delete();

        return redirect()->route('posts.index');
    }
}
