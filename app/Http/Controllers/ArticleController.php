<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\HtmlFilterService;
use Illuminate\Support\Facades\Auth;

class ArticleController extends Controller
{
    public function index(Request $request, HtmlFilterService $htmlFilterService)
    {
        // UNSECURE
        $articles = Article::latest()->where('published', true)->take(6)->get();

        // SECURE
        // $articles = $htmlFilterService->filterHtmlCollectionByField($articles, 'content');
        if ($request->wantsJson()) {
            return response()->json($articles);
        }

        return view('articles.index', compact('articles'));
    }

    public function search(Request $request)
    {
    // UNSECURE
    // $articles = Article::whereRaw("title like '%{$request->search}%'")->get();

    // SECURE
        $validatedData = $request->validate([
            'search' => 'required|string|max:255',
        ]);

        $articles = Article::where('title', 'LIKE', "%{$validatedData['search']}%")
                        ->orWhere('content', 'LIKE', "%{$validatedData['search']}%")
                        ->get();

         return view('articles.index', compact('articles'));
    }

    // UNSECURE
    public function show(Article $article, Request $request)
    {
        if ($request->wantsJson()) {
            return response()->json($article);
        }

        return view('articles.show', compact('article'));
    }

    // SECURE
    // public function show(Article $article, Request $request, HtmlFilterService $htmlFilterService)
    // {
    //     $article->content = $htmlFilterService->filterHtml($article->content);
    //     if ($request->wantsJson()) {
    //         return response()->json($article);
    //     }
    //
    //     return view('articles.show', compact('article'));
    // }

    public function create()
    {
        return view('articles.create');
    }

    public function store(Request $request/*, HtmlFilterService $htmlFilterService*/)
    {
        // UNSECURE
        $articleData = $request->all();

        // SECURE
        // $articleData['content'] = $htmlFilterService->filterHtml($articleData['content']);

        // SECURE: forza sempre l'autore sull'utente autenticato
        $articleData['user_id'] = Auth::id();

        $article = Article::create($articleData);

        if ($request->wantsJson()) {
            return response()->json($article, 201);
        }

        return redirect()->route('articles.index');
    }

    public function edit(Article $article)
    {
        // SECURE
        if (Auth::id() !== $article->user_id && !Auth::user()->isAdmin()) {
            return redirect()->route('articles.show', $article)->with('message', 'Not authorized');
        }

        return view('articles.edit', compact('article'));
    }

    public function update(Request $request, Article $article/*, HtmlFilterService $htmlFilterService*/)
    {
        // SECURE
        if (Auth::id() !== $article->user_id && !Auth::user()->isAdmin()) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Not authorized'], 403);
            }

            return redirect()->route('articles.show', $article)->with('message', 'Not authorized');
        }

        // UNSECURE (con protezione su user_id per evitare cambio autore)
        $articleData = $request->except('user_id');

        // SECURE
        // $articleData['content'] = $htmlFilterService->filterHtml($articleData['content']);

        $article->update($articleData);

        if ($request->wantsJson()) {
            return response()->json($article, 200);
        }

        return redirect()->route('articles.show', $article);
    }

    public function destroy(Article $article, Request $request)
    {
        // SECURE
        if (Auth::id() !== $article->user_id && !Auth::user()->isAdmin()) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Not authorized'], 403);
            }

            return redirect()->route('articles.show', $article)->with('message', 'Not authorized');
        }

        $article->delete();

        if ($request->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('articles.index')->with('message', 'Article deleted successfully');
    }
}
