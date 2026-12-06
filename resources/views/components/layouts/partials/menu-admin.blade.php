@php
    $liensAdmin = [
        ['label' => 'Accueil',        'route' => 'admin.accueil',       'pattern' => 'admin.accueil'],
        ['label' => 'Jobs',           'route' => 'admin.jobs',          'pattern' => 'admin.jobs'],
        ['label' => 'Projets',        'route' => 'admin.projets.index', 'pattern' => 'admin.projets.*'],
        ['label' => 'Machines',       'route' => 'admin.machines',      'pattern' => 'admin.machines'],
        ['label' => 'Consommables',   'route' => 'admin.consos',        'pattern' => 'admin.consos'],
        ['label' => 'Collaborateurs', 'route' => 'admin.collabs',       'pattern' => 'admin.collabs'],
        ['label' => 'Clients',        'route' => 'admin.clients',       'pattern' => 'admin.clients'],
        ['label' => 'Bilan',          'route' => 'admin.bilan',         'pattern' => 'admin.bilan']
    ];
@endphp

<div class="flex flex-col h-full justify-between"
     x-data="{ modalMdp: false }"
     @fermer-mdp.window="modalMdp = false"
     @keydown.escape.window="modalMdp = false">
    <div class="space-y-8">
        {{-- en-tête user --}}
        <div class="border-b border-slate-100 pb-2 pt-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="min-w-0 text-lg font-bold leading-tight text-slate-900">
                        {{ $nom ?? 'Nom Admin' }}
                    </h2>
                    <button class="text-xs text-slate-500 hover:text-slate-800 hover:cursor-pointer"
                            type="button"
                            @click="modalMdp = true; $dispatch('ouvrir-mdp')">
                        Modifier le mot de passe
                    </button>
                </div>

                <button id="close-sidebar"
                        @click="menuOuvert = false"
                        type="button"
                        class="tap-square -mr-2 -mt-1 inline-flex h-10 w-10 flex-none items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 hover:cursor-pointer lg:hidden">
                    <x-icones.close class="w-5 h-5 hover:cursor-pointer" />
                </button>
            </div>
        </div>

        {{-- nav --}}
        <nav class="space-y-1.5">
            @foreach ($liensAdmin as $lien)
                @php $actif = request()->routeIs($lien['pattern']); @endphp
                <a href="{{ route($lien['route']) }}"
                   class="flex items-center justify-between rounded-2xl px-4 py-3 text-sm font-semibold {{ $actif ? 'font-bold bg-[#10203E] text-white shadow-sm transition-all' : 'text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900' }}">
                    <span>{{ $lien['label'] }}</span>

                    @if ($lien['route'] === 'admin.jobs')
                        <livewire:admin.pastille-jobs-en-attente />
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    <div class="mt-6 border-t border-slate-100 pt-6 lg:mt-0">
        <x-layouts.partials.deconnexion />
    </div>

    {{-- Modale téléportée dans le <body> pour passer au-dessus de tout le layout --}}
    <template x-teleport="body">
        <div x-show="modalMdp"
             x-cloak
             @click.self="modalMdp = false"
             class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="relative z-10 w-full max-w-lg">
                <livewire:admin.password-modal />
            </div>
        </div>
    </template>
</div>