<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'IES Hermenegildo Lanz') }} — Gestión Académica</title>

    <link rel="icon" type="image/webp" href="{{ asset('images/informaticahlanz_icon.webp') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Theme Detection (Dark/Light) -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900 bg-slate-50 selection:bg-[#0048FE] selection:text-white">
    <div x-data="{ 
            sidebarOpen: false,
            sidebarDesktopOpen: (window.innerWidth < 1050) ? false : (localStorage.getItem('sidebar_desktop_open') !== 'false'),
            secciones: {
                principal: true,
                academica: true,
                practicas: true,
                proyectos: true,
                admin: true,
            },
            init() {
                if (window.innerWidth < 1050) {
                    this.sidebarDesktopOpen = false;
                }
                window.addEventListener('resize', () => {
                    if (window.innerWidth < 1050) {
                        if (this.sidebarDesktopOpen) {
                            this.sidebarDesktopOpen = false;
                        }
                    }
                    if (window.innerWidth >= 1024 && this.sidebarOpen) {
                        this.sidebarOpen = false;
                    }
                });

                if (localStorage.getItem('menu_sec_principal') !== null) {
                    this.secciones.principal = localStorage.getItem('menu_sec_principal') === 'true';
                }
                if (localStorage.getItem('menu_sec_academica') !== null) {
                    this.secciones.academica = localStorage.getItem('menu_sec_academica') === 'true';
                }
                if (localStorage.getItem('menu_sec_practicas') !== null) {
                    this.secciones.practicas = localStorage.getItem('menu_sec_practicas') === 'true';
                }
                if (localStorage.getItem('menu_sec_proyectos') !== null) {
                    this.secciones.proyectos = localStorage.getItem('menu_sec_proyectos') === 'true';
                }
                if (localStorage.getItem('menu_sec_admin') !== null) {
                    this.secciones.admin = localStorage.getItem('menu_sec_admin') === 'true';
                }
                @if(request()->routeIs('dashboard', 'notificaciones.*', 'mensajes.*'))
                    this.secciones.principal = true;
                @endif
                @if(request()->routeIs('alumnos.*', 'profesores.*', 'anotaciones.*'))
                    this.secciones.academica = true;
                @endif
                @if(request()->routeIs('empresas.*', 'ofertas.*', 'practicas.*'))
                    this.secciones.practicas = true;
                @endif
                @if(request()->routeIs('proyectos.*', 'portfolio'))
                    this.secciones.proyectos = true;
                @endif
                @if(request()->routeIs('admin.*'))
                    this.secciones.admin = true;
                @endif
            },
            toggleSidebar() {
                if (window.innerWidth >= 1024) {
                    this.sidebarDesktopOpen = !this.sidebarDesktopOpen;
                    if (window.innerWidth >= 1050) {
                        localStorage.setItem('sidebar_desktop_open', this.sidebarDesktopOpen);
                    }
                } else {
                    this.sidebarOpen = !this.sidebarOpen;
                }
            },
            toggleSeccion(nombre) {
                this.secciones[nombre] = !this.secciones[nombre];
                localStorage.setItem('menu_sec_' + nombre, this.secciones[nombre]);
            }
         }" class="min-h-screen flex flex-col">

        <!-- Mobile Backdrop Overlay -->
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             style="display: none;"
             class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-sm lg:hidden"></div>

        <!-- Sidebar Navigation (Fijo en pantalla completa) -->
        <aside id="sidebar"
               :class="{
                   'translate-x-0': sidebarOpen,
                   '-translate-x-full': !sidebarOpen,
                   'lg:translate-x-0': sidebarDesktopOpen,
                   'lg:-translate-x-full': !sidebarDesktopOpen
               }"
               class="fixed inset-y-0 left-0 z-50 w-72 bg-[#0F172A] text-white transition-transform duration-300 ease-in-out flex flex-col shadow-2xl border-r border-slate-800 h-screen max-h-screen select-none">

            <!-- Brand Header -->
            <div class="shrink-0 flex items-center justify-between px-5 py-4 border-b border-slate-800/80 bg-slate-950/40">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3.5 group min-w-0">
                    <div class="w-10 h-10 p-1 bg-white rounded-xl shadow-md group-hover:scale-105 transition-transform duration-200 flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/icon avatar hlanz.webp') }}" alt="IES Hermenegildo Lanz" class="h-8 w-8 object-contain">
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base font-bold font-display tracking-tight leading-tight text-white group-hover:text-blue-400 transition-colors truncate">IES H. Lanz</h1>
                        <p class="text-xs text-slate-400 font-medium">Gestión DUAL</p>
                    </div>
                </a>
                <div class="flex items-center gap-1">
                    <!-- Mobile Close Button -->
                    <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <!-- Desktop Collapse Button -->
                    <button @click="sidebarDesktopOpen = false; localStorage.setItem('sidebar_desktop_open', 'false')"
                            class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                            title="Ocultar menú lateral">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Sidebar Navigation Links (Scroll interno independiente) -->
            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-3 custom-scrollbar min-h-0">

                <!-- Grupo 1: Menú Principal -->
                <div class="space-y-1">
                    <button type="button"
                            @click="toggleSeccion('principal')"
                            class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-lg transition-colors focus:outline-none select-none group"
                            title="Plegar / desplegar Menú Principal">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                            <span>Menú Principal</span>
                            @php $notifCount = \App\Models\Notificacion::contarNoLeidas(auth()->id()); @endphp
                            @if($notifCount > 0)
                                <span x-show="!secciones.principal" class="ml-1 px-1.5 py-0.2 text-[10px] font-bold rounded-full bg-emerald-500 text-white" title="{{ $notifCount }} notificaciones sin leer">
                                    {{ $notifCount }}
                                </span>
                            @endif
                        </span>
                        <svg class="w-3.5 h-3.5 transform transition-transform duration-200 text-slate-400 group-hover:text-white"
                             :class="secciones.principal ? 'rotate-0' : '-rotate-90'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="secciones.principal" x-transition class="space-y-1">
                        <!-- Dashboard -->
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <!-- Notificaciones -->
                        <a href="{{ route('notificaciones.index') }}"
                           class="flex items-center justify-between gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('notificaciones.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span>Notificaciones</span>
                            </span>
                            @if($notifCount > 0)
                            <span class="bg-emerald-500 text-white text-xs font-bold rounded-full px-2 py-0.5">{{ $notifCount }}</span>
                            @endif
                        </a>

                        <!-- Mensajería / Comunicados (admin y coordinador dual) -->
                        @if(auth()->check() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]))
                        <a href="{{ route('mensajes.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('mensajes.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            <span>Mensajería</span>
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Grupo 2: Gestión Académica -->
                @if(auth()->check() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                <div class="space-y-1">
                    <button type="button"
                            @click="toggleSeccion('academica')"
                            class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-lg transition-colors focus:outline-none select-none group"
                            title="Plegar / desplegar Gestión Académica">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                            <span>Gestión Académica</span>
                        </span>
                        <svg class="w-3.5 h-3.5 transform transition-transform duration-200 text-slate-400 group-hover:text-white"
                             :class="secciones.academica ? 'rotate-0' : '-rotate-90'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="secciones.academica" x-transition class="space-y-1">
                        <!-- Alumnado -->
                        <a href="{{ route('alumnos.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('alumnos.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span>Alumnado</span>
                        </a>

                        <!-- Profesorado -->
                        <a href="{{ route('profesores.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('profesores.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Profesorado</span>
                        </a>

                        <!-- Anotaciones -->
                        <a href="{{ route('anotaciones.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('anotaciones.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Observaciones evaluación</span>
                        </a>
                    </div>
                </div>
                @endif

                <!-- Grupo 3: Prácticas y FCT -->
                <div class="space-y-1">
                    <button type="button"
                            @click="toggleSeccion('practicas')"
                            class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-lg transition-colors focus:outline-none select-none group"
                            title="Plegar / desplegar Prácticas y FCT">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Prácticas y FCT</span>
                        </span>
                        <svg class="w-3.5 h-3.5 transform transition-transform duration-200 text-slate-400 group-hover:text-white"
                             :class="secciones.practicas ? 'rotate-0' : '-rotate-90'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="secciones.practicas" x-transition class="space-y-1">
                        @if(auth()->check() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        <!-- Empresas -->
                        <a href="{{ route('empresas.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('empresas.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Empresas</span>
                        </a>
                        @endif

                        <!-- Ofertas de Prácticas -->
                        <a href="{{ route('ofertas.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('ofertas.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Ofertas de Prácticas</span>
                        </a>

                        <!-- Prácticas en Curso / Mis Prácticas -->
                        @if(auth()->check() && auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO))
                        @if(auth()->user()->alumno)
                        <a href="{{ route('alumnos.show', auth()->user()->alumno) }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('alumnos.show') && request()->route('alumno')?->id == auth()->user()->alumno->id ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                            <span>Mi Ficha y Profesores</span>
                        </a>
                        @endif
                        <a href="{{ route('practicas.mis-practicas') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('practicas.mis-practicas') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Mis Prácticas y Horas</span>
                        </a>
                        @elseif(auth()->check() && auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR, \App\Models\User::ROLE_EMPRESA]))
                        <a href="{{ route('practicas.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('practicas.*') && !request()->routeIs('practicas.grupos*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>{{ auth()->user()->hasRole(\App\Models\User::ROLE_EMPRESA) && !auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]) ? 'Prácticas de mi Empresa' : 'Gestión de Prácticas' }}</span>
                        </a>
                        @if(!auth()->user()->hasRole(\App\Models\User::ROLE_EMPRESA) || auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]))
                        <a href="{{ route('practicas.grupos') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('practicas.grupos*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Prácticas por Grupo</span>
                        </a>
                        <a href="{{ route('calendarios-practicas.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('calendarios-practicas.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Calendarios de Prácticas</span>
                        </a>
                        @endif
                        @endif
                    </div>
                </div>

                <!-- Grupo 4: Proyectos e Innovación -->
                <div class="space-y-1">
                    <button type="button"
                            @click="toggleSeccion('proyectos')"
                            class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-lg transition-colors focus:outline-none select-none group"
                            title="Plegar / desplegar Proyectos e Innovación">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Proyectos e Innovación</span>
                        </span>
                        <svg class="w-3.5 h-3.5 transform transition-transform duration-200 text-slate-400 group-hover:text-white"
                             :class="secciones.proyectos ? 'rotate-0' : '-rotate-90'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="secciones.proyectos" x-transition class="space-y-1">
                        <!-- Proyectos -->
                        <a href="{{ route('proyectos.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('proyectos.index', 'proyectos.show', 'proyectos.create', 'proyectos.edit') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.59 14.37a6 6 0 01-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 006.16-12.12A14.98 14.98 0 009.63 8.41m5.96 5.96a14.926 14.926 0 01-5.841 2.58m-.119-8.54a6 6 0 00-7.381 5.84h4.8m2.58-5.84a14.927 14.927 0 00-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 01-2.448-2.458 14.96 14.96 0 01.06-.312m7.44 5.29a9 9 0 01-2.448-2.458"/></svg>
                            <span>Módulo de Proyectos (2º)</span>
                        </a>

                        <!-- Portfolio Público -->
                        <a href="{{ route('portfolio') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('portfolio') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Portfolio Público</span>
                        </a>
                    </div>
                </div>

                <!-- Grupo 5: Administración -->
                @if(auth()->check() && auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN))
                @php
                    $pendingUsersBadge = \App\Models\User::where('registration_status', 'pending')->count();
                @endphp
                <div class="space-y-1">
                    <button type="button"
                            @click="toggleSeccion('admin')"
                            class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-lg transition-colors focus:outline-none select-none group"
                            title="Plegar / desplegar Administración">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Administración</span>
                            @if($pendingUsersBadge > 0)
                                <span x-show="!secciones.admin" class="ml-1 px-1.5 py-0.2 text-[10px] font-bold rounded-full bg-amber-500 text-white" title="{{ $pendingUsersBadge }} pendientes">
                                    {{ $pendingUsersBadge }}
                                </span>
                            @endif
                        </span>
                        <svg class="w-3.5 h-3.5 transform transition-transform duration-200 text-slate-400 group-hover:text-white"
                             :class="secciones.admin ? 'rotate-0' : '-rotate-90'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="secciones.admin" x-transition class="space-y-1">
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Panel de Control</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.users.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Gestión Usuarios</span>
                            </div>
                            @if($pendingUsersBadge > 0)
                                <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-500 text-white" title="{{ $pendingUsersBadge }} pendientes">
                                    {{ $pendingUsersBadge }}
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('admin.cambios.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.cambios.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Historial Auditoría</span>
                        </a>
                        <a href="{{ route('admin.estructura.familias.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.estructura.familias.*','admin.estructura.ciclos.*','admin.estructura.lineas.*','admin.estructura.grupos.*','admin.estructura.asignaturas.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/></svg>
                            <span>Estructura Académica</span>
                        </a>
                        <a href="{{ route('admin.estructura.cursos.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.estructura.cursos.*') ? 'bg-[#0048FE] text-white font-semibold shadow-lg shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Cursos Académicos</span>
                        </a>
                    </div>
                </div>
                @endif
            </nav>
        </aside>

        <!-- Main Workspace Container (Con margen izquierdo adaptativo al sidebar) -->
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-in-out"
             :class="sidebarDesktopOpen ? 'lg:pl-72' : 'lg:pl-0'">

            <!-- Top Header Bar -->
            <header class="bg-white/90 backdrop-blur-md border-b border-slate-200 sticky top-0 z-30 shadow-sm">
                <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

                    <!-- Left Toggle Button & Header Content -->
                    <div class="flex items-center gap-3">
                        <button @click="toggleSidebar()"
                                type="button"
                                class="p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors focus:outline-none"
                                :title="sidebarDesktopOpen ? 'Ocultar menú lateral' : 'Mostrar menú lateral'">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>

                        <div class="flex items-center gap-2">
                            @isset($header)
                                {{ $header }}
                            @else
                                @yield('header')
                            @endisset
                        </div>
                    </div>

                    <!-- Right Quick Actions & Profile -->
                    @auth
                    <div class="flex items-center gap-3">


                        <!-- Notification Bell -->
                        <a href="{{ route('notificaciones.index') }}" class="relative p-2 rounded-xl text-slate-600 hover:text-[#0048FE] hover:bg-slate-100 transition-colors" title="Notificaciones">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if($notifCount > 0)
                            <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-emerald-500 rounded-full ring-2 ring-white animate-pulse" title="{{ $notifCount }} notificación(es) pendiente(s)"></span>
                            @endif
                        </a>

                        <!-- Profile Dropdown -->
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" class="flex items-center gap-2.5 p-1.5 rounded-xl hover:bg-slate-100 transition-colors">
                                @if(auth()->user()->avatar_url)
                                    <img src="{{ asset('storage/' . auth()->user()->avatar_url) }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-xl object-cover shadow-sm border border-slate-200 shrink-0">
                                @else
                                    <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-[#0048FE] to-cyan-500 text-white flex items-center justify-center text-xs font-bold shadow-md shrink-0">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="hidden sm:inline font-semibold text-sm text-slate-700">{{ auth()->user()->name }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div x-show="open" @click.away="open = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                 style="display: none;"
                                 class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-2xl border border-slate-100 py-2 z-50 divide-y divide-slate-100">
                                <div class="px-4 py-2.5">
                                    <p class="text-xs text-slate-400 font-medium">Sesión iniciada como</p>
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->email }}</p>
                                </div>
                                <div class="py-1">
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#0048FE]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        Perfil y Configuración
                                    </a>
                                    @if(auth()->check() && auth()->user()->profesor)
                                    <a href="{{ route('profesores.show', auth()->user()->profesor) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#0048FE]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        Mi Perfil Docente
                                    </a>
                                    @endif
                                    @if(auth()->check() && auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN))
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#0048FE]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Panel de Administración
                                    </a>
                                    @endif
                                </div>
                                <div class="py-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 font-medium">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                            Cerrar Sesión
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endauth
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if(auth()->check() && auth()->user()->hasRole(\App\Models\User::ROLE_ALUMNO) && auth()->user()->alumno && auth()->user()->alumno->faltaNumeroSeguridadSocial() && !request()->routeIs('dashboard', 'profile.edit'))
                <div class="mb-5 p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs sm:text-sm font-extrabold text-amber-950">
                                Recordatorio obligatorio: aún no has introducido tu Número de la Seguridad Social.
                            </p>
                            <p class="text-xs text-amber-900 font-medium">
                                Es obligatorio rellenarlo cuanto antes; sin este número no podrás formalizar tus prácticas.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}#numero-seguridad-social-card"
                       class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
                        Rellenar ahora →
                    </a>
                </div>
                @endif

                @if(isset($slot))
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>

            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 py-4 mt-auto">
                <div class="px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                        <div class="flex items-center gap-2">
                            <img src="{{ asset('images/informaticahlanz_icon.webp') }}" alt="Informática IES Lanz" class="h-5 w-auto">
                            <p>© {{ date('Y') }} <strong>IES Politécnico Hermenegildo Lanz</strong> • Desarrollado por Departamento de Informática 2026</p>
                        </div>
                        <div class="flex items-center gap-4 font-medium">
                            <a href="{{ route('privacy') }}" class="hover:text-[#0048FE] transition-colors">Aviso Legal</a>
                            <a href="{{ route('privacy') }}" class="hover:text-[#0048FE] transition-colors">Privacidad</a>
                            <a href="{{ route('cookies') }}" class="hover:text-[#0048FE] transition-colors">Política de Cookies</a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
    <x-cookie-banner />
</body>
</html>