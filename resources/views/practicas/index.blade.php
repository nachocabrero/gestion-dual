<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight">
                    {{ auth()->user()->hasRole(\App\Models\User::ROLE_EMPRESA) && !auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]) ? 'Prácticas de mi Empresa' : 'Gestión de Prácticas' }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium">Seguimiento de FCT, tutorización y registro de horas acumuladas</p>
            </div>
            @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
            <a href="{{ route('practicas.create') }}" class="stitch-btn-primary self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Nueva Práctica</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-3 shadow-sm">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="stitch-toolbar">
            <form method="GET" action="{{ route('practicas.index') }}" class="w-full flex flex-col 2xl:flex-row items-stretch 2xl:items-center gap-3">
                <div class="relative w-full 2xl:flex-1 min-w-[240px]">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por alumno o empresa..." class="stitch-input !pl-10 w-full">
                </div>

                <div class="flex flex-wrap items-center justify-between sm:justify-start gap-2.5 w-full 2xl:w-auto 2xl:shrink-0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 flex-1 sm:flex-initial">
                        <select name="convenio" class="stitch-input text-xs w-full">
                            <option value="">Convenio</option>
                            <option value="si" {{ request('convenio') == 'si' ? 'selected' : '' }}>Firmado</option>
                            <option value="no" {{ request('convenio') == 'no' ? 'selected' : '' }}>No firmado</option>
                        </select>

                        <select name="curso_academico_id" class="stitch-input text-xs w-full">
                            <option value="">Curso</option>
                            @foreach($cursos as $curso)
                            <option value="{{ $curso->id }}" {{ request('curso_academico_id') == $curso->id ? 'selected' : '' }}>{{ $curso->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="stitch-btn-primary text-xs py-2 px-4 whitespace-nowrap">
                            Filtrar
                        </button>
                        @if(request()->anyFilled(['search', 'convenio', 'curso_academico_id']))
                        <a href="{{ route('practicas.index') }}" class="stitch-btn-secondary text-xs py-2 px-3 whitespace-nowrap">
                            Limpiar
                        </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Desktop Table (con scroll horizontal protegido) -->
        <div class="stitch-table-container hidden md:block">
            <table class="stitch-table min-w-[850px]">
                <thead>
                    <tr>
                        <th class="min-w-[180px]">Alumno</th>
                        <th class="min-w-[160px]">Empresa</th>
                        <th class="min-w-[130px]">Curso Académico</th>
                        <th class="min-w-[150px]">Periodo</th>
                        <th class="text-center min-w-[80px]">Horas</th>
                        <th class="text-center min-w-[90px]">Convenio</th>
                        <th class="text-right min-w-[110px] whitespace-nowrap">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($practicas as $practica)
                    <tr class="{{ $practica->faltanHoras() ? 'bg-rose-50/70' : '' }}">
                        <td>
                            @if($practica->alumnos && $practica->alumnos->count() > 1)
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center font-bold text-xs shadow-sm shrink-0 mt-0.5" title="Práctica de varios alumnos ({{ $practica->alumnos->count() }})">
                                    {{ $practica->alumnos->count() }}
                                </div>
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-900 text-sm block">Varios alumnos ({{ $practica->alumnos->count() }})</span>
                                    <div class="text-xs text-slate-500 leading-snug mt-0.5 space-y-0.5 whitespace-normal" title="{{ $practica->alumnos->map(fn($a) => $a->user?->name)->filter()->join(', ') }}">
                                        @foreach($practica->lineasAlumnosParticipantes(50) as $lineaAlumnos)
                                            <span class="block">{{ $lineaAlumnos }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @else
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-sm shrink-0">
                                    {{ strtoupper(substr($practica->alumno->user->name ?? 'A', 0, 1)) }}
                                </div>
                                <span class="font-bold text-slate-900 text-sm whitespace-normal">{{ $practica->alumno->user->name ?? 'Alumno eliminado' }}</span>
                            </div>
                            @endif
                        </td>
                        <td>
                            <span class="text-slate-800 font-medium text-sm">{{ $practica->empresa->nombre ?? 'Empresa' }}</span>
                        </td>
                        <td>
                            <span class="stitch-badge-neutral">{{ $practica->cursoAcademico->nombre ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="text-xs text-slate-600 font-medium">
                                {{ $practica->fecha_inicio->format('d/m/Y') }} → {{ $practica->fecha_fin ? $practica->fecha_fin->format('d/m/Y') : 'En curso' }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($practica->faltanHoras())
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-300" title="Esta práctica tiene 0h. Debe corregirse cuanto antes.">
                                    ⚠️ 0h • Sin horas
                                </span>
                            @else
                                <span class="font-bold text-slate-900 text-sm">{{ $practica->horas_acumuladas }}h</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($practica->convenio_firmado)
                            <span class="stitch-badge-success">Firmado</span>
                            @else
                            <span class="stitch-badge-danger">Pendiente</span>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap space-x-1 shrink-0">
                            <a href="{{ route('practicas.show', $practica) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-[#0048FE] hover:bg-slate-100 transition-colors inline-flex shrink-0" title="Ver Práctica">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </a>
                            @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                                @if($practica->puedeEditarse())
                                <a href="{{ route('practicas.edit', $practica) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-slate-100 transition-colors inline-flex shrink-0" title="Editar Práctica">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                @else
                                <span class="p-1.5 rounded-lg text-slate-300 inline-flex shrink-0 cursor-not-allowed" title="Convenio firmado: esta práctica ya no puede editarse">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </span>
                                @endif
                            @endif
                            @if(auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN))
                            <form action="{{ route('practicas.destroy', $practica) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar definitivamente esta práctica?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-700 hover:bg-slate-100 transition-colors inline-flex shrink-0" title="Eliminar">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <p class="text-sm font-medium">No hay registros de prácticas disponibles.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards Grid (md:hidden) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:hidden">
            @forelse($practicas as $practica)
            <div class="stitch-card p-4 space-y-3 {{ $practica->faltanHoras() ? 'border-2 border-rose-300 bg-rose-50/40' : '' }}">
                <div class="flex items-center justify-between">
                    @if($practica->alumnos && $practica->alumnos->count() > 1)
                    <div class="min-w-0 pr-2">
                        <h4 class="font-bold text-slate-900 text-sm">Varios alumnos ({{ $practica->alumnos->count() }})</h4>
                        <div class="text-xs text-slate-500 leading-snug mt-0.5 space-y-0.5 whitespace-normal" title="{{ $practica->alumnos->map(fn($a) => $a->user?->name)->filter()->join(', ') }}">
                            @foreach($practica->lineasAlumnosParticipantes(50) as $lineaAlumnos)
                                <span class="block">{{ $lineaAlumnos }}</span>
                            @endforeach
                        </div>
                    </div>
                    @else
                    <h4 class="font-bold text-slate-900 text-sm">{{ $practica->alumno->user->name ?? 'Alumno' }}</h4>
                    @endif
                </div>

                <div class="text-xs text-slate-600 pt-2 border-t border-slate-100 space-y-1">
                    <p><strong>Empresa:</strong> {{ $practica->empresa->nombre ?? 'Empresa' }}</p>
                    <p>
                        <strong>Horas:</strong>
                        @if($practica->faltanHoras())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">⚠️ 0h • Corregir cuanto antes</span>
                        @else
                            {{ $practica->horas_acumuladas }}h acumuladas
                        @endif
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <a href="{{ route('practicas.show', $practica) }}" class="stitch-btn-secondary text-xs py-1.5 px-3">Ver</a>
                    @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        @if($practica->puedeEditarse())
                        <a href="{{ route('practicas.edit', $practica) }}" class="stitch-btn-secondary text-xs py-1.5 px-3">Editar</a>
                        @else
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200">🔒 Firmada</span>
                        @endif
                    @endif
                </div>
            </div>
            @empty
            <div class="stitch-card p-8 text-center text-slate-400">
                <p class="text-sm">No hay prácticas.</p>
            </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $practicas->links() }}
        </div>
    </div>
</x-app-layout>