<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{

    public function store(Request $request, $articleId)
    {
        Article::whereKey($articleId)->where('published', true)->firstOrFail();

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:160'],
        ]);

        $comment = new Comment;
        $comment->article_id = $articleId;
        $comment->user_id = Auth::id();
        $comment->content = $validated['content'];
        $comment->save();

        return redirect()->route('articles.show', $articleId)->with('success', 'Comment added successfully!');
    }

}
