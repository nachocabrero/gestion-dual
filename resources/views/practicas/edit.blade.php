<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Editar Práctica') }}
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

                    <form method="POST" action="{{ route('practicas.update', $practica) }}">
                        @csrf
                        @method('PUT')

                        <!-- Alumnos Asignados -->
                        <div class="mb-5 space-y-3" x-data="{
                            alumnos: {{ Js::from($alumnosData) }},
                            selectedAlumnos: {{ Js::from(old('alumno_ids', $assignedAlumnoIds ?? [$practica->alumno_id])) }}.map(String),
                            alumnoToAdd: '',
                            addAlumno(id) {
                                if (!id) return;
                                id = String(id);
                                if (!this.selectedAlumnos.includes(id)) {
                                    this.selectedAlumnos.push(id);
                                }
                                this.alumnoToAdd = '';
                            },
                            removeAlumno(id) {
                                id = String(id);
                                this.selectedAlumnos = this.selectedAlumnos.filter(a => a !== id);
                            },
                            get selectedAlumnosObjects() {
                                var self = this;
                                return this.selectedAlumnos.map(function(id) {
                                    return self.alumnos.find(function(a) { return String(a.id) === String(id); }) || { id: id, nombre: 'Alumno #' + id };
                                });
                            }
                        }">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Alumnado Asignado a la Práctica *</label>
                                <span class="text-xs text-slate-500 font-medium" x-show="selectedAlumnos.length > 0" x-text="selectedAlumnos.length + (selectedAlumnos.length === 1 ? ' alumno' : ' alumnos (Práctica Grupal)')"></span>
                            </div>

                            <div class="flex items-center gap-2">
                                <select x-model="alumnoToAdd" @change="addAlumno(alumnoToAdd)" class="mt-1 block w-full border rounded px-3 py-2 text-sm">
                                    <option value="">+ Seleccionar y añadir alumno a la práctica...</option>
                                    <template x-for="al in alumnos" :key="al.id">
                                        <option :value="al.id" :disabled="selectedAlumnos.includes(String(al.id))" x-text="al.nombre + (selectedAlumnos.includes(String(al.id)) ? ' (Ya añadido)' : '')"></option>
                                    </template>
                                </select>
                            </div>

                            <!-- Hidden inputs -->
                            <template x-for="id in selectedAlumnos" :key="id">
                                <input type="hidden" name="alumno_ids[]" :value="id">
                            </template>
                            <input type="hidden" name="alumno_id" :value="selectedAlumnos[0] || ''">

                            <!-- Chips -->
                            <div class="min-h-[52px] p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-700/30 flex flex-wrap gap-2 items-center">
                                <template x-if="selectedAlumnos.length === 0">
                                    <span class="text-xs text-slate-400 italic">No hay alumnos seleccionados. Elige al menos un alumno del desplegable superior.</span>
                                </template>
                                <template x-for="al in selectedAlumnosObjects" :key="al.id">
                                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 shadow-sm text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        <span class="w-2 h-2 rounded-full bg-[#0048FE]"></span>
                                        <span x-text="al.nombre"></span>
                                        <button type="button" @click="removeAlumno(al.id)" class="text-slate-400 hover:text-rose-600 ml-1 p-0.5 rounded" title="Quitar alumno">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>

                            <template x-if="selectedAlumnos.length > 1">
                                <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs flex items-center gap-2">
                                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Práctica con varios alumnos. El código de convenio generado será <code>{GRUPO}_{EMPRESA}_Varios</code>.</span>
                                </div>
                            </template>
                        </div>

                        <!-- Empresa -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Empresa</label>
                            <select name="empresa_id" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                                @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}" {{ old('empresa_id', $practica->empresa_id) == $empresa->id ? 'selected' : '' }}>{{ $empresa->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Tutor laboral -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tutor laboral</label>
                            <select name="tutor_laboral_id" class="mt-1 block w-full border rounded px-3 py-2 text-sm">
                                <option value="">Sin asignar</option>
                                @foreach($tutores as $tutor)
                                <option value="{{ $tutor->id }}" {{ old('tutor_laboral_id', $practica->tutor_laboral_id) == $tutor->id ? 'selected' : '' }}>{{ $tutor->nombre }} ({{ $tutor->empresa->nombre }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Tutor docente -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tutor docente *</label>
                            <select name="tutor_docente_id" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                                <option value="">Seleccionar tutor docente...</option>
                                @foreach($profesores as $prof)
                                <option value="{{ $prof->id }}" {{ old('tutor_docente_id', $practica->tutor_docente_id) == $prof->id ? 'selected' : '' }}>
                                    {{ $prof->user->name ?? 'Profesor #' . $prof->id }} ({{ $prof->especialidad ?: 'Docente' }})
                                </option>
                                @endforeach
                            </select>
                            @error('tutor_docente_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Curso académico -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Curso académico</label>
                            <select name="curso_academico_id" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                                @foreach($cursos as $curso)
                                <option value="{{ $curso->id }}" {{ old('curso_academico_id', $practica->curso_academico_id) == $curso->id ? 'selected' : '' }}>{{ $curso->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Fechas -->
                        <div class="mb-4 grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha inicio</label>
                                <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', $practica->fecha_inicio->format('Y-m-d')) }}" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha fin</label>
                                <input type="date" name="fecha_fin" value="{{ old('fecha_fin', $practica->fecha_fin?->format('Y-m-d')) }}" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                            </div>
                        </div>

                        <!-- Horas -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Horas acumuladas *</label>
                            <input type="number" name="horas_acumuladas" value="{{ old('horas_acumuladas', $practica->horas_acumuladas) }}" min="1" class="mt-1 block w-full border rounded px-3 py-2 text-sm" required>
                        </div>

                        <!-- Convenio -->
                        <div class="mb-4">
                            <label class="flex items-center">
                                <input type="checkbox" name="convenio_firmado" value="1" {{ old('convenio_firmado', $practica->convenio_firmado) ? 'checked' : '' }} class="mr-2">
                                <span class="text-sm text-gray-700 dark:text-gray-300">Convenio firmado</span>
                            </label>
                        </div>

                        <div class="flex gap-2">
                            <x-primary-button>Actualizar</x-primary-button>
                            <a href="{{ route('practicas.show', $practica) }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>