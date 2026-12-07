@extends('layouts.user')

@section('title', 'Messages')

@section('content')
{{-- Messages envoyés par Nataswim (notifications de l'application) --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Messages</h1>
        <p class="text-muted mb-0">Les annonces et rappels envoyés par Nataswim.</p>
    </div>
</div>

{{-- Activation des notifications sur cet appareil (affiché par le script si le navigateur le permet) --}}
<div class="card border-0 shadow-sm mb-4" data-push-panel hidden>
    <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span data-push-status><i class="fas fa-bell me-2 text-primary" aria-hidden="true"></i>Recevez les messages sur cet appareil, même application fermée.</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-push-enable>Activer les notifications</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-push-disable hidden>Désactiver sur cet appareil</button>
        </div>
    </div>
</div>

@if ($messages->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center text-muted">
            <i class="fas fa-bell-slash fa-2x mb-3" aria-hidden="true"></i>
            <p class="mb-0">Aucun message pour le moment.</p>
        </div>
    </div>
@else
    <div class="card border-0 shadow-sm">
        <ul class="list-group list-group-flush">
            @foreach ($messages as $message)
                @php $isNew = ! $lastRead || $message->created_at->gt($lastRead); @endphp
                <li class="list-group-item p-3 {{ $isNew ? 'mbr-message-new' : '' }}">
                    <div class="d-flex justify-content-between gap-2">
                        <strong>
                            @if ($isNew)<span class="badge bg-primary me-2">Nouveau</span>@endif
                            {{ $message->title }}
                        </strong>
                        <small class="text-muted text-nowrap" title="{{ $message->created_at->format('d/m/Y H:i') }}">{{ $message->created_at->diffForHumans() }}</small>
                    </div>
                    <p class="mb-1 mt-1">{{ $message->body }}</p>
                    @if ($message->url)
                        <a href="{{ $message->url }}" class="small fw-semibold">Voir <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
    <div class="mt-3">{{ $messages->links() }}</div>
@endif
@endsection
