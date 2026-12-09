@extends('layouts.admin')

@section('title', 'Notifications')
@section('page-title', 'Notifications de l\'application')
@section('page-description', 'Envoyer un message à tous les appareils, à des membres ayant l\'application, à un groupe ou à des membres choisis')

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
                <form method="POST" action="{{ route('admin.app-notifications.store') }}" id="notifForm">
                    @csrf
                    @php
                        $audience = old('audience', $preselected->isEmpty() ? 'all' : 'members');
                    @endphp
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Destinataires</legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-all" value="all" @checked($audience === 'all')>
                            <label class="form-check-label" for="aud-all">Tous les appareils abonnés ({{ $devices }})</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-app" value="app" @checked($audience === 'app')>
                            <label class="form-check-label" for="aud-app">Membres ayant l'application ({{ $appUsers->count() }})</label>
                        </div>
                        @foreach ($groups as $key => $group)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="audience" id="aud-{{ $key }}" value="{{ $key }}" @checked($audience === $key)>
                                <label class="form-check-label" for="aud-{{ $key }}">{{ $group['label'] }} ({{ $group['count'] }})</label>
                            </div>
                        @endforeach
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="audience" id="aud-members" value="members" @checked($audience === 'members')>
                            <label class="form-check-label" for="aud-members">Rechercher un ou plusieurs membres</label>
                        </div>
                        @error('audience')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </fieldset>

                    {{-- Liste des membres ayant l'application (notifications activées) : un ou plusieurs --}}
                    <div class="mb-3" data-picker="app">
                        @if ($appUsers->isEmpty())
                            <p class="text-muted small mb-0">Aucun membre n'a encore activé les notifications de l'application.</p>
                        @else
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                <label for="appFilter" class="visually-hidden">Filtrer la liste</label>
                                <input type="search" id="appFilter" class="form-control form-control-sm flex-fill" style="min-width: 160px;" placeholder="Filtrer : nom, e-mail, rôle, appareil…" autocomplete="off">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-app-all>Tout cocher</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-app-none>Aucun</button>
                            </div>
                            <div class="border rounded" style="max-height: 320px; overflow-y: auto;">
                                <ul class="list-group list-group-flush" id="appList">
                                    @php $oldIds = collect(old('user_ids', []))->map(fn ($id) => (int) $id); @endphp
                                    @foreach ($appUsers as $u)
                                        @php
                                            $kinds = $u->pushSubscriptions->map->deviceLabel()->countBy();
                                            $since = $u->pushSubscriptions->first()?->created_at;
                                            $roleLabel = match ($u->role?->slug) { 'user' => 'Premium', 'visitor' => 'Visiteur', 'editor' => 'Éditeur', 'admin' => 'Admin', default => $u->role?->display_name };
                                        @endphp
                                        <li class="list-group-item py-2" data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($u->full_name . ' ' . $u->name . ' ' . $u->email . ' ' . $roleLabel . ' ' . $kinds->keys()->implode(' '))) }}">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $u->id }}" id="app-u{{ $u->id }}" @checked($audience === 'app' && $oldIds->contains($u->id))>
                                                <label class="form-check-label w-100" for="app-u{{ $u->id }}">
                                                    <span class="fw-semibold">{{ $u->full_name }}</span>
                                                    @if ($roleLabel)<span class="badge bg-light text-dark border ms-1">{{ $roleLabel }}</span>@endif
                                                    <small class="d-block text-muted">
                                                        {{ $u->email }} ·
                                                        @foreach ($kinds as $kind => $n){{ $kind === 'Ordinateur' ? '💻' : '📱' }} {{ $kind }}@if ($n > 1) ×{{ $n }}@endif{{ $loop->last ? '' : ', ' }}@endforeach
                                                        @if ($since) · depuis le {{ $since->format('d/m/Y') }}@endif
                                                    </small>
                                                </label>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <small class="text-muted d-block mt-1"><span id="appCount">0</span> membre(s) choisi(s)</small>
                        @endif
                        @error('user_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    {{-- Recherche de membres (tous les comptes, ou seulement ceux qui ont l'application) --}}
                    <div class="mb-3" data-picker="members">
                        <label for="memberSearch" class="form-label">Rechercher un membre (nom ou e-mail)</label>
                        <input type="search" id="memberSearch" class="form-control" autocomplete="off" placeholder="Au moins 2 lettres…">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" id="onlyApp">
                            <label class="form-check-label small" for="onlyApp">Seulement ceux qui ont l'application</label>
                        </div>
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
                        <select class="form-select form-select-sm mb-2" id="quickLink" aria-label="Choisir une page du site">
                            <option value="">— Choisir une page du site —</option>
                            @foreach ($quickLinks as $label => $path)
                                <option value="{{ $path }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="url" id="url" class="form-control @error('url') is-invalid @enderror" value="{{ old('url') }}" placeholder="/articles ou https://nataswim.fr/…">
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Sans lien, la notification ouvre l'accueil du site.</small>
                    </div>
                    {{-- Aperçu de la notification sur le téléphone --}}
                    <div class="mb-4" aria-live="polite">
                        <div class="form-label small text-muted mb-1">Aperçu</div>
                        <div class="d-flex gap-2 p-2 rounded-3 border bg-light">
                            <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" width="40" height="40" class="rounded-2 flex-shrink-0">
                            <div class="small" style="min-width: 0;">
                                <div class="text-muted" style="font-size: .75rem;">Nataswim · {{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'nataswim.fr' }} · maintenant</div>
                                <div class="fw-semibold text-truncate" id="pvTitle">Titre du message</div>
                                <div class="text-body-secondary" id="pvBody" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">Votre message apparaîtra ici.</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <button type="submit" class="btn btn-primary w-100" data-send><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer</button>
                        {{-- Test : seulement sur mes appareils, sans historique --}}
                        <button type="submit" class="btn btn-outline-primary w-100" formaction="{{ route('admin.app-notifications.test') }}" data-test>
                            <i class="fas fa-flask me-2" aria-hidden="true"></i>M'envoyer un test ({{ $myDevices }} appareil{{ $myDevices > 1 ? 's' : '' }})
                        </button>
                    </div>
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
// Destinataires, liste des membres ayant l'application, recherche, liens rapides, aperçu
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('notifForm');
    const radios = document.querySelectorAll('input[name="audience"]');
    const pickers = document.querySelectorAll('[data-picker]');

    // Affiche le bloc du choix courant ; les champs des autres blocs sont désactivés (non envoyés)
    const togglePicker = () => {
        const current = document.querySelector('input[name="audience"]:checked')?.value;
        pickers.forEach(p => {
            const on = p.dataset.picker === current;
            p.hidden = !on;
            p.querySelectorAll('input[name="user_ids[]"]').forEach(i => { i.disabled = !on; });
        });
    };
    radios.forEach(r => r.addEventListener('change', togglePicker));

    // Confirmation seulement pour l'envoi réel (pas pour le test)
    form.addEventListener('submit', e => {
        if (e.submitter && e.submitter.hasAttribute('data-test')) return;
        if (!confirm('Envoyer ce message maintenant ?')) e.preventDefault();
    });

    // Liste des membres ayant l'application : filtre, tout cocher, compteur
    const appList = document.getElementById('appList');
    if (appList) {
        const filter = document.getElementById('appFilter');
        const counter = document.getElementById('appCount');
        const boxes = () => appList.querySelectorAll('input[type="checkbox"]');
        const count = () => { counter.textContent = [...boxes()].filter(b => b.checked).length; };
        const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        filter.addEventListener('input', () => {
            const q = norm(filter.value.trim());
            appList.querySelectorAll('li').forEach(li => { li.hidden = q !== '' && !li.dataset.search.includes(q); });
        });
        appList.addEventListener('change', count);
        document.querySelector('[data-app-all]').addEventListener('click', () => {
            appList.querySelectorAll('li:not([hidden]) input[type="checkbox"]').forEach(b => { b.checked = true; });
            count();
        });
        document.querySelector('[data-app-none]').addEventListener('click', () => { boxes().forEach(b => { b.checked = false; }); count(); });
        count();
    }

    // Recherche de membres et pastilles
    const search = document.getElementById('memberSearch');
    const onlyApp = document.getElementById('onlyApp');
    const results = document.getElementById('memberResults');
    const chips = document.getElementById('memberChips');
    const url = @json(route('admin.app-notifications.users'));
    let timer;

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
        chip.insertAdjacentHTML('beforeend', `<input type="hidden" name="user_ids[]" value="${Number(u.id)}"><button type="button" class="btn-close btn-close-white ms-1" style="font-size:.6rem" aria-label="Retirer"></button>`);
        chips.appendChild(chip);
    };

    const runSearch = () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            results.innerHTML = '';
            if (search.value.trim().length < 2) return;
            const params = new URLSearchParams({ q: search.value.trim() });
            if (onlyApp.checked) params.set('app', '1');
            const res = await fetch(url + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
            const users = await res.json();
            if (!users.length) {
                results.innerHTML = '<div class="list-group-item small text-muted">Aucun membre trouvé.</div>';
                return;
            }
            users.forEach(u => {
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
    };
    search.addEventListener('input', runSearch);
    onlyApp.addEventListener('change', runSearch);

    // Liens rapides
    document.getElementById('quickLink').addEventListener('change', e => {
        if (e.target.value) document.getElementById('url').value = e.target.value;
    });

    // Aperçu
    const title = document.getElementById('title');
    const body = document.getElementById('body');
    const pvTitle = document.getElementById('pvTitle');
    const pvBody = document.getElementById('pvBody');
    const preview = () => {
        pvTitle.textContent = title.value.trim() || 'Titre du message';
        pvBody.textContent = body.value.trim() || 'Votre message apparaîtra ici.';
    };
    title.addEventListener('input', preview);
    body.addEventListener('input', preview);
    preview();

    togglePicker();
});
</script>
@endpush
