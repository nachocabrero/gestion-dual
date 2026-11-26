<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Propuesta Aceptada · Gestión DUAL H.Lanz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-slate-50 flex items-center justify-center p-4 sm:p-6">
    <div class="max-w-lg w-full bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 overflow-hidden">
        <!-- Encabezado con marca del centro -->
        <div class="px-6 pt-8 pb-6 bg-gradient-to-b from-emerald-50/70 to-transparent text-center border-b border-slate-100">
            @if(file_exists(public_path('images/logo-ieshlanz.png')))
                <img src="{{ asset('images/logo-ieshlanz.png') }}" alt="IES Hermenegildo Lanz" class="h-12 w-auto mx-auto mb-3">
            @endif
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                Gestión DUAL · IES Hermenegildo Lanz
            </div>
            
            <div class="mt-4 flex items-center justify-center">
                <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shadow-inner">
                    <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>

            <h1 class="mt-3 text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-display">
                ¡Propuesta de prácticas aceptada!
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                @if($yaRespondidoPreviamente)
                    Esta propuesta ya fue aceptada previamente el <span class="font-semibold text-slate-700">{{ $fechaRespuesta->format('d/m/Y \a \l\a\s H:i') }}</span>.
                @else
                    Tu respuesta ha quedado registrada con éxito en el sistema.
                @endif
            </p>
        </div>

        <!-- Contenido y detalles -->
        <div class="p-6 sm:p-8 space-y-5">
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 space-y-3 text-xs sm:text-sm">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-slate-500 font-medium">Alumno/a:</span>
                    <span class="font-bold text-slate-900 text-right">{{ $destinatario->name }}</span>
                </div>
                
                @if($oferta)
                <div class="flex items-start justify-between gap-3 pt-2 border-t border-slate-200/60">
                    <span class="text-slate-500 font-medium">Empresa:</span>
                    <span class="font-bold text-emerald-800 text-right">{{ $oferta->empresa?->nombre ?? 'Empresa colaboradora' }}</span>
                </div>
                <div class="flex items-start justify-between gap-3 pt-2 border-t border-slate-200/60">
                    <span class="text-slate-500 font-medium">Especialidad:</span>
                    <span class="font-bold text-slate-900 text-right">{{ $oferta->especialidad_requerida }}</span>
                </div>
                @endif

                <div class="flex items-start justify-between gap-3 pt-2 border-t border-slate-200/60">
                    <span class="text-slate-500 font-medium">Comunicado:</span>
                    <span class="font-semibold text-slate-800 text-right truncate max-w-[240px]">{{ $mensaje->asunto }}</span>
                </div>

                <div class="flex items-start justify-between gap-3 pt-2 border-t border-slate-200/60">
                    <span class="text-slate-500 font-medium">Remitente:</span>
                    <span class="font-medium text-slate-700 text-right">{{ $mensaje->remitente?->name ?? 'Profesorado del centro' }}</span>
                </div>

                <div class="flex items-start justify-between gap-3 pt-2 border-t border-slate-200/60">
                    <span class="text-slate-500 font-medium">Fecha confirmación:</span>
                    <span class="font-semibold text-emerald-700 text-right">{{ $fechaRespuesta->format('d/m/Y H:i') }}</span>
                </div>
            </div>

            <!-- Banner informativo -->
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl flex items-start gap-3 text-xs text-emerald-900">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="leading-relaxed">
                    <strong>Acción confirmada:</strong> El profesorado y los coordinadores de FCT/DUAL ya pueden ver tu aceptación en el seguimiento de la comunicación y en la oferta de prácticas.
                </div>
            </div>

            <!-- Acciones -->
            <div class="pt-2 flex flex-col gap-2.5">
                @if(auth()->check() && $oferta)
                    <a href="{{ route('ofertas.show', $oferta) }}"
                       class="w-full py-3 px-4 rounded-xl text-center text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/25 transition-all">
                        Ver detalle de la oferta en la plataforma →
                    </a>
                @elseif(auth()->check())
                    <a href="{{ route('dashboard') }}"
                       class="w-full py-3 px-4 rounded-xl text-center text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/25 transition-all">
                        Ir al panel de control →
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="w-full py-3 px-4 rounded-xl text-center text-xs sm:text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md shadow-indigo-600/25 transition-all">
                        Iniciar sesión en Gestión DUAL →
                    </a>
                @endif

                <a href="{{ url('/') }}"
                   class="w-full py-2.5 px-4 rounded-xl text-center text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                    Volver a la página principal
                </a>
            </div>
        </div>

        <!-- Pie RGPD -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 text-center text-[11px] text-slate-400 leading-normal">
            IES Hermenegildo Lanz · Formación Profesional DUAL · Sistema automatizado conforme al RGPD.
        </div>
    </div>
</body>
</html>
