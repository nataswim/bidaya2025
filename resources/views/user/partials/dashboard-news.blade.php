{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) --}}
{{-- Nouveautés : les 10 dernières publications (articles, fiches, séances, vidéos) --}}
@if ($news)
    <section class="card border-0 shadow-sm mb-4" aria-labelledby="mbr-news">
        <div class="card-body p-4">
            <h2 id="mbr-news" class="h5 mb-3"><i class="fas fa-star text-primary me-2" aria-hidden="true"></i>Nouveautés</h2>
            <ul class="list-unstyled mb-0 mbr-news">
                @foreach ($news as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="d-flex align-items-center gap-3 text-decoration-none">
                            <span class="mbr-news-icon" aria-hidden="true"><i class="fas {{ $item['icon'] }}"></i></span>
                            <span class="flex-fill">
                                <small class="text-muted d-block">{{ $item['type'] }} · {{ $item['date']?->translatedFormat('d F Y') }}</small>
                                <span class="fw-semibold">{{ $item['title'] }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
