<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white leading-tight">
                    Calendarios de Prácticas
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Planificación y plantillas de calendario estimado de prácticas por curso académico
                </p>
            </div>
            @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]))
            <div>
                <a href="{{ route('calendarios-practicas.create', ['curso_academico_id' => $cursoId]) }}" class="stitch-btn-primary flex items-center gap-2 text-xs py-2 px-3.5 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Nuevo Calendario</span>
                </a>
            </div>
            @endif
        </div>
    </x-slot>

    <div class="py-6 space-y-6">
        @if(session('success'))
            <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl text-emerald-800 dark:text-emerald-300 text-sm flex items-center gap-2">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="stitch-toolbar">
            <form method="GET" action="{{ route('calendarios-practicas.index') }}" class="w-full flex flex-col md:flex-row items-stretch md:items-center gap-3">
                <div class="relative w-full md:flex-1 min-w-[200px]">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nombre o descripción..." class="stitch-input !pl-10 w-full text-xs">
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="w-full sm:w-56">
                        <select name="curso_academico_id" class="stitch-input text-xs w-full bg-white dark:bg-slate-800" onchange="this.form.submit()">
                            @foreach($cursos as $c)
                            <option value="{{ $c->id }}" {{ (string)$cursoId === (string)$c->id ? 'selected' : '' }}>
                                Curso {{ $c->nombre }} {{ $c->is_active ? '(actual)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="stitch-btn-primary text-xs py-2 px-4 whitespace-nowrap">
                        Filtrar
                    </button>
                    @if(request()->anyFilled(['search', 'active']) || (request()->has('curso_academico_id') && request('curso_academico_id') != ($cursoActual?->id ?? '')))
                    <a href="{{ route('calendarios-practicas.index') }}" class="stitch-btn-secondary text-xs py-2 px-3 whitespace-nowrap">
                        Limpiar
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Info Card -->
        <div class="p-4 bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/60 rounded-xl flex items-start gap-3">
            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="text-xs text-blue-900 dark:text-blue-200 leading-relaxed">
                <span class="font-bold">Calendarios estimados de prácticas:</span> Cada calendario define la previsión de fechas de inicio y fin, horas diarias y total de horas a echar. Al crear o editar ofertas de prácticas se escoge uno de estos calendarios como referencia estimada para empresas y alumnado.
            </div>
        </div>

        <!-- Lista de Calendarios -->
        @if($calendarios->isEmpty())
            <div class="stitch-card p-12 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto mb-3 opacity-40 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">No hay calendarios de prácticas para este curso académico.</p>
                <p class="text-xs text-slate-500 mt-1">Crea el primer calendario de prácticas para que esté disponible en las ofertas.</p>
                @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]))
                <div class="mt-4">
                    <a href="{{ route('calendarios-practicas.create', ['curso_academico_id' => $cursoId]) }}" class="stitch-btn-primary inline-flex items-center gap-1.5 text-xs py-2 px-4">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Crear primer calendario</span>
                    </a>
                </div>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($calendarios as $cal)
                    <div class="stitch-card p-5 flex flex-col justify-between hover:border-blue-400/60 transition-all duration-200">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white leading-snug">
                                    {{ $cal->nombre }}
                                </h2>
                                @if($cal->is_active)
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 shrink-0">Activo</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300 shrink-0">Inactivo</span>
                                @endif
                            </div>

                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Curso {{ $cal->cursoAcademico?->nombre ?? 'N/A' }}</span>
                            </p>

                            <!-- Metric Grid -->
                            <div class="grid grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60 mb-4 text-xs">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Periodo previsto</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block mt-0.5">
                                        {{ $cal->fecha_inicio?->format('d/m/Y') }} – {{ $cal->fecha_fin?->format('d/m/Y') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Jornada</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block mt-0.5">
                                        {{ $cal->horas_diarias }} h / día
                                    </span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Total a realizar</span>
                                    <span class="font-semibold text-blue-600 dark:text-blue-400 font-mono text-sm block mt-0.5">
                                        {{ $cal->horas_totales }} horas
                                    </span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Ofertas asignadas</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block mt-0.5">
                                        {{ $cal->ofertas_practicas_count }} oferta(s)
                                    </span>
                                </div>
                            </div>

                            @if($cal->descripcion)
                                <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 mb-4 leading-relaxed italic">
                                    "{{ $cal->descripcion }}"
                                </p>
                            @endif
                        </div>

                        <!-- Actions Toolbar -->
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
                            <a href="{{ route('calendarios-practicas.show', $cal) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-semibold flex items-center gap-1">
                                <span>Ver ofertas asociadas</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>

                            @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]))
                            <div class="flex items-center gap-1">
                                <a href="{{ route('calendarios-practicas.edit', $cal) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition-colors" title="Editar">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>

                                <form method="POST" action="{{ route('calendarios-practicas.destroy', $cal) }}" onsubmit="return confirm('¿Seguro que deseas eliminar este calendario de prácticas? Las ofertas que lo usen quedarán sin calendario estimado asignado.')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors" title="Eliminar">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $calendarios->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
