<x-layouts.app>
    <div class="container">
        <div class="row">
            @forelse ($articles as $article)
            <div class="card col-md-4 mb-3" >
                <img src="https://picsum.photos/300?a={{$loop->index}}" class="card-img-top" alt="...">
                <div class="card-body">
                  <h5 class="card-title">{{$article->title}}</h5>
                  <p class="card-text">{{ \Illuminate\Support\Str::limit(strip_tags($article->content), 140) }}</p>
                  <a href="{{ route('articles.show', $article->id) }}" class="btn btn-primary">Read</a>
                </div>
              </div>
            @empty
                
            @endforelse
        </div>
    </div>
    
    </x-layouts.app>
