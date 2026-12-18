@extends('layouts.app')

@section('header')
    <div class="flex justify-between items-center w-full">
        <h2 class="font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight">
            {{ __('Detalle de Oferta') }}
        </h2>
        <a href="{{ route('ofertas.index') }}"
           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Volver a ofertas
        </a>
    </div>
@endsection

@section('content')
<div class="py-12" x-data="{
    modalMensajeOpen: false,
    modalFormalizarOpen: false,
    incluirConfirmacion: false,
    accionTexto: 'Acepto la propuesta de prácticas',
    alumnosSeleccionados: {{ json_encode($oferta->solicitudes->pluck('alumno_id')->map(fn($id) => (int)$id)->values()->all()) }},
    todosAlumnosIds: {{ json_encode($oferta->solicitudes->pluck('alumno_id')->map(fn($id) => (int)$id)->values()->all()) }},
    alumnosFormalizar: {{ json_encode($oferta->solicitudes->pluck('alumno_id')->map(fn($id) => (int)$id)->values()->all()) }},
    todosFormalizarIds: {{ json_encode($oferta->solicitudes->pluck('alumno_id')->map(fn($id) => (int)$id)->values()->all()) }},
    seleccionarTodos() {
        this.alumnosSeleccionados = [...this.todosAlumnosIds];
    },
    deseleccionarTodos() {
        this.alumnosSeleccionados = [];
    },
    seleccionarTodosFormalizar() {
        this.alumnosFormalizar = [...this.todosFormalizarIds];
    },
    deseleccionarTodosFormalizar() {
        this.alumnosFormalizar = [];
    }
}">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                @if(session('comunicado_id'))
                    <a href="{{ route('mensajes.show', session('comunicado_id')) }}" class="shrink-0 px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 transition-colors inline-flex items-center gap-1">
                        <span>Ver seguimiento del mensaje →</span>
                    </a>
                @endif
            </div>
        @endif

        @if(session('codigos_formalizados'))
            <div class="mb-6 p-5 bg-emerald-50 dark:bg-emerald-950/40 border-2 border-emerald-300 dark:border-emerald-700 rounded-2xl shadow-sm">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-base">Prácticas formalizadas con éxito</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">Se han generado los siguientes códigos oficiales de convenio:</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                    @foreach(session('codigos_formalizados') as $item)
                        <div x-data="{ copiado: false }" class="p-3 bg-white dark:bg-slate-800 rounded-xl border border-emerald-200 dark:border-emerald-800 flex items-center justify-between gap-3 shadow-xs">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $item['alumno'] }}</p>
                                <p class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-400 select-all truncate mt-0.5">{{ $item['codigo'] }}</p>
                            </div>
                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $item['codigo'] }}'); copiado = true; setTimeout(() => copiado = false, 2000)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-900/60 dark:text-emerald-200 transition-colors shrink-0">
                                <svg x-show="!copiado" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                                <svg x-show="copiado" class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span x-text="copiado ? '¡Copiado!' : 'Copiar'"></span>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(session('warning'))
            <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl text-amber-800 dark:text-amber-300 text-sm flex items-center gap-2">
                <svg class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-xl text-rose-800 dark:text-rose-300 text-sm flex items-center gap-2">
                <svg class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @php
            $statusColors = [
                'abierta' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                'activa' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                'pendiente' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/60 dark:text-yellow-300',
                'solicitada' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                'cerrada' => 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300',
            ];
            $color = $statusColors[$oferta->estado] ?? 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300';
        @endphp

        <!-- Cabecera de la oferta -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-3 mb-2">
                            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                                {{ $oferta->especialidad_requerida }}
                            </h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $color }}">
                                {{ ucfirst($oferta->estado) }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed max-w-3xl">
                            {{ $oferta->descripcion ?? 'Sin descripción' }}
                        </p>

                        @if($oferta->grupos->count() > 0)
                        <div class="mt-4 flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Dirigida a:</span>
                            @foreach($oferta->grupos as $grupo)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-300">
                                    {{ $grupo->nombre ?: ('Grupo ' . $grupo->numero) }}
                                </span>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                        @if(auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO))
                            @if(empty($miSolicitud) && in_array($oferta->estado, ['abierta', 'activa']))
                                <form method="POST" action="{{ route('ofertas.postularse', $oferta) }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Solicitar esta plaza</span>
                                    </button>
                                </form>
                            @elseif(!empty($miSolicitud))
                                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold
                                    @if($miSolicitud->estado === 'aceptado') bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800
                                    @elseif($miSolicitud->estado === 'pendiente') bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800
                                    @else bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 @endif">
                                    <svg class="w-4 h-4 @if($miSolicitud->estado === 'aceptado') text-blue-600 @elseif($miSolicitud->estado === 'pendiente') text-amber-600 @else text-slate-500 @endif" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>
                                        @if($miSolicitud->estado === 'aceptado')
                                            Candidato en proceso de selección
                                        @elseif($miSolicitud->estado === 'pendiente')
                                            Solicitud registrada (Pendiente)
                                        @else
                                            Solicitud {{ ucfirst($miSolicitud->estado) }}
                                        @endif
                                    </span>
                                </span>
                            @endif
                        @endif

                        @if($thisCanFormalizar && $oferta->estado !== 'cerrada' && $oferta->solicitudes->count() > 0)
                            <button type="button" @click="modalFormalizarOpen = true"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Formalizar prácticas</span>
                            </button>
                        @endif

                        @if($thisCanContactarAlumnos && $oferta->solicitudes->count() > 0)
                            <button type="button" @click="modalMensajeOpen = true"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 hover:bg-indigo-700 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>Mensaje a alumnos</span>
                            </button>
                        @endif

                        @if($thisCanEnviar && $oferta->estado !== 'cerrada')
                            <a href="{{ route('ofertas.enviar-form', $oferta) }}"
                               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#0048FE] text-white text-sm font-semibold shadow-lg shadow-blue-600/30 hover:bg-blue-700 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span>Asignar alumnos</span>
                            </a>
                        @endif

                        @if($thisCanEdit)
                            <a href="{{ route('ofertas.edit', $oferta) }}"
                               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-semibold hover:border-[#0048FE] hover:text-[#0048FE] dark:hover:text-blue-400 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Editar oferta
                            </a>
                        @endif
                    </div>
                </div>

                <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 border-t border-gray-100 dark:border-gray-700 pt-6">
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Empresa</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $oferta->empresa?->nombre ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nº de alumnos</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $oferta->num_alumnos }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Creada por</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $oferta->creador?->name ?? $oferta->creador?->nombre ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Fechas</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                            @if($oferta->created_at)
                                Creada el {{ $oferta->created_at->format('d/m/Y') }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>

                @if($oferta->calendarioPractica)
                <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-700">
                    <div class="p-4 rounded-xl bg-blue-50/90 border border-blue-200 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="p-1.5 rounded-lg bg-[#0048FE] text-white shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </span>
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-900">Calendario estimado de prácticas</span>
                                    <h4 class="text-sm font-bold text-slate-900">{{ $oferta->calendarioPractica->nombre }}</h4>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900 shadow-xs">
                                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>* Puede sufrir cambios o adaptarse al formalizar las prácticas</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="bg-white p-3 rounded-lg border border-blue-200/80 shadow-xs">
                                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block">Periodo previsto</span>
                                <span class="font-bold text-slate-900 block mt-0.5">
                                    {{ $oferta->calendarioPractica->fecha_inicio?->format('d/m/Y') }} – {{ $oferta->calendarioPractica->fecha_fin?->format('d/m/Y') }}
                                </span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-blue-200/80 shadow-xs">
                                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block">Jornada</span>
                                <span class="font-bold text-slate-900 block mt-0.5">
                                    {{ $oferta->calendarioPractica->horas_diarias }} h / día
                                </span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-blue-200/80 shadow-xs">
                                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block">Total de horas estimado</span>
                                <span class="font-bold text-blue-700 font-mono block mt-0.5">
                                    {{ $oferta->calendarioPractica->horas_totales }} horas
                                </span>
                            </div>
                        </div>

                        @if($oferta->calendarioPractica->descripcion)
                            <p class="mt-2 text-xs text-slate-800 font-medium">
                                "{{ $oferta->calendarioPractica->descripcion }}"
                            </p>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>

        @if(($thisCanEnviar || $thisCanEdit) && $oferta->token)
        <!-- Enlace Seguro para la Empresa -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6 p-6" x-data="{ copiado: false }">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-blue-100 dark:bg-blue-900/50 text-[#0048FE] dark:text-blue-300">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        </span>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Compartir oferta con la empresa (sin usuario registrado)
                        </h3>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Puedes proporcionar este enlace seguro a la empresa colaboradora para que consulten los candidatos y descarguen sus CVs directamente.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="relative flex items-center">
                        <input type="text" readonly value="{{ route('ofertas.compartida', $oferta->token) }}"
                               class="text-xs px-3 py-2 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg text-gray-600 dark:text-gray-300 w-64 sm:w-80 select-all font-mono">
                    </div>

                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ route('ofertas.compartida', $oferta->token) }}'); copiado = true; setTimeout(() => copiado = false, 2500)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-[#0048FE] text-white hover:bg-blue-700 transition-colors shadow-sm">
                        <svg x-show="!copiado" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                        <svg x-show="copiado" class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="copiado ? '¡Enlace copiado!' : 'Copiar enlace'"></span>
                    </button>

                    <a href="{{ route('ofertas.compartida', $oferta->token) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                       title="Abrir la vista que verá la empresa">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>Ver como empresa</span>
                    </a>

                    <form method="POST" action="{{ route('ofertas.regenerar-token', $oferta) }}" class="inline"
                          onsubmit="return confirm('¿Regenerar el enlace de la empresa? El enlace actual dejará de funcionar inmediatamente.')">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1 px-2.5 py-2 rounded-lg text-xs font-medium text-gray-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                                title="Revocar el enlace actual y generar uno nuevo">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Regenerar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO) && $miSolicitud)
        <!-- Estado de la propia solicitud del alumno -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6 p-6">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-2">
                Estado de tu Candidatura
            </h3>
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="space-y-2 max-w-2xl">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                            @if($miSolicitud->estado === 'aceptado') bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800
                            @elseif($miSolicitud->estado === 'rechazado' || $miSolicitud->estado === 'retirado') bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300
                            @else bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 @endif">
                            @if($miSolicitud->estado === 'aceptado')
                                Estado: Candidato preseleccionado (En proceso)
                            @elseif($miSolicitud->estado === 'pendiente')
                                Estado: Solicitud pendiente de revisión
                            @elseif($miSolicitud->estado === 'rechazado')
                                Estado: Candidatura no seleccionada
                            @elseif($miSolicitud->estado === 'retirado')
                                Estado: Candidatura retirada
                            @else
                                Estado: {{ ucfirst($miSolicitud->estado) }}
                            @endif
                        </span>
                    </div>

                    @if($miSolicitud->estado === 'aceptado' || $oferta->estado === 'solicitada')
                        <div class="p-4 bg-blue-50 dark:bg-slate-900 border-2 border-blue-300 dark:border-blue-600 rounded-xl text-xs sm:text-sm text-slate-900 dark:text-slate-100 flex items-start gap-3 shadow-sm">
                            <svg class="w-5 h-5 text-[#0048FE] dark:text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="space-y-1">
                                <p class="font-bold text-slate-900 dark:text-white text-sm">ℹ️ Fase de selección: información importante</p>
                                <p class="text-slate-800 dark:text-slate-200 leading-relaxed">
                                    Tu candidatura ha sido preseleccionada para esta oferta. <strong class="text-slate-900 dark:text-white font-bold">Esta comunicación no supone la asignación definitiva de las prácticas.</strong> La concesión oficial se formalizará cuando el profesorado registre la práctica en el módulo de gestión.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if($miSolicitud->motivo_rechazo)
                        <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">Motivo: {{ $miSolicitud->motivo_rechazo }}</p>
                    @endif
                </div>

                @if(in_array($miSolicitud->estado, ['pendiente', 'aceptado']) && in_array($oferta->estado, ['abierta', 'activa']))
                    <form method="POST" action="{{ route('ofertas.solicitudes.retirar', $miSolicitud) }}" onsubmit="return confirm('¿Seguro que deseas retirar tu solicitud?')">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline">
                            Retirar mi solicitud
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endif

        @if(!auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO))
        <!-- Solicitudes (visible exclusivamente para profesorado, coordinadores y administración) -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Alumnado Asignado y Solicitudes
                    </h3>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                        {{ $oferta->solicitudes->count() }}
                    </span>
                    @if($thisCanDescargarCvs && $totalCvsDisponibles > 0)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">
                            <svg class="w-3 h-3 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            {{ $totalCvsDisponibles }} {{ $totalCvsDisponibles === 1 ? 'CV disponible' : 'CVs disponibles' }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if($thisCanFormalizar && $oferta->estado !== 'cerrada' && $oferta->solicitudes->count() > 0)
                        <button type="button" @click="modalFormalizarOpen = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition-all"
                                title="Formalizar la oferta a prácticas oficiales para los alumnos seleccionados">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Formalizar prácticas</span>
                        </button>
                    @endif

                    @if($thisCanContactarAlumnos && $oferta->solicitudes->count() > 0)
                        <button type="button" @click="modalMensajeOpen = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-600/30 transition-all"
                                title="Enviar un mensaje por correo electrónico al alumnado de esta oferta">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Contactar alumnado</span>
                        </button>
                    @endif

                    @if($thisCanDescargarCvs && $oferta->solicitudes->count() > 0)
                        @if($totalCvsDisponibles > 0)
                            <a href="{{ route('ofertas.descargar-cvs', $oferta) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/30 transition-all"
                               title="Descargar todos los currículums de esta oferta en un archivo comprimido .ZIP">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Descargar todos los CVs (ZIP)</span>
                            </a>
                        @else
                            <button type="button" disabled
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-400 dark:text-gray-500 bg-gray-100 dark:bg-gray-700/50 cursor-not-allowed"
                                    title="Ningún alumno ha subido su currículum aún">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Descargar todos los CVs (ZIP)</span>
                            </button>
                        @endif
                    @endif

                    @if($thisCanEnviar && $oferta->estado !== 'cerrada')
                    <a href="{{ route('ofertas.enviar-form', $oferta) }}" class="text-xs font-bold text-[#0048FE] hover:underline inline-flex items-center gap-1">
                        <span>Gestionar asignaciones →</span>
                    </a>
                    @endif
                </div>
            </div>

            @if($oferta->solicitudes->count() > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                <table class="min-w-full min-w-[620px] divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide min-w-[200px]">Alumno</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide min-w-[120px]">Estado</th>
                            @if($thisCanDescargarCvs)
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide min-w-[140px]">Currículum (CV)</th>
                            @endif
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide min-w-[120px] whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($oferta->solicitudes as $solicitud)
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center overflow-hidden border border-slate-200 dark:border-slate-600 text-xs font-bold text-slate-600 dark:text-slate-300 shrink-0">
                                        @if($solicitud->alumno?->user?->avatar_url)
                                            <img src="{{ asset('storage/' . $solicitud->alumno->user->avatar_url) }}" alt="{{ $solicitud->alumno->user->name }}" class="w-full h-full object-cover">
                                        @else
                                            {{ strtoupper(substr($solicitud->alumno?->user?->name ?? 'A', 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('alumnos.show', $solicitud->alumno) }}" class="font-semibold text-gray-900 dark:text-white hover:text-[#0048FE] hover:underline block truncate">
                                            {{ $solicitud->alumno?->user?->name ?? '—' }}
                                        </a>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                            @if($solicitud->alumno?->user?->email)
                                                <span class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ $solicitud->alumno->user->email }}</span>
                                            @endif
                                            @if($solicitud->alumno?->tiene_vehiculo_propio)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800" title="Dispone de vehículo propio para desplazarse">
                                                    🚗 Vehículo
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            @php
                                $practicaAsignada = $oferta->practicas->firstWhere('alumno_id', $solicitud->alumno_id)
                                    ?? $solicitud->alumno?->practicas->where('empresa_id', $oferta->empresa_id)->first();
                                $esAsignado = !is_null($practicaAsignada);
                            @endphp
                            <td class="px-6 py-4">
                                @if($esAsignado)
                                    <div class="flex flex-col gap-1.5 items-start">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            Asignado
                                        </span>
                                        @php
                                            $codigoConv = $practicaAsignada->codigo_convenio ?: \App\Models\Practica::generarCodigoConvenioParaPractica($practicaAsignada);
                                        @endphp
                                        @if($codigoConv)
                                            <div x-data="{ copiado: false }" class="inline-flex items-center gap-1">
                                                <code class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700/70 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-600 select-all" title="Código de convenio oficial">
                                                    {{ $codigoConv }}
                                                </code>
                                                <button type="button"
                                                        @click="navigator.clipboard.writeText('{{ $codigoConv }}'); copiado = true; setTimeout(() => copiado = false, 2000)"
                                                        class="p-1 rounded text-slate-400 hover:text-[#0048FE] dark:hover:text-blue-400 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors"
                                                        :title="copiado ? '¡Copiado!' : 'Copiar código de convenio'">
                                                    <svg x-show="!copiado" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                                                    <svg x-show="copiado" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                </button>
                                                <span x-show="copiado" x-transition class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400" style="display: none;">¡Copiado!</span>
                                            </div>
                                        @endif
                                    </div>
                                @elseif($solicitud->estado === 'aceptado')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300" title="Candidato preseleccionado">
                                        Candidato
                                    </span>
                                @elseif($solicitud->estado === 'pendiente')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300" title="Solicitud pendiente">
                                        Pendiente
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300">
                                        {{ ucfirst($solicitud->estado) }}
                                    </span>
                                @endif

                                @php
                                    $haAceptadoPropuesta = $oferta->mensajes->where('tiene_accion', true)->some(function ($msg) use ($solicitud) {
                                        return $msg->destinatarios->where('id', $solicitud->alumno?->user_id)->where('pivot.respuesta', 'aceptada')->isNotEmpty();
                                    });
                                @endphp
                                @if($haAceptadoPropuesta)
                                    <div class="mt-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-xs" title="El alumno ha confirmado la aceptación de la propuesta de prácticas">
                                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>Propuesta aceptada</span>
                                        </span>
                                    </div>
                                @endif
                            </td>
                            @if($thisCanDescargarCvs)
                            <td class="px-6 py-4 text-center">
                                @php
                                    $hasCv = $solicitud->alumno?->user?->cv_url && \Illuminate\Support\Facades\Storage::disk('public')->exists($solicitud->alumno->user->cv_url);
                                @endphp
                                @if($hasCv)
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <a href="{{ route('ofertas.descargar-cv-alumno', [$oferta, $solicitud->alumno]) }}"
                                            download="{{ $solicitud->alumno->cv_download_filename }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 transition-colors"
                                            title="Descargar CV de {{ $solicitud->alumno->user->name }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Descargar CV</span>
                                        </a>
                                        <a href="{{ asset('storage/' . $solicitud->alumno->user->cv_url) }}" target="_blank"
                                            class="p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors"
                                            title="Ver / Abrir en nueva pestaña">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 text-xs text-gray-400 dark:text-gray-500 italic">
                                        <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Sin CV subido
                                    </span>
                                @endif
                            </td>
                            @endif
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if($esAsignado)
                                        <a href="{{ route('practicas.show', $practicaAsignada) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Ver práctica</span>
                                        </a>
                                    @else
                                        @if(auth()->check() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                                            <a href="{{ route('practicas.create', ['oferta_id' => $oferta->id, 'alumno_id' => $solicitud->alumno_id, 'empresa_id' => $oferta->empresa_id]) }}"
                                               class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold rounded-lg bg-[#0048FE] text-white hover:bg-blue-700 shadow-sm transition-colors"
                                               title="Crear nueva práctica para este alumno en esta empresa">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                <span>Crear práctica</span>
                                            </a>
                                        @endif
                                    @endif

                                    @if($thisCanEnviar && in_array($oferta->estado, ['pendiente', 'solicitada']) && !$esAsignado)
                                        <form method="POST" action="{{ route('ofertas.solicitudes.desasignar', $solicitud) }}" class="inline" onsubmit="return confirm('¿Desasignar a este alumno de la oferta?')">
                                            @csrf
                                            <button type="submit" class="text-xs text-rose-600 hover:underline font-semibold ml-1">Desasignar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-center py-12 text-gray-500 dark:text-gray-400">
                <p class="text-lg">Todavía no hay solicitudes para esta oferta.</p>
            </div>
            @endif

            @if(isset($solicitudesRetiradas) && $solicitudesRetiradas->count() > 0)
            <div x-data="{ open: false }" class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
                <button type="button" @click="open = !open" class="text-xs text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 inline-flex items-center gap-1.5 font-medium transition-colors">
                    <svg class="w-3.5 h-3.5 transform transition-transform" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span>Ver alumnos desasignados previamente ({{ $solicitudesRetiradas->count() }})</span>
                </button>
                <div x-show="open" x-cloak class="mt-2 text-xs text-slate-500 bg-slate-50 dark:bg-slate-900/40 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <p class="font-semibold text-slate-600 dark:text-slate-300">Alumnos que fueron desasignados o retiraron su solicitud en esta oferta:</p>
                    <ul class="list-disc pl-5 space-y-1 text-slate-500 dark:text-slate-400">
                        @foreach($solicitudesRetiradas as $ret)
                            <li>
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $ret->alumno?->user?->name ?? 'Alumno #' . $ret->alumno_id }}</span>
                                <span class="text-slate-400">— Desasignado / Retirado el {{ $ret->updated_at?->format('d/m/Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            <!-- Historial de Comunicaciones de la Oferta -->
            @if($oferta->mensajes->isNotEmpty())
            <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Comunicaciones enviadas al alumnado ({{ $oferta->mensajes->count() }})</span>
                    </h4>
                </div>

                <div class="space-y-2.5">
                    @foreach($oferta->mensajes->sortByDesc('created_at') as $msg)
                    @php
                        $totalDest = $msg->destinatarios->count();
                        $aceptadosCount = $msg->destinatarios->where('pivot.respuesta', 'aceptada')->count();
                    @endphp
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $msg->asunto }}</span>
                                @if($msg->tiene_accion)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Botón interactivo: "{{ $msg->accion_texto ?? 'Acepto la propuesta' }}"</span>
                                </span>
                                @endif
                            </div>
                            <div class="text-slate-500 text-[11px] flex items-center gap-2">
                                <span>Por {{ $msg->remitente?->name ?? 'Usuario' }}</span>
                                <span>•</span>
                                <span>{{ $msg->created_at->format('d/m/Y H:i') }}</span>
                                <span>•</span>
                                <span>{{ $totalDest }} {{ $totalDest === 1 ? 'destinatario' : 'destinatarios' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            @if($msg->tiene_accion)
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                <strong>{{ $aceptadosCount }} de {{ $totalDest }}</strong> aceptadas
                            </span>
                            @endif

                            <a href="{{ route('mensajes.show', $msg) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition-colors">
                                <span>Ver seguimiento</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        @endif

        <!-- Modal para enviar mensaje por correo al alumnado de la oferta -->
        @if($thisCanContactarAlumnos && $oferta->solicitudes->count() > 0)
        <div x-show="modalMensajeOpen" style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="modalMensajeOpen = false">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-7 shadow-2xl space-y-5 border border-slate-100 text-slate-900"
                 @click.away="modalMensajeOpen = false">
                
                <!-- Encabezado del Modal -->
                <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold font-display text-slate-900">
                                Enviar mensaje al alumnado de la oferta
                            </h4>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $oferta->especialidad_requerida }} @if($oferta->empresa) • <span class="font-medium text-slate-700">{{ $oferta->empresa->nombre }}</span>@endif
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="modalMensajeOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('ofertas.mensaje-alumnos', $oferta) }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Destinatarios (Alumnos de la oferta) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block font-bold text-xs text-slate-700 uppercase tracking-wide">
                                Alumnos Destinatarios (<span x-text="alumnosSeleccionados.length"></span> de {{ $oferta->solicitudes->count() }}) *
                            </label>
                            <div class="flex items-center gap-2 text-xs">
                                <button type="button" @click="seleccionarTodos()" class="text-indigo-600 hover:text-indigo-800 font-semibold hover:underline">
                                    Marcar todos
                                </button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="deseleccionarTodos()" class="text-slate-500 hover:text-slate-700 font-semibold hover:underline">
                                    Desmarcar todos
                                </button>
                            </div>
                        </div>

                        <div class="max-h-44 overflow-y-auto rounded-xl border border-slate-200 divide-y divide-slate-100 p-1 bg-slate-50/50 custom-scrollbar">
                            @foreach($oferta->solicitudes as $solicitud)
                            <label class="flex items-center gap-3 p-2 hover:bg-white rounded-lg cursor-pointer transition-colors">
                                <input type="checkbox" name="alumno_ids[]" value="{{ $solicitud->alumno_id }}"
                                       x-model="alumnosSeleccionados"
                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                                <div class="w-6 h-6 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center text-[10px] font-bold shrink-0">
                                    {{ strtoupper(substr($solicitud->alumno?->user?->name ?? 'A', 0, 1)) }}
                                </div>
                                <div class="min-w-0 flex-1 flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-slate-800 truncate">
                                        {{ $solicitud->alumno?->user?->name ?? 'Alumno' }}
                                    </span>
                                    <span class="text-[11px] text-slate-400 font-mono truncate">
                                        {{ $solicitud->alumno?->user?->email }}
                                    </span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        <p x-show="alumnosSeleccionados.length === 0" class="text-xs text-rose-600 mt-1 font-medium" style="display: none;">
                            ⚠️ Debes seleccionar al menos un alumno para poder enviar el mensaje.
                        </p>
                    </div>

                    <!-- Asunto -->
                    <div>
                        <label for="modal_asunto" class="block mb-1 font-bold text-xs text-slate-700 uppercase tracking-wide">
                            Asunto del mensaje *
                        </label>
                        <input type="text" id="modal_asunto" name="asunto" required maxlength="255"
                               value="Información sobre la oferta: {{ $oferta->especialidad_requerida }} - {{ $oferta->empresa?->nombre ?? 'IES Hermenegildo Lanz' }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 bg-white"
                               placeholder="Ej. Información sobre proceso de selección o entrevista...">
                    </div>

                    <!-- Mensaje / Cuerpo -->
                    <div>
                        <label for="modal_mensaje" class="block mb-1 font-bold text-xs text-slate-700 uppercase tracking-wide">
                            Cuerpo del mensaje *
                        </label>
                        <textarea id="modal_mensaje" name="mensaje" required rows="5"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 bg-white leading-relaxed"
                                  placeholder="Escribe aquí el mensaje para los alumnos. Se enviará de forma inmediata a sus direcciones de correo electrónico..."></textarea>
                    </div>

                    <!-- Opción de Botón Interactivo / Confirmación de Propuesta -->
                    <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-3">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="incluir_confirmacion" value="1" x-model="incluirConfirmacion"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4 mt-0.5">
                            <div>
                                <span class="text-xs font-bold text-slate-800">
                                    Añadir botón interactivo de aceptación en el correo
                                </span>
                                <p class="text-[11px] text-slate-600 mt-0.5">
                                    Permite a los alumnos aceptar la propuesta con un solo clic desde su email. La respuesta se registrará automáticamente en la comunicación como aceptada.
                                </p>
                            </div>
                        </label>

                        <div x-show="incluirConfirmacion" x-transition class="pt-2 border-t border-emerald-200" style="display: none;">
                            <label for="modal_accion_texto" class="block mb-1 text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                                Texto del botón interactivo
                            </label>
                            <input type="text" id="modal_accion_texto" name="accion_texto" maxlength="100"
                                   x-model="accionTexto"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white"
                                   placeholder="Ej. Acepto la propuesta de prácticas">
                        </div>
                    </div>

                    <!-- Nota informativa -->
                    <div class="p-3 bg-indigo-50/70 border border-indigo-100 rounded-xl text-xs text-indigo-900 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="leading-relaxed">
                            Este comunicado se remitirá directamente al correo electrónico de cada alumno seleccionado y quedará guardado en sus notificaciones de la plataforma con enlace a esta oferta.
                        </p>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button type="button" @click="modalMensajeOpen = false"
                                class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="alumnosSeleccionados.length === 0"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-md shadow-indigo-600/25 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span>Enviar mensaje por email</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        @if($thisCanFormalizar && $oferta->estado !== 'cerrada')
        <!-- Modal Formalizar Prácticas -->
        <div x-show="modalFormalizarOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             style="display: none;">

            <div @click.away="modalFormalizarOpen = false"
                 class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl max-w-2xl w-full p-6 space-y-5 border border-slate-200 dark:border-slate-700 max-h-[90vh] overflow-y-auto">

                <!-- Cabecera del Modal -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-base text-slate-900 dark:text-white font-display">
                                Formalizar Oferta a Prácticas
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Confirmar asignación oficial en {{ $oferta->empresa?->nombre }}
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="modalFormalizarOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('ofertas.formalizar-practicas', $oferta) }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Alumnos a formalizar -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                Alumnos confirmados para la práctica (<span x-text="alumnosFormalizar.length"></span> de {{ $oferta->solicitudes->count() }}) *
                            </label>
                            <div class="flex items-center gap-2 text-xs">
                                <button type="button" @click="seleccionarTodosFormalizar()" class="text-emerald-600 hover:text-emerald-800 font-semibold hover:underline">
                                    Marcar todos
                                </button>
                                <span class="text-slate-300 dark:text-slate-600">|</span>
                                <button type="button" @click="deseleccionarTodosFormalizar()" class="text-slate-500 hover:text-slate-700 font-semibold hover:underline">
                                    Desmarcar todos
                                </button>
                            </div>
                        </div>

                        <div class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 divide-y divide-slate-100 dark:divide-slate-700 p-1 bg-slate-50/50 dark:bg-slate-900/40 custom-scrollbar">
                            @foreach($oferta->solicitudes as $solicitud)
                            @php
                                $alumno = $solicitud->alumno;
                                $grupoAlumno = null;
                                if ($oferta->grupos && $oferta->grupos->isNotEmpty()) {
                                    $grupoAlumno = $alumno?->grupos?->whereIn('id', $oferta->grupos->pluck('id'))->first();
                                }
                                if (!$grupoAlumno) {
                                    $grupoAlumno = $alumno?->gruposActuales()?->first() ?? $alumno?->grupos?->first() ?? $oferta->grupos->first();
                                }
                                $codigoPreview = \App\Models\Practica::generarCodigoConvenio($grupoAlumno, $oferta->empresa, $alumno);
                            @endphp
                            <label class="flex items-center gap-3 p-2.5 hover:bg-white dark:hover:bg-slate-800 rounded-lg cursor-pointer transition-colors">
                                <input type="checkbox" name="alumno_ids[]" value="{{ $solicitud->alumno_id }}"
                                       x-model="alumnosFormalizar"
                                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                                <div class="w-8 h-8 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ strtoupper(substr($alumno?->user?->name ?? 'A', 0, 1)) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                                            {{ $alumno?->user?->name ?? 'Alumno' }}
                                        </span>
                                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                            {{ $grupoAlumno?->nombre ?? 'Grupo' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Código convenio:</span>
                                        <code class="text-[11px] font-mono font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-1.5 py-0.5 rounded border border-emerald-200 dark:border-emerald-800 truncate">
                                            {{ $codigoPreview }}
                                        </code>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        <p x-show="alumnosFormalizar.length === 0" class="text-xs text-rose-600 mt-1 font-medium" style="display: none;">
                            ⚠️ Debes seleccionar al menos un alumno para formalizar la práctica.
                        </p>
                    </div>

                    <!-- Datos complementarios de la práctica -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="fecha_inicio" class="block mb-1 font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                Fecha de inicio
                            </label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio"
                                   value="{{ old('fecha_inicio', $oferta->calendarioPractica?->fecha_inicio?->format('Y-m-d') ?? date('Y-m-d')) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-xs sm:text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white dark:bg-slate-700 dark:text-white">
                        </div>
                        <div>
                            <label for="fecha_fin" class="block mb-1 font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                Fecha de finalización
                            </label>
                            <input type="date" id="fecha_fin" name="fecha_fin"
                                   value="{{ old('fecha_fin', $oferta->calendarioPractica?->fecha_fin?->format('Y-m-d') ?? date('Y-m-d', strtotime('+3 months'))) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-xs sm:text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white dark:bg-slate-700 dark:text-white">
                        </div>
                        <div>
                            <label for="horas_acumuladas" class="block mb-1 font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                Horas de la práctica <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" id="horas_acumuladas" name="horas_acumuladas" min="1" required
                                   value="{{ old('horas_acumuladas', $oferta->calendarioPractica?->horas_totales ?? '') }}"
                                   placeholder="Ej. 400"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-xs sm:text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white dark:bg-slate-700 dark:text-white">
                        </div>
                    </div>

                    @if($oferta->calendarioPractica)
                    <p class="text-[11px] text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/40 p-2 rounded-lg border border-blue-200 dark:border-blue-800/60">
                        ℹ️ <strong>Fechas y horas orientativas:</strong> Precargadas a partir del calendario estimado <em>{{ $oferta->calendarioPractica->nombre }}</em> ({{ $oferta->calendarioPractica->horas_diarias }}h/día, total {{ $oferta->calendarioPractica->horas_totales }}h). Puedes ajustarlas si las prácticas definitivas requieren valores distintos.
                    </p>
                    @endif

                    <!-- Tutor docente asignado (obligatorio) -->
                    <div>
                        <label for="tutor_docente_id" class="block mb-1 font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                            Tutor docente asignado <span class="text-rose-500">*</span>
                        </label>
                        <select id="tutor_docente_id" name="tutor_docente_id" required
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-xs sm:text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white dark:bg-slate-700 dark:text-white">
                            <option value="">-- Seleccionar profesor tutor docente --</option>
                            @foreach($profesores ?? [] as $prof)
                                <option value="{{ $prof->id }}" {{ (isset($tutorDocenteDefaultId) && $tutorDocenteDefaultId == $prof->id) || old('tutor_docente_id') == $prof->id ? 'selected' : '' }}>
                                    {{ $prof->user->name ?? 'Profesor #' . $prof->id }} ({{ $prof->especialidad ?: 'Docente' }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Es obligatorio asignar qué profesor será el tutor docente responsable del seguimiento de estas prácticas.
                        </p>
                    </div>

                    @if($oferta->empresa && $oferta->empresa->tutoresLaborales->isNotEmpty())
                    <div>
                        <label for="tutor_laboral_id" class="block mb-1 font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                            Tutor laboral de la empresa
                        </label>
                        <select id="tutor_laboral_id" name="tutor_laboral_id"
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-xs sm:text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white dark:bg-slate-700 dark:text-white">
                            <option value="">-- Asignar más adelante o primer tutor --</option>
                            @foreach($oferta->empresa->tutoresLaborales as $tutor)
                                <option value="{{ $tutor->id }}">{{ $tutor->nombre }} ({{ $tutor->puesto ?? 'Tutor' }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <!-- Aviso de consecuencias de la formalización -->
                    <div class="p-3.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl text-xs text-amber-900 dark:text-amber-200 space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Efectos de la formalización:</span>
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-amber-800 dark:text-amber-300 pl-1">
                            <li>La oferta pasará automáticamente a estado <strong>cerrada</strong>.</li>
                            <li>Se generará una <strong>práctica oficial</strong> con su correspondiente código de convenio.</li>
                            <li>Los alumnos confirmados <strong>serán retirados automáticamente de las demás ofertas</strong>.</li>
                        </ul>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" @click="modalFormalizarOpen = false"
                                class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="alumnosFormalizar.length === 0"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-md shadow-emerald-600/25 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Confirmar y formalizar prácticas</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection