<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Article;

class AdminController extends Controller
{
    public function dashboard()
	{
		return view("admin.dashboard");
	}

    public function articles()
    {
        $articles = Article::latest()->get();
        return view('admin.articles', compact('articles'));
    }

    public function users()
    {
        $users = User::all();
        return view('admin.users', compact('users'));
    }
    
    public function toggleArticleStatus(Article $article)
    {
        $article->published = !$article->published;
        $article->save();
        return back();
    }

	public function toggleUsersAdmin(User $user)
	{
        $user->is_admin = !$user->is_admin;
        $user->save();
        return back();
	}
}
