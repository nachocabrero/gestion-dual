<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('calendarios-practicas.index', ['curso_academico_id' => $cursoId]) }}" class="text-slate-400 hover:text-slate-600 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white leading-tight">
                Nuevo Calendario de Prácticas
            </h1>
        </div>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto">
        <div class="stitch-card p-6 sm:p-8">
            <div class="mb-6 pb-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Definir plantilla de calendario</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Crea un calendario de prácticas con la previsión de fechas y horas para que los profesores y empresas puedan seleccionarlo en las ofertas de este curso escolar.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-6 p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-xl text-rose-800 dark:text-rose-300 text-xs">
                    <p class="font-bold mb-1">Por favor revisa los errores:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('calendarios-practicas.store') }}" class="space-y-5">
                @csrf

                <!-- Curso Académico -->
                <div>
                    <label for="curso_academico_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Curso Académico *
                    </label>
                    <select id="curso_academico_id" name="curso_academico_id" required class="stitch-input w-full text-sm bg-white dark:bg-slate-800">
                        @foreach($cursos as $c)
                            <option value="{{ $c->id }}" {{ (string)old('curso_academico_id', $cursoId) === (string)$c->id ? 'selected' : '' }}>
                                Curso {{ $c->nombre }} {{ $c->is_active ? '(actual)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Nombre -->
                <div>
                    <label for="nombre" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Nombre del calendario *
                    </label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" required maxlength="150" placeholder="Ej. 2º DAW - Periodo Ordinario Marzo/Junio" class="stitch-input w-full text-sm">
                    <p class="text-[11px] text-slate-400 mt-1">Un nombre identificativo claro para que se reconozca al crear la oferta.</p>
                </div>

                <!-- Fechas: Inicio y Fin -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fecha_inicio" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Fecha de Comienzo *
                        </label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio', now()->format('Y-m-d')) }}" required class="stitch-input w-full text-sm">
                    </div>
                    <div>
                        <label for="fecha_fin" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Fecha de Fin *
                        </label>
                        <input type="date" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin', now()->addMonths(3)->format('Y-m-d')) }}" required class="stitch-input w-full text-sm">
                    </div>
                </div>

                <!-- Horas: Diarias y Totales -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="horas_diarias" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Horas Diarias Estimadas *
                        </label>
                        <div class="relative">
                            <input type="number" id="horas_diarias" name="horas_diarias" value="{{ old('horas_diarias', '7.0') }}" step="0.5" min="0.5" max="24" required class="stitch-input w-full text-sm pr-14">
                            <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs text-slate-400 font-semibold">h/día</span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Jornada habitual (ej. 7h o 8h diarias).</p>
                    </div>
                    <div>
                        <label for="horas_totales" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Total de Horas a Echar *
                        </label>
                        <div class="relative">
                            <input type="number" id="horas_totales" name="horas_totales" value="{{ old('horas_totales', 370) }}" min="1" max="2000" required class="stitch-input w-full text-sm pr-16 font-mono font-semibold">
                            <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs text-slate-400 font-semibold">horas</span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Total de horas exigidas (ej. 370h o 500h).</p>
                    </div>
                </div>

                <!-- Descripción / Observaciones -->
                <div>
                    <label for="descripcion" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Descripción / Aclaraciones adicionales (opcional)
                    </label>
                    <textarea id="descripcion" name="descripcion" rows="3" maxlength="1000" placeholder="Ej. Horario de mañana de 8:00 a 15:00. Incluye periodo intensivo previo a evaluación ordinaria..." class="stitch-input w-full text-sm">{{ old('descripcion') }}</textarea>
                </div>

                <!-- Estado Activo -->
                <div class="pt-2">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 mt-0.5">
                        <div>
                            <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">Calendario activo</span>
                            <p class="text-xs text-slate-500">Disponible para ser seleccionado al crear o editar ofertas de prácticas de este curso escolar.</p>
                        </div>
                    </label>
                </div>

                <div class="pt-5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('calendarios-practicas.index', ['curso_academico_id' => $cursoId]) }}" class="stitch-btn-secondary text-xs py-2.5 px-4">
                        Cancelar
                    </a>
                    <button type="submit" class="stitch-btn-primary text-xs py-2.5 px-5">
                        Guardar Calendario
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
