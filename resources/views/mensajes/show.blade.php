<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                    @if($esAdminOCoordinador)
                    <a href="{{ route('mensajes.index') }}" class="hover:text-[#0048FE] transition-colors">Mensajería</a>
                    @else
                    <a href="{{ route('notificaciones.index') }}" class="hover:text-[#0048FE] transition-colors">Notificaciones</a>
                    @endif
                    <span>/</span>
                    <span class="text-slate-800 font-semibold">Comunicado</span>
                </div>
                <h2 class="font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight">
                    {{ $mensaje->asunto }}
                </h2>
            </div>
            <div class="flex items-center gap-2">
                @if($esAdminOCoordinador)
                <a href="{{ route('mensajes.index') }}" class="stitch-btn-secondary text-xs font-semibold">
                    ← Historial
                </a>
                <a href="{{ route('mensajes.create') }}" class="stitch-btn-primary inline-flex items-center gap-1.5 text-xs font-semibold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Nuevo mensaje</span>
                </a>
                @else
                <a href="{{ route('notificaciones.index') }}" class="stitch-btn-secondary text-xs font-semibold">
                    ← Volver a Notificaciones
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        <!-- Card Principal con el Mensaje -->
        <div class="stitch-card p-6 sm:p-8">
            <!-- Encabezado del Comunicado -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    @if($mensaje->remitente?->avatar_url)
                        <img src="{{ asset('storage/' . $mensaje->remitente->avatar_url) }}" alt="{{ $mensaje->remitente->name }}" class="w-12 h-12 rounded-2xl object-cover shadow-sm border border-slate-200 shrink-0">
                    @else
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#0048FE] to-cyan-500 text-white flex items-center justify-center font-bold text-base shadow-md shrink-0">
                            {{ strtoupper(substr($mensaje->remitente->name ?? 'U', 0, 1)) }}
                        </div>
                    @endif

                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $mensaje->remitente->name ?? 'Usuario del Centro' }}</div>
                        <div class="text-xs text-slate-400">
                            {{ $mensaje->remitente->email ?? '' }} · {{ $mensaje->created_at->format('d/m/Y \a \l\a\s H:i') }} ({{ $mensaje->created_at->diffForHumans() }})
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if($mensaje->tiene_accion)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Acción: {{ $mensaje->accion_texto ?? 'Acepto la propuesta' }}</span>
                    </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold
                        @if($mensaje->tipo_destinatario === 'grupos') bg-blue-50 text-blue-700 border border-blue-200
                        @elseif($mensaje->tipo_destinatario === 'alumnos_grupo') bg-amber-50 text-amber-700 border border-amber-200
                        @elseif($mensaje->tipo_destinatario === 'profesores_ciclos') bg-purple-50 text-purple-700 border border-purple-200
                        @else bg-emerald-50 text-emerald-700 border border-emerald-200 @endif">
                        <span>Audiencia:</span>
                        <strong><x-destinatarios-mensaje :destinatarios="$mensaje->resumen_destinatarios" /></strong>
                    </span>
                </div>
            </div>

            <!-- Cuerpo del Mensaje -->
            <div class="py-6 sm:py-8">
                <div class="prose max-w-none text-slate-800 text-base leading-relaxed whitespace-pre-line bg-slate-50/60 rounded-2xl p-6 border border-slate-100">
                    {!! nl2br(e($mensaje->cuerpo)) !!}
                </div>
            </div>

            <!-- Bloque interactivo si el usuario destinatario debe responder -->
            @if($mensaje->tiene_accion && isset($miParticipacion))
            <div class="mb-6 p-5 rounded-2xl border @if($miParticipacion->pivot->respuesta === 'aceptada') bg-emerald-50/60 border-emerald-200 @else bg-indigo-50/60 border-indigo-200 @endif">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl @if($miParticipacion->pivot->respuesta === 'aceptada') bg-emerald-100 text-emerald-600 @else bg-indigo-100 text-indigo-600 @endif flex items-center justify-center shrink-0">
                            @if($miParticipacion->pivot->respuesta === 'aceptada')
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            @else
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                            @endif
                        </div>
                        <div>
                            @if($miParticipacion->pivot->respuesta === 'aceptada')
                                <h4 class="text-sm font-bold text-emerald-950">¡Propuesta aceptada!</h4>
                                <p class="text-xs text-emerald-700 mt-0.5">
                                    Has confirmado tu aceptación el {{ \Carbon\Carbon::parse($miParticipacion->pivot->respondido_at)->format('d/m/Y \a \l\a\s H:i') }}.
                                </p>
                            @else
                                <h4 class="text-sm font-bold text-indigo-950">Confirmación requerida</h4>
                                <p class="text-xs text-indigo-700 mt-0.5">
                                    El remitente solicita tu confirmación. Puedes aceptarla directamente desde aquí o mediante el correo electrónico recibido.
                                </p>
                            @endif
                        </div>
                    </div>

                    @if($miParticipacion->pivot->respuesta !== 'aceptada')
                    <form action="{{ route('mensajes.responder', $mensaje) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/25 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ $mensaje->accion_texto ?? 'Acepto la propuesta de prácticas' }}</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endif

            <!-- Pie del comunicado con nota RGPD -->
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-400">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Comunicado oficial del IES Hermenegildo Lanz · Conforme a la normativa de protección de datos.</span>
                </div>
                <div class="text-[11px] text-slate-400">
                    ID Referencia: #COM-{{ str_pad($mensaje->id, 5, '0', STR_PAD_LEFT) }}
                </div>
            </div>
        </div>

        <!-- Panel de Seguimiento de Lecturas y Respuestas (visible para coordinador dual, admin y remitente del comunicado) -->
        @if($puedeVerSeguimiento ?? $esAdminOCoordinador)
        @php
            $total = $mensaje->destinatarios->count();
            $leidos = $mensaje->destinatarios->filter(fn($u) => $u->pivot->leido_at !== null)->count();
            $pctLeidos = $total > 0 ? round(($leidos / $total) * 100) : 0;
            $aceptados = $mensaje->destinatarios->filter(fn($u) => $u->pivot->respuesta === 'aceptada')->count();
            $pctAceptados = $total > 0 ? round(($aceptados / $total) * 100) : 0;
        @endphp

        <div class="stitch-card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100 mb-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Seguimiento de Entrega y Lecturas@if($mensaje->tiene_accion) y Respuestas@endif</h3>
                    <p class="text-xs text-slate-500">Comprueba qué personas han accedido al comunicado @if($mensaje->tiene_accion) y su estado de aceptación @else y en qué momento @endif</p>
                </div>
                <div class="flex items-center gap-6 flex-wrap">
                    @if($mensaje->tiene_accion)
                    <div class="text-right">
                        <div class="text-sm font-bold text-slate-900">{{ $aceptados }} de {{ $total }} aceptadas</div>
                        <div class="text-xs font-semibold text-emerald-600">{{ $pctAceptados }}% tasa de aceptación</div>
                    </div>
                    @endif
                    <div class="text-right">
                        <div class="text-sm font-bold text-slate-900">{{ $leidos }} de {{ $total }} leídos</div>
                        <div class="text-xs font-semibold text-blue-600">{{ $pctLeidos }}% tasa de lectura</div>
                    </div>
                    <div class="w-14 h-14 relative flex items-center justify-center">
                        <svg class="w-14 h-14 transform -rotate-90">
                            <circle cx="28" cy="28" r="22" stroke="currentColor" stroke-width="4" class="text-slate-100" fill="transparent"/>
                            <circle cx="28" cy="28" r="22" stroke="currentColor" stroke-width="4" class="@if($mensaje->tiene_accion) text-emerald-500 @else text-blue-500 @endif" fill="transparent"
                                    stroke-dasharray="138" stroke-dashoffset="{{ 138 - (138 * ($mensaje->tiene_accion ? $pctAceptados : $pctLeidos) / 100) }}"/>
                        </svg>
                        <span class="absolute text-xs font-bold text-slate-800">{{ $mensaje->tiene_accion ? $pctAceptados : $pctLeidos }}%</span>
                    </div>
                </div>
            </div>

            <!-- Tabla de Destinatarios y Estado (con scroll horizontal protegido) -->
            <div class="overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full text-left border-collapse min-w-[550px]">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 min-w-[160px]">Destinatario</th>
                            <th class="py-3 px-4 min-w-[160px]">Email</th>
                            <th class="py-3 px-4 text-center min-w-[120px]">Estado de lectura</th>
                            @if($mensaje->tiene_accion)
                            <th class="py-3 px-4 text-center min-w-[150px]">Respuesta a propuesta</th>
                            @endif
                            <th class="py-3 px-4 text-right min-w-[110px]">Fecha de lectura</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach($mensaje->destinatarios as $destinatario)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 flex items-center gap-3">
                                @if($destinatario->avatar_url)
                                    <img src="{{ asset('storage/' . $destinatario->avatar_url) }}" alt="{{ $destinatario->name }}" class="w-7 h-7 rounded-lg object-cover">
                                @else
                                    <div class="w-7 h-7 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center text-xs font-bold">
                                        {{ strtoupper(substr($destinatario->name, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="font-semibold text-slate-900 text-xs">{{ $destinatario->name }}</span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-500">
                                {{ $destinatario->email }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($destinatario->pivot->leido_at)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Leído</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Pendiente</span>
                                </span>
                                @endif
                            </td>
                            @if($mensaje->tiene_accion)
                            <td class="py-3 px-4 text-center">
                                @if($destinatario->pivot->respuesta === 'aceptada')
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Aceptada</span>
                                        </span>
                                        @if($destinatario->pivot->respondido_at)
                                        <span class="text-[10px] text-slate-400 mt-0.5">
                                            {{ \Carbon\Carbon::parse($destinatario->pivot->respondido_at)->format('d/m/Y H:i') }}
                                        </span>
                                        @endif
                                    </div>
                                @elseif($destinatario->pivot->respuesta)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($destinatario->pivot->respuesta) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        <svg class="w-3 h-3 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Sin responder</span>
                                    </span>
                                @endif
                            </td>
                            @endif
                            <td class="py-3 px-4 text-right text-xs text-slate-500">
                                @if($destinatario->pivot->leido_at)
                                    <span class="font-medium text-slate-700">{{ \Carbon\Carbon::parse($destinatario->pivot->leido_at)->format('d/m/Y H:i') }}</span>
                                    <span class="text-[10px] text-slate-400">({{ \Carbon\Carbon::parse($destinatario->pivot->leido_at)->diffForHumans() }})</span>
                                @else
                                    <span class="text-slate-300 italic">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
