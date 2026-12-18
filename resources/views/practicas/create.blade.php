<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            @if(!empty($preselectedOfertaId))
                <a href="{{ route('ofertas.show', $preselectedOfertaId) }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
            @else
                <a href="{{ route('practicas.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
            @endif
            <div>
                <h2 class="font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight">
                    {{ __('Nueva Práctica') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium">Asignación y registro de periodo de formación en empresa colaboradora</p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <div class="font-bold mb-1 flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Se encontraron errores al procesar el formulario</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(!empty($preselectedOfertaId))
            <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <div class="p-1.5 rounded-lg bg-[#0048FE] text-white">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span>Creando práctica vinculada a la <strong>Oferta de Prácticas #{{ $preselectedOfertaId }}</strong>. Al guardarla, el estado del alumno pasará automáticamente a <strong>Asignado</strong>.</span>
                </div>
                <a href="{{ route('ofertas.show', $preselectedOfertaId) }}" class="text-xs font-bold text-[#0048FE] hover:underline shrink-0">Ver oferta →</a>
            </div>
            @endif

            <div class="stitch-card p-6 sm:p-8"
                 x-data="practicaCreateForm({
                     alumnos: {{ Js::from($alumnosData) }},
                     tutores: {{ Js::from($tutoresData) }},
                     initialAlumnoIds: {{ Js::from(old('alumno_ids', $preselectedAlumnoId ? [$preselectedAlumnoId] : [])) }},
                     initialEmpresaId: '{{ old('empresa_id', $preselectedEmpresaId ?? '') }}',
                     initialTutorId: '{{ old('tutor_laboral_id', '') }}',
                     initialHoras: '{{ old('horas_acumuladas', $preselectedHorasAcumuladas ?? '') }}'
                 })">

                <form method="POST" action="{{ route('practicas.store') }}" class="space-y-6">
                    @csrf

                    @if(!empty($preselectedOfertaId))
                        <input type="hidden" name="oferta_id" value="{{ $preselectedOfertaId }}">
                    @endif

                    <div class="border-b border-slate-100 pb-4">
                        <h3 class="text-lg font-bold font-display text-slate-900">Datos Principales de la Práctica</h3>
                        <p class="text-xs text-slate-500">Selecciona el alumnado (uno o varios para práctica compartida) y la empresa receptora</p>
                    </div>

                    <!-- Alumnado Asignado -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="stitch-label !mb-0">Alumnado Asignado a la Práctica *</label>
                            <span class="text-xs text-slate-500 font-medium" x-show="selectedAlumnos.length > 0" x-text="selectedAlumnos.length + (selectedAlumnos.length === 1 ? ' alumno seleccionado' : ' alumnos seleccionados (Práctica Grupal)')"></span>
                        </div>

                        <!-- Selector para añadir alumno -->
                        <div class="flex items-center gap-2">
                            <select x-model="alumnoToAdd" @change="addAlumno(alumnoToAdd)" class="stitch-input text-sm flex-1">
                                <option value="">+ Seleccionar y añadir alumno a la práctica...</option>
                                <template x-for="al in alumnos" :key="al.id">
                                    <option :value="al.id" :disabled="selectedAlumnos.includes(String(al.id))" x-text="al.nombre + (selectedAlumnos.includes(String(al.id)) ? ' (Ya añadido)' : '')"></option>
                                </template>
                            </select>
                        </div>

                        <!-- Hidden inputs para el envío -->
                        <template x-for="id in selectedAlumnos" :key="id">
                            <input type="hidden" name="alumno_ids[]" :value="id">
                        </template>
                        <input type="hidden" name="alumno_id" :value="selectedAlumnos[0] || ''">

                        <!-- Chips / Lista de alumnos seleccionados -->
                        <div class="min-h-[52px] p-3 rounded-xl border border-slate-200 bg-slate-50/50 flex flex-wrap gap-2 items-center">
                            <template x-if="selectedAlumnos.length === 0">
                                <span class="text-xs text-slate-400 italic">No hay alumnos seleccionados. Elige al menos un alumno del desplegable superior.</span>
                            </template>
                            <template x-for="al in selectedAlumnosObjects" :key="al.id">
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200 shadow-sm text-xs font-semibold text-slate-800">
                                    <span class="w-2 h-2 rounded-full bg-[#0048FE]"></span>
                                    <span x-text="al.nombre"></span>
                                    <template x-if="al.horas_primero > 0">
                                        <span class="text-[10px] text-slate-400" x-text="'(' + al.horas_primero + 'h en 1º)'"></span>
                                    </template>
                                    <button type="button" @click="removeAlumno(al.id)" class="text-slate-400 hover:text-rose-600 ml-1 p-0.5 rounded" title="Quitar alumno">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <!-- Aviso si hay varios alumnos -->
                        <template x-if="selectedAlumnos.length > 1">
                            <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Se creará <strong>una única práctica</strong> asociada a los <strong x-text="selectedAlumnos.length"></strong> alumnos. El código de convenio generado será <code>{GRUPO}_{EMPRESA}_Varios</code>.</span>
                            </div>
                        </template>
                        @error('alumno_ids') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        @error('alumno_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        <!-- Empresa -->
                        <div>
                            <label for="empresa_id" class="stitch-label">Empresa Colaboradora *</label>
                            <select id="empresa_id" name="empresa_id" required
                                    x-model="selectedEmpresa"
                                    @change="onEmpresaChange()"
                                    class="stitch-input @error('empresa_id') border-rose-300 ring-rose-200 @enderror">
                                <option value="">Seleccionar empresa...</option>
                                @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                                @endforeach
                            </select>
                            @error('empresa_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tutor Laboral -->
                        <div>
                            <label for="tutor_laboral_id" class="stitch-label">Tutor Laboral (Empresa)</label>
                            <select id="tutor_laboral_id" name="tutor_laboral_id"
                                    x-model="selectedTutor"
                                    class="stitch-input @error('tutor_laboral_id') border-rose-300 ring-rose-200 @enderror"
                                    :disabled="!selectedEmpresa">
                                <option value="">Seleccionar tutor laboral...</option>
                                <template x-for="tutor in availableTutores" :key="tutor.id">
                                    <option :value="tutor.id" x-text="tutor.nombre"></option>
                                </template>
                            </select>
                            <template x-if="!selectedEmpresa">
                                <p class="mt-1 text-xs text-slate-400">Selecciona primero la empresa para elegir uno de sus tutores.</p>
                            </template>
                            <template x-if="selectedEmpresa && availableTutores.length === 0">
                                <p class="mt-1 text-xs text-amber-600">Esta empresa no tiene tutores laborales registrados aún.</p>
                            </template>
                            @error('tutor_laboral_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tutor Docente -->
                        <div>
                            <label for="tutor_docente_id" class="stitch-label">Tutor Docente (Profesor) *</label>
                            <select id="tutor_docente_id" name="tutor_docente_id" required
                                    class="stitch-input @error('tutor_docente_id') border-rose-300 ring-rose-200 @enderror">
                                <option value="">Seleccionar tutor docente...</option>
                                @foreach($profesores as $prof)
                                <option value="{{ $prof->id }}" {{ old('tutor_docente_id', $preselectedTutorDocenteId ?? '') == $prof->id ? 'selected' : '' }}>
                                    {{ $prof->user->name ?? 'Profesor #' . $prof->id }} ({{ $prof->especialidad ?: 'Docente' }})
                                </option>
                                @endforeach
                            </select>
                            @error('tutor_docente_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Curso Académico -->
                        <div>
                            <label for="curso_academico_id" class="stitch-label">Curso Académico *</label>
                            <select id="curso_academico_id" name="curso_academico_id" required
                                    class="stitch-input @error('curso_academico_id') border-rose-300 ring-rose-200 @enderror">
                                <option value="">Seleccionar curso...</option>
                                @foreach($cursos as $curso)
                                <option value="{{ $curso->id }}" {{ old('curso_academico_id', $curso->is_active ? $curso->id : '') == $curso->id ? 'selected' : '' }}>
                                    {{ $curso->nombre }} {{ $curso->is_active ? '(Curso Activo)' : '' }}
                                </option>
                                @endforeach
                            </select>
                            @error('curso_academico_id') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-6">
                        <div class="border-b border-slate-100 pb-4 mb-5">
                            <h3 class="text-lg font-bold font-display text-slate-900">Temporalización y Cómputo de Horas</h3>
                            <p class="text-xs text-slate-500">Fechas de estancia y horas de formación acreditadas</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <!-- Fecha Inicio -->
                            <div>
                                <label for="fecha_inicio" class="stitch-label">Fecha de Inicio *</label>
                                <input id="fecha_inicio" type="date" name="fecha_inicio" required
                                       value="{{ old('fecha_inicio', $preselectedFechaInicio ?? '') }}"
                                       class="stitch-input @error('fecha_inicio') border-rose-300 ring-rose-200 @enderror">
                                @error('fecha_inicio') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Fecha Fin -->
                            <div>
                                <label for="fecha_fin" class="stitch-label">Fecha de Finalización *</label>
                                <input id="fecha_fin" type="date" name="fecha_fin" required
                                       value="{{ old('fecha_fin', $preselectedFechaFin ?? '') }}"
                                       class="stitch-input @error('fecha_fin') border-rose-300 ring-rose-200 @enderror">
                                @error('fecha_fin') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Horas acumuladas -->
                            <div class="md:col-span-2">
                                <label for="horas_acumuladas" class="stitch-label">Horas Acumuladas en este periodo *</label>
                                <input id="horas_acumuladas" type="number" name="horas_acumuladas" required min="1"
                                       x-model="horasAcumuladas"
                                       class="stitch-input @error('horas_acumuladas') border-rose-300 ring-rose-200 @enderror">
                                @error('horas_acumuladas') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror

                                <!-- Anotación de horas y empresa de 1º curso -->
                                <div class="mt-3">
                                    <template x-if="currentAlumno">
                                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 space-y-1 text-xs">
                                            <div class="flex items-center gap-1.5 font-bold text-slate-900">
                                                <svg class="w-4 h-4 text-[#0048FE] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>Anotación de Prácticas de 1º Curso:</span>
                                            </div>
                                            <p class="leading-relaxed">
                                                El alumno realizó las prácticas de 1º en
                                                <span class="font-bold text-slate-900" x-text="currentAlumno.empresa_primero ? currentAlumno.empresa_primero : 'sin empresa registrada'"></span>,
                                                con un total de <span class="font-bold text-slate-900" x-text="currentAlumno.horas_primero + ' horas'"></span> acreditadas en 1º curso.
                                            </p>
                                            <p class="text-[11px] text-slate-500">
                                                (Este valor se ha cargado por defecto en las horas acumuladas; puedes modificarlo si esta práctica corresponde a un cómputo distinto).
                                            </p>
                                        </div>
                                    </template>
                                    <template x-if="!currentAlumno">
                                        <p class="text-xs text-slate-400 italic">
                                            Selecciona un alumno para verificar dónde realizó las prácticas en 1º curso y cargar sus horas por defecto.
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Convenio firmado -->
                            <div class="md:col-span-2 pt-2">
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer hover:bg-slate-100/50 transition-colors">
                                    <input type="checkbox" name="convenio_firmado" value="1" {{ old('convenio_firmado') ? 'checked' : '' }}
                                           class="w-4 h-4 rounded text-[#0048FE] focus:ring-[#0048FE] border-slate-300">
                                    <div>
                                        <span class="text-xs font-bold text-slate-900 block">Convenio y Acuerdo de Colaboración Firmado</span>
                                        <span class="text-[11px] text-slate-500 block">Marcar si la empresa y el centro ya han formalizado el anexo correspondiente</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        @if(!empty($preselectedOfertaId))
                            <a href="{{ route('ofertas.show', $preselectedOfertaId) }}" class="stitch-btn-secondary">
                                Cancelar
                            </a>
                        @else
                            <a href="{{ route('practicas.index') }}" class="stitch-btn-secondary">
                                Cancelar
                            </a>
                        @endif
                        <button type="submit" class="stitch-btn-primary">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Registrar Práctica
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    function practicaCreateForm(config) {
        var rawInitial = config.initialAlumnoIds || [];
        if (!Array.isArray(rawInitial)) {
            rawInitial = rawInitial ? [rawInitial] : [];
        }
        var initialAlumnos = rawInitial.map(function(id) { return String(id); }).filter(Boolean);

        return {
            alumnos: config.alumnos || [],
            tutores: config.tutores || [],
            selectedAlumnos: initialAlumnos,
            alumnoToAdd: '',
            selectedEmpresa: config.initialEmpresaId ? String(config.initialEmpresaId) : '',
            selectedTutor: config.initialTutorId ? String(config.initialTutorId) : '',
            horasAcumuladas: config.initialHoras !== '' ? Number(config.initialHoras) : '',
            horasIniciadasManualmente: config.initialHoras !== '',

            init() {
                if (this.selectedAlumnos.length > 0 && !this.horasIniciadasManualmente) {
                    this.syncAlumnoHoras();
                }
            },

            addAlumno(id) {
                if (!id) return;
                id = String(id);
                if (!this.selectedAlumnos.includes(id)) {
                    this.selectedAlumnos.push(id);
                    if (this.selectedAlumnos.length === 1 && !this.horasIniciadasManualmente) {
                        this.syncAlumnoHoras();
                    }
                }
                this.alumnoToAdd = '';
            },

            removeAlumno(id) {
                id = String(id);
                this.selectedAlumnos = this.selectedAlumnos.filter(function(a) { return a !== id; });
                if (this.selectedAlumnos.length > 0 && !this.horasIniciadasManualmente) {
                    this.syncAlumnoHoras();
                }
            },

            get selectedAlumnosObjects() {
                var self = this;
                return this.selectedAlumnos.map(function(id) {
                    return self.alumnos.find(function(a) { return String(a.id) === String(id); }) || { id: id, nombre: 'Alumno #' + id, horas_primero: 0, empresa_primero: '' };
                });
            },

            get currentAlumno() {
                if (this.selectedAlumnos.length === 0) return null;
                var firstId = this.selectedAlumnos[0];
                return this.alumnos.find(function(a) {
                    return String(a.id) === String(firstId);
                }) || null;
            },

            get availableTutores() {
                var empId = this.selectedEmpresa;
                if (!empId) return [];
                return this.tutores.filter(function(t) {
                    return String(t.empresa_id) === String(empId);
                });
            },

            syncAlumnoHoras() {
                var al = this.currentAlumno;
                if (al && Number(al.horas_primero || 0) > 0) {
                    this.horasAcumuladas = Number(al.horas_primero);
                } else {
                    this.horasAcumuladas = '';
                }
            },

            onEmpresaChange() {
                var tutores = this.availableTutores;
                var currentTutor = this.selectedTutor;
                var exists = tutores.some(function(t) {
                    return String(t.id) === String(currentTutor);
                });
                if (!exists) {
                    this.selectedTutor = '';
                }
            }
        };
    }
    </script>
    @endpush
</x-app-layout>