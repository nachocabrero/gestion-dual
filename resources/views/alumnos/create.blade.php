<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('alumnos.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h2 class="font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight">
                    Nuevo Alumno
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium">Alta de expediente académico y usuario en el sistema</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <form method="POST" action="{{ route('alumnos.store') }}" class="space-y-6">
            @csrf

            <!-- Datos Personales Card -->
            <div class="stitch-card p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-lg font-bold font-display text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#0048FE]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Datos Personales y Acceso
                    </h3>
                    <p class="text-xs text-slate-500">Información básica del alumno para su perfil institucional</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="stitch-label">Nombre Completo *</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="stitch-input" placeholder="Ej. María García López">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="email" class="stitch-label">Correo Electrónico *</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required class="stitch-input" placeholder="alumno@ejemplo.com">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div>
                        <label for="dni" class="stitch-label">DNI / NIE *</label>
                        <input id="dni" name="dni" type="text" value="{{ old('dni') }}" required maxlength="20" class="stitch-input uppercase font-mono" placeholder="Ej. 12345678Z">
                        <x-input-error :messages="$errors->get('dni')" class="mt-1" />
                    </div>

                    <div>
                        <label for="telefono" class="stitch-label">Teléfono de Contacto</label>
                        <input id="telefono" name="telefono" type="text" value="{{ old('telefono') }}" class="stitch-input" placeholder="600 000 000">
                    </div>

                    <div>
                        <label for="password" class="stitch-label">Contraseña *</label>
                        <input id="password" name="password" type="password" required class="stitch-input" placeholder="••••••••">
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="stitch-label">Confirmar Contraseña *</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="stitch-input" placeholder="••••••••">
                    </div>

                    <div class="md:col-span-2">
                        <label for="fecha_nacimiento" class="stitch-label">Fecha de Nacimiento</label>
                        <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="{{ old('fecha_nacimiento') }}" class="stitch-input">
                    </div>

                    <div class="md:col-span-2">
                        <label for="domicilio" class="stitch-label">Domicilio Habitual</label>
                        <input id="domicilio" name="domicilio" type="text" value="{{ old('domicilio') }}" class="stitch-input" placeholder="Calle, número, piso, ciudad...">
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-center gap-3 cursor-pointer select-none">
                            <input type="checkbox" name="tiene_vehiculo_propio" value="1"
                                class="rounded border-slate-300 text-[#0048FE] focus:ring-[#0048FE]/20 shadow-sm"
                                {{ old('tiene_vehiculo_propio') ? 'checked' : '' }}>
                            <span class="text-sm font-medium text-slate-800 flex items-center gap-1.5">
                                <span>🚗</span>
                                <span>Tiene vehículo propio para desplazarse a la empresa</span>
                            </span>
                        </label>
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-center gap-3 cursor-pointer select-none">
                            <input type="checkbox" name="tiene_numero_seguridad_social" value="1"
                                class="rounded border-slate-300 text-[#0048FE] focus:ring-[#0048FE]/20 shadow-sm"
                                {{ old('tiene_numero_seguridad_social') ? 'checked' : '' }}>
                            <span class="text-sm font-medium text-slate-800 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Tengo número de la seguridad social</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label for="linkedin_url" class="stitch-label">Perfil de LinkedIn (Opcional)</label>
                        <input id="linkedin_url" name="linkedin_url" type="url" value="{{ old('linkedin_url') }}" class="stitch-input" placeholder="https://linkedin.com/in/nombre-usuario">
                    </div>

                    <div>
                        <label for="portfolio_url" class="stitch-label">Portfolio Externo / Web (Opcional)</label>
                        <input id="portfolio_url" name="portfolio_url" type="url" value="{{ old('portfolio_url') }}" class="stitch-input" placeholder="https://tu-portfolio.com">
                    </div>
                </div>
            </div>

            <!-- Datos Académicos Card -->
            <div class="stitch-card p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-lg font-bold font-display text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#0048FE]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 01-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                        Matriculación y Grupos
                    </h3>
                    <p class="text-xs text-slate-500">Asignación de grupos clase, tutor de prácticas y ciclos matriculados</p>
                </div>

                <div class="space-y-5">
                    <div>
                        <label class="stitch-label">Grupos Asignados</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                            @foreach($grupos as $grupo)
                            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white transition-colors cursor-pointer">
                                <input type="checkbox" name="grupos_ids[]" value="{{ $grupo->id }}" {{ is_array(old('grupos_ids')) && in_array($grupo->id, old('grupos_ids')) ? 'checked' : '' }} class="rounded border-slate-300 text-[#0048FE] focus:ring-[#0048FE]">
                                <div>
                                    <span class="text-sm font-bold text-slate-900 block">{{ $grupo->nombre }}</span>
                                    <span class="text-xs text-slate-500">{{ $grupo->linea->ciclo->codigo ?? '' }} • Turno {{ ucfirst($grupo->linea->turno ?? '') }}</span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="tutor_practicas_id" class="stitch-label">Tutor de Prácticas Asignado</label>
                        <select id="tutor_practicas_id" name="tutor_practicas_id" class="stitch-input">
                            <option value="">Seleccionar profesor tutor...</option>
                            @foreach(($tutores ?? $grupos->pluck('tutor')->filter(fn($t) => $t && $t->isActive())) as $tutor)
                            <option value="{{ $tutor->id }}" {{ old('tutor_practicas_id') == $tutor->id ? 'selected' : '' }}>
                                {{ $tutor->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-data="{ 
                        sinPracticas: {{ old('sin_practicas_primero') ? 'true' : 'false' }},
                        repitiendoModulos: {{ old('repitiendo_modulos_primero') ? 'true' : 'false' }}
                    }" class="pt-4 border-t border-slate-100 space-y-3">
                        <label class="stitch-label">Prácticas Realizadas en 1º Curso y Situación Académica</label>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-900 font-medium space-y-2">
                            <p class="font-bold text-slate-900 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-[#0048FE] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Criterios para la gestión de prácticas:</span>
                            </p>
                            <ul class="list-disc pl-5 space-y-1 text-slate-800 leading-relaxed">
                                <li>Si el alumno está en <strong>2º repitiendo</strong>, puede consignar las prácticas y horas de 1º curso aunque fueran de cursos anteriores.</li>
                                <li>Si está <strong class="font-bold text-amber-700">repitiendo con módulos de 1º</strong>, la normativa oficial establece que <strong class="font-bold text-rose-700">no puede realizar prácticas este año</strong>.</li>
                                <li>Si ha convalidado 1º o no realizó prácticas anteriores en este ciclo, marque la casilla correspondiente (0 horas).</li>
                            </ul>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-indigo-300 cursor-pointer transition-colors shadow-xs">
                                <input type="checkbox" name="sin_practicas_primero" value="1" x-model="sinPracticas" class="mt-0.5 rounded border-slate-400 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-white block text-sm">No ha hecho ninguna hora de prácticas en este ciclo formativo anteriormente</span>
                                    <span class="text-slate-700 dark:text-slate-300 text-xs font-medium block mt-0.5">Por convalidación de primer curso completo o acceso directo.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-amber-400 cursor-pointer transition-colors shadow-xs">
                                <input type="checkbox" name="repitiendo_modulos_primero" value="1" x-model="repitiendoModulos" class="mt-0.5 rounded border-amber-500 text-amber-600 focus:ring-amber-500 w-4 h-4">
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-white block text-sm flex items-center gap-1.5 flex-wrap">
                                        <span>Está repitiendo módulos de 1º (este año no hace prácticas)</span>
                                        <span x-show="repitiendoModulos" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 dark:bg-amber-900/60 dark:text-amber-200 border border-amber-300 dark:border-amber-700">No elegible para prácticas</span>
                                    </span>
                                    <span class="text-slate-700 dark:text-slate-300 text-xs font-medium block mt-0.5">Bloquea asignación a prácticas por módulos pendientes de 1º.</span>
                                </div>
                            </label>
                        </div>

                        <div x-show="!sinPracticas" x-transition class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label for="empresa_practicas_primero" class="stitch-label text-slate-800 dark:text-slate-100 font-bold">Empresa de Prácticas (1º)</label>
                                <input id="empresa_practicas_primero" name="empresa_practicas_primero" type="text" value="{{ old('empresa_practicas_primero') }}" class="stitch-input" placeholder="Ej. NTT Data, Everis..." :disabled="sinPracticas">
                            </div>
                            <div>
                                <label for="horas_practicas_primero" class="stitch-label text-slate-800 dark:text-slate-100 font-bold">Horas Realizadas (1º)</label>
                                <input id="horas_practicas_primero" name="horas_practicas_primero" type="number" min="0" max="2000" value="{{ old('horas_practicas_primero') }}" class="stitch-input" placeholder="Ej. 100" :disabled="sinPracticas">
                            </div>
                        </div>
                    </div>

                    <!-- Situación de Prácticas: Este año no hace prácticas -->
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <label class="stitch-label text-slate-800 font-bold">Situación de Prácticas este Curso</label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-rose-400 cursor-pointer transition-colors shadow-xs">
                            <input type="checkbox" name="no_hace_practicas_este_ano" value="1" {{ old('no_hace_practicas_este_ano') ? 'checked' : '' }} class="mt-0.5 rounded border-rose-500 text-rose-600 focus:ring-rose-500 w-4 h-4">
                            <div>
                                <span class="font-bold text-slate-900 dark:text-white block text-sm flex items-center gap-1.5 flex-wrap">
                                    <span>Este año no hace prácticas</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-900 border border-rose-300">No elegible para ofertas ni prácticas</span>
                                </span>
                                <p class="text-slate-600 dark:text-slate-300 text-xs font-medium mt-1">
                                    Casos más comunes:
                                </p>
                                <ul class="list-disc pl-5 text-slate-500 dark:text-slate-400 text-xs space-y-0.5 mt-0.5">
                                    <li>Tiene menos de 16 años en el momento de comenzar las prácticas</li>
                                    <li>No ha superado la Formación en Riesgos Laborales</li>
                                </ul>
                            </div>
                        </label>
                        <x-input-error :messages="$errors->get('no_hace_practicas_este_ano')" class="mt-1" />
                    </div>

                    <div>
                        <label class="stitch-label">Matrícula en Ciclos Formativos</label>
                        <p class="text-xs text-slate-500 mb-2">Selecciona un ciclo y especifica el curso académico para registrar la matrícula.</p>

                        <div class="flex flex-col sm:flex-row gap-2 mb-3">
                            <select id="nuevo_ciclo" class="stitch-input sm:flex-1">
                                <option value="">Seleccionar ciclo...</option>
                                @foreach($grupos->pluck('linea.ciclo')->flatten()->unique('id') as $ciclo)
                                <option value="{{ $ciclo->id }}">{{ $ciclo->codigo }} — {{ $ciclo->nombre }}</option>
                                @endforeach
                            </select>
                            <input type="text" id="nuevo_curso" placeholder="2026-2027" class="stitch-input sm:w-36" value="2026-2027">
                            <button type="button" id="btn-add-create" class="stitch-btn-secondary text-xs shrink-0">
                                + Añadir Matrícula
                            </button>
                        </div>

                        <div id="matriculas-container-create" class="space-y-2">
                            @if(is_array(old('matriculas')))
                            @foreach(old('matriculas') as $m)
                            <input type="hidden" name="matriculas[][ciclo_id]" value="{{ $m['ciclo_id'] }}">
                            <input type="hidden" name="matriculas[][curso_academico]" value="{{ $m['curso_academico'] }}">
                            @endforeach
                            @endif
                        </div>
                        <x-input-error :messages="$errors->get('matriculas')" class="mt-1" />
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('alumnos.index') }}" class="stitch-btn-secondary">
                    Cancelar
                </a>
                <button type="submit" class="stitch-btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Guardar Alumno</span>
                </button>
            </div>
        </form>
    </div>

    <script>
    document.getElementById('btn-add-create').addEventListener('click', function() {
        const cicloSelect = document.getElementById('nuevo_ciclo');
        const cursoInput = document.getElementById('nuevo_curso');
        const container = document.getElementById('matriculas-container-create');

        if (!cicloSelect.value || !cursoInput.value) {
            alert('Por favor selecciona un ciclo e indica el curso académico.');
            return;
        }

        const cicloTexto = cicloSelect.options[cicloSelect.selectedIndex].text;
        const cicloId = cicloSelect.value;
        const cursoVal = cursoInput.value;

        const tag = document.createElement('div');
        tag.className = 'flex items-center justify-between p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-sm font-medium';
        tag.innerHTML = `
            <span><strong>${cicloTexto}</strong> (Curso ${cursoVal})</span>
            <button type="button" class="text-rose-600 hover:text-rose-800 text-xs font-bold" onclick="this.parentElement.remove()">Eliminar</button>
            <input type="hidden" name="matriculas[][ciclo_id]" value="${cicloId}">
            <input type="hidden" name="matriculas[][curso_academico]" value="${cursoVal}">
        `;
        container.appendChild(tag);
    });
    </script>
</x-app-layout>