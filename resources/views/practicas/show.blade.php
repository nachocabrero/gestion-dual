<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Detalle de Práctica') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    @if(session('success'))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if($practica->faltanHoras())
                    <div class="mb-5 p-4 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <p class="font-extrabold text-sm text-rose-950 flex items-center gap-1.5">
                                <span>⚠️ Práctica con 0 horas registradas — Solucionar cuanto antes</span>
                            </p>
                            <p class="text-xs text-rose-900">
                                No se permiten prácticas con 0h. El tutor docente o la coordinación debe indicar el número de horas correspondiente cuanto antes.
                            </p>
                        </div>
                        @if($practica->puedeEditarse() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        <a href="{{ route('practicas.edit', $practica) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-rose-600 text-white hover:bg-rose-700 shadow-sm shrink-0">
                            Corregir horas →
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($practica->convenio_firmado)
                    <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold flex items-center gap-2">
                        <span>🔒 Convenio firmado: esta práctica queda bloqueada y ya no puede editarse.</span>
                    </div>
                    @endif

                    @php
                        $codigoConv = $practica->codigo_convenio ?: \App\Models\Practica::generarCodigoConvenioParaPractica($practica);
                    @endphp
                    <div class="mb-5 p-4 rounded-xl bg-slate-50 dark:bg-slate-700/40 border border-slate-200 dark:border-slate-600 flex flex-col sm:flex-row sm:items-center justify-between gap-3" x-data="{ copiado: false }">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Código de Convenio</h3>
                            <p class="text-base font-mono font-bold text-slate-900 dark:text-white mt-0.5 select-all">
                                {{ $codigoConv }}
                            </p>
                        </div>
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ $codigoConv }}'); copiado = true; setTimeout(() => copiado = false, 2000)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#0048FE] text-white hover:bg-blue-700 transition-colors shadow-sm self-start sm:self-auto">
                            <svg x-show="!copiado" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                            <svg x-show="copiado" class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="copiado ? '¡Código copiado!' : 'Copiar código de convenio'"></span>
                        </button>
                    </div>

                    <div class="space-y-5">
                        <!-- Alumno(s) y Curso -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                @if($practica->alumnos && $practica->alumnos->count() > 1)
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alumnos asignados ({{ $practica->alumnos->count() }})</h3>
                                <div class="mt-1.5 space-y-1.5">
                                    @foreach($practica->alumnos as $al)
                                    <div class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        <span class="w-2 h-2 rounded-full bg-[#0048FE] shrink-0"></span>
                                        <a href="{{ route('alumnos.show', $al) }}" class="text-[#0048FE] hover:underline">
                                            {{ $al->user->name ?? ('Alumno #' . $al->id) }}
                                        </a>
                                        @if($al->tutorPracticas)
                                        <span class="text-xs font-normal text-gray-500">({{ $al->tutorPracticas->name }})</span>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                                @else
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alumno</h3>
                                <p class="text-base font-semibold text-gray-900 dark:text-gray-100 mt-0.5">
                                    @if($practica->alumno)
                                    <a href="{{ route('alumnos.show', $practica->alumno) }}" class="text-[#0048FE] hover:underline">
                                        {{ $practica->alumno->user->name ?? 'Alumno eliminado' }}
                                    </a>
                                    @else
                                    <span class="text-gray-400">Alumno eliminado</span>
                                    @endif
                                </p>
                                @endif
                            </div>
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Curso académico</h3>
                                <p class="text-base font-semibold text-gray-900 dark:text-gray-100 mt-0.5">{{ $practica->cursoAcademico->nombre }}</p>
                            </div>
                        </div>

                        <!-- Bloque Empresa y Responsable Legal -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-[#0048FE]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Empresa Colaboradora y Responsable</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50/60 dark:bg-slate-700/30 p-3.5 rounded-xl border border-slate-100 dark:border-slate-700">
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Empresa</h3>
                                    <p class="text-sm font-bold text-gray-900 dark:text-gray-100 mt-0.5">{{ $practica->empresa->nombre }}</p>
                                    @if($practica->empresa->cif)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-0.5">CIF: {{ $practica->empresa->cif }}</p>
                                    @endif
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Persona responsable</h3>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-0.5">
                                        {{ $practica->empresa?->responsable_nombre ?: 'No especificado' }}
                                    </p>
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">DNI responsable de empresa</h3>
                                    <p class="text-sm font-semibold font-mono text-gray-900 dark:text-gray-100 mt-0.5">
                                        {{ $practica->empresa?->responsable_dni ?: 'No especificado' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Bloque Tutor Laboral -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Tutoría Laboral</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/60 dark:bg-slate-700/30 p-3.5 rounded-xl border border-slate-100 dark:border-slate-700">
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Tutor laboral asignado</h3>
                                    <p class="text-sm font-bold text-gray-900 dark:text-gray-100 mt-0.5">
                                        {{ $practica->tutorLaboral?->nombre ?: 'Sin asignar' }}
                                    </p>
                                    @if($practica->tutorLaboral?->email)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $practica->tutorLaboral->email }}</p>
                                    @endif
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">DNI del tutor laboral</h3>
                                    <p class="text-sm font-semibold font-mono text-gray-900 dark:text-gray-100 mt-0.5">
                                        {{ $practica->tutorLaboral?->dni ?: 'No especificado' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Bloque Tutor Docente -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                                <span>Tutoría Docente del Centro</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/60 dark:bg-slate-700/30 p-3.5 rounded-xl border border-slate-100 dark:border-slate-700">
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Tutor docente asignado</h3>
                                    <p class="text-sm font-bold text-gray-900 dark:text-gray-100 mt-0.5">
                                        {{ $practica->tutorDocente?->user?->name ?: 'Sin asignar' }}
                                    </p>
                                    @if($practica->tutorDocente?->especialidad)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $practica->tutorDocente->especialidad }}</p>
                                    @endif
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Correo electrónico</h3>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-0.5">
                                        @if($practica->tutorDocente?->user?->email)
                                            <a href="mailto:{{ $practica->tutorDocente->user->email }}" class="text-[#0048FE] hover:underline">
                                                {{ $practica->tutorDocente->user->email }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Fechas y Horas -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Fecha inicio</h3>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-0.5">{{ $practica->fecha_inicio->format('d/m/Y') }}</p>
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Fecha fin</h3>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-0.5">{{ $practica->fecha_fin ? $practica->fecha_fin->format('d/m/Y') : '...' }}</p>
                                </div>
                                <div>
                                    <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Horas acumuladas</h3>
                                    @if($practica->faltanHoras())
                                        <p class="text-sm font-extrabold text-rose-700 mt-0.5">
                                            0h <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] bg-rose-100 text-rose-800 border border-rose-300">Sin horas • Corregir cuanto antes</span>
                                        </p>
                                    @else
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-0.5">{{ $practica->horas_acumuladas }}h</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="pt-2">
                            <div>
                                <h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Convenio firmado</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100 mt-0.5">
                                    @if($practica->convenio_firmado)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Sí</span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">No</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center gap-2 flex-wrap">
                        @if($practica->puedeEditarse() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        <a href="{{ route('practicas.edit', $practica) }}" class="inline-flex items-center px-4 py-2 bg-yellow-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-700">Editar</a>
                        @endif
                        @if(auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO))
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Volver</a>
                        @else
                        <a href="{{ route('practicas.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Volver</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>