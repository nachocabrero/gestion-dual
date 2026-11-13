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

                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Alumno</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->alumno->user->name }}</p>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Empresa</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->empresa->nombre }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Tutor laboral</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->tutorLaboral->nombre ?? 'Sin asignar' }}</p>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Curso académico</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->cursoAcademico->nombre }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Fecha inicio</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->fecha_inicio->format('d/m/Y') }}</p>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Fecha fin</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->fecha_fin ? $practica->fecha_fin->format('d/m/Y') : '...' }}</p>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">Horas</h3>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $practica->horas_acumuladas }}h</p>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Convenio firmado</h3>
                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                @if($practica->convenio_firmado)
                                <span class="text-green-600 font-semibold">Sí</span>
                                @else
                                <span class="text-red-600 font-semibold">No</span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Estado</h3>
                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                @if($practica->estaEnCurso())
                                <span class="text-blue-600 font-semibold">En curso</span>
                                @elseif($practica->fecha_fin && $practica->fecha_fin < now())
                                <span class="text-gray-600">Finalizada</span>
                                @else
                                <span class="text-yellow-600">Pendiente</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-2">
                        @if(auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        <a href="{{ route('practicas.edit', $practica) }}" class="inline-flex items-center px-4 py-2 bg-yellow-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-700">Editar</a>
                        @endif
                        <a href="{{ route('practicas.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Volver</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>