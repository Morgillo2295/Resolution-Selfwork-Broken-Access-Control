<?php 

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use App\Services\HtmlFilterService;
use Illuminate\Support\Facades\Auth;

class ArticleController extends Controller
{
    public function index(Request $request, HtmlFilterService $htmlFilterService)
    {
        $articles = Article::latest()->where('published', true)->take(6)->get();
        $articles = $htmlFilterService->filterHtmlCollectionByField($articles, 'content');
        if ($request->wantsJson()) {
            return response()->json($articles);
        }
        
        return view('articles.index', compact('articles'));
    }

    public function search(Request $request, HtmlFilterService $htmlFilterService)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = $validated['search'] ?? null;

        $articles = Article::query()
            ->where('published', true)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        $articles = $htmlFilterService->filterHtmlCollectionByField($articles, 'content');

        return view('articles.index', compact('articles'));
    }
    
    public function show(Article $article, Request $request, HtmlFilterService $htmlFilterService)
    {
        if (! $article->published) {
            $user = Auth::user();
            if (! $user || (! $user->isAdmin() && $user->id !== $article->user_id)) {
                abort(404);
            }
        }

        $article->content = $htmlFilterService->filterHtml($article->content);
        if ($request->wantsJson()) {
            return response()->json($article);
        }
        
        return view('articles.show', compact('article'));
    }

    // SECURE
    // public function show(Article $article, Request $request,HtmlFilterService $htmlFilterService)
    // {
    //     $article->content = $htmlFilterService->filterHtml($article->content);
    //     if ($request->wantsJson()) {
    //         return response()->json($article);
    //     }
        
    //     return view('articles.show', compact('article'));
    // }
    
    public function create()
    {
        return view('articles.create');
    }
    
    public function store(Request $request, HtmlFilterService $htmlFilterService)
    {
        $articleData = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        $articleData['content'] = $htmlFilterService->filterHtml($articleData['content']);
        $articleData['user_id'] = Auth::id();

        $article = Article::create($articleData);
        
        if ($request->wantsJson()) {
            return response()->json($article, 201);
        }
        
        return redirect()->route('articles.index');
    }

    public function edit(Article $article)
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && $user->id !== $article->user_id)) {
            abort(403);
        }

        return view('articles.edit',compact('article'));
    }

    public function update(Request $request, Article $article, HtmlFilterService $htmlFilterService)
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && $user->id !== $article->user_id)) {
            abort(403);
        }

        $articleData = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        $articleData['content'] = $htmlFilterService->filterHtml($articleData['content']);

        $article->update($articleData);
        
        if ($request->wantsJson()) {
            return response()->json($article, 200);
        }
        
        return redirect()->route('articles.show', $article);
    }
    
    public function destroy(Article $article, Request $request)
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && $user->id !== $article->user_id)) {
            abort(403);
        }
        
        $article->delete();
        
        if ($request->wantsJson()) {
            return response()->json(null, 204);
        }
        
        return redirect()->route('articles.index')->with('message','Article deleted successfully');
    }
}
