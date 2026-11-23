<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3">
                <a href="{{ route('calendarios-practicas.index', ['curso_academico_id' => $calendario->curso_academico_id]) }}" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white leading-tight">
                        {{ $calendario->nombre }}
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Calendario de prácticas del Curso {{ $calendario->cursoAcademico?->nombre ?? 'N/A' }}
                    </p>
                </div>
            </div>

            @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]))
            <div class="flex items-center gap-2">
                <a href="{{ route('calendarios-practicas.edit', $calendario) }}" class="stitch-btn-secondary text-xs py-2 px-3.5 flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Editar</span>
                </a>
            </div>
            @endif
        </div>
    </x-slot>

    <div class="py-6 space-y-6">
        <!-- Overview Card -->
        <div class="stitch-card p-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60">
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Periodo previsto</span>
                    <span class="text-sm font-bold text-slate-900 dark:text-white block mt-1">
                        {{ $calendario->fecha_inicio?->format('d/m/Y') }} – {{ $calendario->fecha_fin?->format('d/m/Y') }}
                    </span>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60">
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Horas Diarias</span>
                    <span class="text-sm font-bold text-slate-900 dark:text-white block mt-1">
                        {{ $calendario->horas_diarias }} h / día
                    </span>
                </div>
                <div class="p-4 rounded-xl bg-blue-50/60 dark:bg-blue-950/40 border border-blue-200/60 dark:border-blue-900/40">
                    <span class="text-[10px] uppercase font-bold text-blue-600 dark:text-blue-400 tracking-wider block">Total a Echar</span>
                    <span class="text-sm font-bold text-blue-700 dark:text-blue-300 font-mono block mt-1">
                        {{ $calendario->horas_totales }} horas
                    </span>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60">
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Estado</span>
                    <div class="mt-1">
                        @if($calendario->is_active)
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Activo</span>
                        @else
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300">Inactivo</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($calendario->descripcion)
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block mb-1">Descripción y notas:</span>
                    <p class="leading-relaxed whitespace-pre-line">{{ $calendario->descripcion }}</p>
                </div>
            @endif
        </div>

        <!-- Ofertas que utilizan este calendario -->
        <div class="stitch-card p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Ofertas de Prácticas con este calendario estimado</h2>
                    <p class="text-xs text-slate-500">Ofertas que han seleccionado este calendario como referencia estimada de fechas y dedicación.</p>
                </div>
                <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                    {{ $calendario->ofertasPracticas->count() }} oferta(s)
                </span>
            </div>

            @if($calendario->ofertasPracticas->isEmpty())
                <div class="py-8 text-center text-slate-400 text-xs">
                    No hay ofertas de prácticas vinculadas a este calendario actualmente.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="stitch-table text-xs w-full">
                        <thead>
                            <tr>
                                <th>Empresa</th>
                                <th>Especialidad requerida</th>
                                <th>Plazas</th>
                                <th>Estado</th>
                                <th class="text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($calendario->ofertasPracticas as $oferta)
                                <tr>
                                    <td class="font-semibold text-slate-900 dark:text-white">
                                        {{ $oferta->empresa?->nombre ?? 'Sin empresa' }}
                                    </td>
                                    <td>{{ $oferta->especialidad_requerida }}</td>
                                    <td>{{ $oferta->num_alumnos }} alumnos</td>
                                    <td>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300">
                                            {{ ucfirst($oferta->estado) }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('ofertas.show', $oferta) }}" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline">
                                            Ver oferta →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
