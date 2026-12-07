{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) --}}
{{-- Accès rapides --}}
<section class="mb-4" aria-labelledby="mbr-tiles">
    <h2 id="mbr-tiles" class="visually-hidden">Accès rapides</h2>
    <ul class="row g-3 list-unstyled mb-0">
        @foreach ($tiles as $tile)
            <li class="col-6 col-lg-3">
                <a href="{{ route($tile['route']) }}" class="mbr-tile card border-0 shadow-sm h-100 text-decoration-none">
                    <span class="card-body p-4 d-flex flex-column align-items-center text-center">
                        <span class="mbr-tile-icon mb-3" aria-hidden="true"><i class="fas {{ $tile['icon'] }}"></i></span>
                        <span class="h6 fw-bold mb-1">{{ $tile['title'] }}</span>
                        <span class="small text-muted d-none d-sm-block">{{ $tile['text'] }}</span>
                        @if ($tile['premium'])
                            <span class="badge rounded-pill mbr-premium-badge mt-2"><i class="fas fa-crown me-1" aria-hidden="true"></i>Premium</span>
                        @endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
