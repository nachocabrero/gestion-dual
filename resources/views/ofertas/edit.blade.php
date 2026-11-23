<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Editar Oferta de Prácticas') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    @if($errors->any())
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form method="POST" action="{{ route('ofertas.update', $oferta) }}">
                        @csrf
                        @method('PUT')

                        <!-- Empresa -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Empresa *</label>
                            <select name="empresa_id" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                                <option value="">Seleccionar empresa...</option>
                                @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}" {{ old('empresa_id', $oferta->empresa_id) == $empresa->id ? 'selected' : '' }}>{{ $empresa->nombre }}</option>
                                @endforeach
                            </select>
                            @error('empresa_id') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <!-- Especialidad requerida -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Especialidad requerida *</label>
                            <input type="text" name="especialidad_requerida" value="{{ old('especialidad_requerida', $oferta->especialidad_requerida) }}" maxlength="100" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                            @error('especialidad_requerida') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <!-- Número de alumnos -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Número de alumnos *</label>
                            <input type="number" name="num_alumnos" value="{{ old('num_alumnos', $oferta->num_alumnos) }}" min="1" max="20" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                            @error('num_alumnos') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <!-- Grupos a los que va dirigida -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Grupo(s) a los que va dirigida</label>
                            <select name="grupo_ids[]" multiple size="6" class="mt-1 block w-full border rounded px-3 py-2 text-sm">
                                @foreach($grupos as $grupo)
                                <option value="{{ $grupo->id }}" {{ in_array($grupo->id, old('grupo_ids', $oferta->grupos->pluck('id')->all())) ? 'selected' : '' }}>
                                    {{ $grupo->nombre ?: ('Grupo ' . $grupo->numero) }}
                                </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Mantén Ctrl (o Cmd) pulsado para seleccionar varios grupos.</p>
                            @error('grupo_ids') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <!-- Descripción -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descripción</label>
                            <textarea name="descripcion" rows="4" maxlength="2000" class="mt-1 block w-full border rounded px-3 py-2 text-sm">{{ old('descripcion', $oferta->descripcion) }}</textarea>
                            @error('descripcion') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <!-- Calendario estimado de prácticas -->
                        <div class="mb-5 p-4 rounded-xl bg-blue-50/90 border border-blue-200 shadow-sm">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-[#0048FE] text-white shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </span>
                                <label class="block text-sm font-bold text-slate-900">Calendario estimado de prácticas</label>
                            </div>
                            <div class="p-3 bg-white rounded-lg border border-blue-200 mb-3 text-xs text-slate-800 leading-relaxed shadow-xs">
                                <span class="font-bold text-blue-900">Aviso importante:</span> Este es el <strong>calendario estimado</strong> para la oferta. Las fechas de inicio/fin y dedicación horaria son una previsión y <strong>pueden sufrir cambios o adaptarse al formalizar las prácticas</strong> definitivas con el alumno.
                            </div>
                            <select name="calendario_practica_id" class="block w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white text-slate-900 shadow-sm focus:border-[#0048FE] focus:ring-2 focus:ring-[#0048FE]/20">
                                <option value="">-- Sin calendario estimado asignado --</option>
                                @foreach($calendarios as $cal)
                                <option value="{{ $cal->id }}" {{ old('calendario_practica_id', $oferta->calendario_practica_id) == $cal->id ? 'selected' : '' }}>
                                    {{ $cal->nombre }} ({{ $cal->fecha_inicio?->format('d/m/Y') }} – {{ $cal->fecha_fin?->format('d/m/Y') }} · {{ $cal->horas_diarias }}h/día · {{ $cal->horas_totales }}h totales)
                                </option>
                                @endforeach
                            </select>
                            @error('calendario_practica_id') <span class="text-rose-600 text-xs font-semibold">{{ $message }}</span> @enderror
                        </div>

                        <!-- Estado -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Estado *</label>
                            <select name="estado" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                                <option value="abierta" {{ in_array(old('estado', $oferta->estado), ['abierta', 'activa']) ? 'selected' : '' }}>Abierta (visible para profesores y alumnos de grupos asignados)</option>
                                <option value="pendiente" {{ old('estado', $oferta->estado) === 'pendiente' ? 'selected' : '' }}>Pendiente (visible solo para profesores)</option>
                                <option value="solicitada" {{ old('estado', $oferta->estado) === 'solicitada' ? 'selected' : '' }}>Solicitada (visible solo para profesores y alumnos asignados)</option>
                                <option value="cerrada" {{ old('estado', $oferta->estado) === 'cerrada' ? 'selected' : '' }}>Cerrada (todas las plazas convertidas en prácticas)</option>
                            </select>
                            @error('estado') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex gap-2">
                            <x-primary-button>Guardar</x-primary-button>
                            <a href="{{ route('ofertas.show', $oferta) }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>