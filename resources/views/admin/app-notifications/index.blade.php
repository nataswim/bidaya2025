@extends('layouts.admin')

@section('title', 'Notifications')
@section('page-title', 'Notifications de l\'application')
@section('page-description', 'Envoyer un message à tous les appareils abonnés ou à des membres choisis')

@section('content')
@if (! $configured)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2" aria-hidden="true"></i>
        Les clés de notification ne sont pas configurées : les messages arrivent dans l'espace des membres, mais aucune notification n'est envoyée sur les téléphones.
        Ajoutez <code>VAPID_PUBLIC_KEY</code> et <code>VAPID_PRIVATE_KEY</code> dans le fichier <code>.env</code> (commande <code>php artisan push:vapid</code>).
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Appareils abonnés</small><div class="h3 mb-0">{{ $devices }}</div></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">dont membres connectés</small><div class="h3 mb-0">{{ $memberDevices }}</div></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Visiteurs non connectés</small><div class="h3 mb-0">{{ $devices - $memberDevices }}</div></div></div></div>
</div>

<div class="row g-4">
    {{-- Nouveau message --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white p-3"><h2 class="h5 mb-0"><i class="fas fa-paper-plane text-primary me-2" aria-hidden="true"></i>Nouveau message</h2></div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.app-notifications.store') }}" id="notifForm"
                      onsubmit="return confirm('Envoyer ce message maintenant ?');">
                    @csrf
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Destinataires</legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-all" value="all" @checked(old('audience', $preselected->isEmpty() ? 'all' : 'members') === 'all')>
                            <label class="form-check-label" for="aud-all">Tous les appareils abonnés ({{ $devices }})</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-members" value="members" @checked(old('audience', $preselected->isEmpty() ? 'all' : 'members') === 'members')>
                            <label class="form-check-label" for="aud-members">Un ou plusieurs membres</label>
                        </div>
                    </fieldset>

                    {{-- Choix des membres --}}
                    <div class="mb-3" id="membersPicker">
                        <label for="memberSearch" class="form-label">Rechercher un membre (nom ou e-mail)</label>
                        <input type="search" id="memberSearch" class="form-control" autocomplete="off" placeholder="Au moins 2 lettres…">
                        <div class="list-group mt-1" id="memberResults" role="listbox" aria-label="Résultats"></div>
                        <div class="d-flex flex-wrap gap-2 mt-2" id="memberChips">
                            @foreach ($preselected as $u)
                                <span class="badge rounded-pill text-bg-primary p-2" data-chip="{{ $u->id }}">
                                    {{ $u->name }} @if ($u->push_subscriptions_count) <i class="fas fa-mobile-screen-button ms-1" title="Notifications activées" aria-label="Notifications activées"></i> @endif
                                    <input type="hidden" name="user_ids[]" value="{{ $u->id }}">
                                    <button type="button" class="btn-close btn-close-white ms-1" style="font-size:.6rem" aria-label="Retirer {{ $u->name }}"></button>
                                </span>
                            @endforeach
                        </div>
                        <small class="text-muted d-block mt-1"><i class="fas fa-mobile-screen-button me-1" aria-hidden="true"></i>= notifications activées. Les autres trouveront le message dans leur espace (cloche).</small>
                        @error('user_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label">Titre <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" maxlength="80" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="body" class="form-label">Message <span class="text-danger">*</span> <small class="text-muted">(300 caractères max.)</small></label>
                        <textarea name="body" id="body" rows="3" maxlength="300" class="form-control @error('body') is-invalid @enderror" required>{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="url" class="form-label">Lien à l'ouverture (facultatif)</label>
                        <input type="text" name="url" id="url" class="form-control @error('url') is-invalid @enderror" value="{{ old('url') }}" placeholder="/articles ou https://nataswim.fr/…">
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Sans lien, la notification ouvre l'accueil du site.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Historique --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white p-3"><h2 class="h5 mb-0"><i class="fas fa-clock-rotate-left text-primary me-2" aria-hidden="true"></i>Messages envoyés</h2></div>
            @if ($messages->isEmpty())
                <p class="text-muted p-3 mb-0">Aucun message envoyé.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($messages as $m)
                        <li class="list-group-item p-3">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>{{ $m->title }}</strong>
                                <small class="text-muted text-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="small">{{ $m->body }}</div>
                            <div class="small text-muted mt-1">
                                @if ($m->audience === 'all') <span class="badge bg-info-subtle text-info">Tous</span>
                                @else <span class="badge bg-secondary-subtle text-secondary">{{ $m->recipients_count }} membre(s)</span> @endif
                                <span class="badge bg-light text-dark">{{ ['manual' => 'Manuel', 'article' => 'Nouvel article', 'premium' => 'Fin du Premium'][$m->kind] ?? $m->kind }}</span>
                                · {{ $m->push_sent }} reçue(s)@if ($m->push_failed), {{ $m->push_failed }} échec(s)@endif
                                @if ($m->sender) · par {{ $m->sender->name }} @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="p-3">{{ $messages->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Choix des destinataires : recherche de membres et pastilles
document.addEventListener('DOMContentLoaded', function () {
    const picker = document.getElementById('membersPicker');
    const radios = document.querySelectorAll('input[name="audience"]');
    const search = document.getElementById('memberSearch');
    const results = document.getElementById('memberResults');
    const chips = document.getElementById('memberChips');
    const url = @json(route('admin.app-notifications.users'));
    let timer;

    const togglePicker = () => { picker.hidden = !document.getElementById('aud-members').checked; };
    radios.forEach(r => r.addEventListener('change', togglePicker));
    togglePicker();

    chips.addEventListener('click', e => {
        if (e.target.classList.contains('btn-close')) e.target.closest('[data-chip]').remove();
    });

    const addChip = (u) => {
        if (chips.querySelector(`[data-chip="${u.id}"]`)) return;
        const chip = document.createElement('span');
        chip.className = 'badge rounded-pill text-bg-primary p-2';
        chip.dataset.chip = u.id;
        chip.textContent = u.name + ' ';
        if (u.devices) chip.insertAdjacentHTML('beforeend', '<i class="fas fa-mobile-screen-button ms-1" aria-label="Notifications activées"></i>');
        chip.insertAdjacentHTML('beforeend', `<input type="hidden" name="user_ids[]" value="${u.id}"><button type="button" class="btn-close btn-close-white ms-1" style="font-size:.6rem" aria-label="Retirer"></button>`);
        chips.appendChild(chip);
    };

    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            results.innerHTML = '';
            if (search.value.trim().length < 2) return;
            const res = await fetch(url + '?q=' + encodeURIComponent(search.value.trim()), { headers: { 'Accept': 'application/json' } });
            (await res.json()).forEach(u => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action d-flex justify-content-between';
                btn.innerHTML = '<span></span><small class="text-muted"></small>';
                btn.firstChild.textContent = u.name;
                btn.lastChild.textContent = u.email + (u.devices ? ' · 📱' : '');
                btn.addEventListener('click', () => { addChip(u); results.innerHTML = ''; search.value = ''; search.focus(); });
                results.appendChild(btn);
            });
        }, 250);
    });
});
</script>
@endpush
