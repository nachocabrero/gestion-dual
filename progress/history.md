## 2026-12-18 — Prohibición de prácticas con 0h, alertas en listado/show/dashboard tutor y bloqueo de edición al firmar convenio

- **Validación > 0h (`Practica`, `PracticaController`, `OfertaPracticaController`, formularios)**:
  - `Practica::validarDatos()`, `PracticaController` (`store`, `update`, `actualizarHoras`) y `OfertaPracticaController::formalizarPracticas()` exigen `horas_acumuladas >= 1` (`min:1`), impidiendo registrar o formalizar prácticas con `0h`.
  - Actualizados formularios `practicas/create.blade.php`, `practicas/edit.blade.php` y el modal de `ofertas/show.blade.php` con `min="1"`.
- **Marcado visual de prácticas con 0h y aviso en Dashboard del tutor docente (`DashboardController`, `dashboard.blade.php`, `practicas/index.blade.php`, `practicas/show.blade.php`)**:
  - En `practicas/index.blade.php` (tabla de escritorio y tarjetas móviles) y `practicas/show.blade.php`, las prácticas existentes con `0h` (`faltanHoras()`) se destacan visualmente con alerta urgente para corregirlas cuanto antes.
  - `DashboardController::index()` consulta las prácticas con `0h` del profesor tutor docente (`tutor_docente_id`) y muestra en `dashboard.blade.php` un banner urgente con enlace directo para corregirlas.
- **Bloqueo de edición si `convenio_firmado = true` (`Practica::puedeEditarse`, `PracticaController`, vistas)**:
  - `PracticaController` bloquea con `403` `edit()`, `update()` y `actualizarHoras()` cuando el convenio está firmado, y `practicas/index.blade.php` y `practicas/show.blade.php` ocultan los botones de edición mostrando el aviso de bloqueo.
- **Tests**:
  - Añadidos tests en `PracticaModuleTest` y `FormalizarOfertaAPracticasTest` y adaptados fixtures previos al nuevo requisito de `horas_acumuladas >= 1` y `convenio_firmado = false` en edición.

## 2026-12-18 — Herencia de horas y fechas del calendario al formalizar oferta a práctica

- **Controladores y Vistas (`OfertaPracticaController`, `PracticaController`, `ofertas/show.blade.php`, `practicas/create.blade.php`)**:
  - `OfertaPracticaController::formalizarPracticas()`: carga `calendarioPractica` y asigna por defecto `$oferta->calendarioPractica->horas_totales` a `horas_acumuladas` (en lugar de `0`), así como las fechas del calendario si no se especifican otras, permitiendo ajustar las horas en el modal de formalización (`name="horas_acumuladas"`).
  - `PracticaController::create()` y `practicas/create.blade.php`: cuando se abre desde `oferta_id` con calendario asociado, precarga también `horas_acumuladas`, `fecha_inicio` y `fecha_fin` del calendario.
- **Tests**:
  - Añadido `test_formalizar_oferta_hereda_horas_y_fechas_del_calendario_asignado` en `tests/Feature/FormalizarOfertaAPracticasTest.php`.

## 2026-12-18 — Eliminación de columna/filtro y detalle "Estado" en Gestión de Prácticas y Show

- **Vistas y Controlador (`resources/views/practicas/index.blade.php`, `resources/views/practicas/show.blade.php`, `app/Http/Controllers/PracticaController.php`)**:
  - Eliminado el filtro `<select name="estado">`, la columna `Estado` de la tabla de escritorio y la etiqueta temporal de tarjetas móviles en `practicas/index.blade.php`, así como el filtro `estado` en `PracticaController@index`.
  - Eliminado el bloque `Estado` del detalle en `practicas/show.blade.php`, manteniendo los scopes en `Practica` para las métricas del dashboard.
- **Tests y Validación**:
  - Añadido `test_practicas_index_y_show_no_muestran_campo_ni_filtro_estado` en `tests/Feature/PracticaModuleTest.php`.

## 2026-12-15 — Fix guardado de DNI y Número de Seguridad Social en perfil de alumnos existentes y resumen de errores de validación

- **Diagnóstico (`ProfileUpdateRequest`, `update-profile-information-form.blade.php`)**:
  - Se detectó en producción que alumnos de 2º curso que ya tenían guardadas prácticas de 1º (`empresa_practicas_primero` / `horas_practicas_primero`) previas a la implantación del certificado quedaban bloqueados por `ProfileUpdateRequest` al exigir `certificado_practicas_primero` cuando intentaban guardar su `dni` o `numero_seguridad_social`, sin mostrar resumen de errores visible en la parte superior del formulario. Además, la intercepción `fetch` al adjuntar archivos no usaba `redirect: 'manual'` (pudiendo redirigir erróneamente a `?status=profile-updated` ante un 302) y el banner de éxito en Blade solo comprobaba `session('status')`.
- **Correcciones**:
  - `app/Http/Requests/ProfileUpdateRequest.php`: si el alumno ya tenía prácticas de 1º registradas sin certificado y no modifica `empresa_practicas_primero` ni `horas_practicas_primero`, permite guardar su `dni`, `numero_seguridad_social` y perfil sin bloquearle; si declara nuevas prácticas de 1º o modifica empresa/horas sin tener certificado previo, sigue exigiéndolo.
  - `resources/views/profile/partials/update-profile-information-form.blade.php`: añadido resumen visible de errores (`@if ($errors->any())`) en la cabecera del formulario, aviso informativo no bloqueante cuando el certificado de 1º está pendiente en alumnos legados, soporte de `?status=profile-updated` tras subida AJAX y `redirect: 'manual'` en `fetch()` comprobando respuesta `200 OK` antes de mostrar confirmación.
  - `resources/views/alumnos/edit.blade.php`: añadido resumen visible de errores (`@if ($errors->any())`) y mensajes `<x-input-error>` en todos los campos editables para evitar fallos silenciosos.
- **Tests y Validación**:
  - Añadido `test_alumno_existente_con_practicas_primero_sin_certificado_puede_guardar_dni_y_seguridad_social` en `tests/Feature/AlumnoCertificadoPracticasPrimeroTest.php` y actualizados dos payloads de `tests/Feature/ProfileTest.php` con `dni`.
  - Ejecutadas `AlumnoDniTest`, `AlumnoNumeroSeguridadSocialTest`, `AlumnoCertificadoPracticasPrimeroTest`, `AlumnoModuleTest`, `AlumnoPracticasChecksTest` y `ProfileTest` en SQLite aislado: **49 tests (356 aserciones) aprobados al 100%**. Limpiadas cachés en `ieshlanz-app`.

## 2026-12-15 — Subida de certificado de horas realizadas en 1º curso complementando empresa y horas

- **Base de datos y Servicio (`database/migrations/2026_12_15_190000_add_certificado_practicas_primero_to_alumnos_table.php`, `app/Services/DocumentUploadService.php`, `app/Models/Alumno.php`)**:
  - Añadida la columna `certificado_practicas_primero_url` (`varchar(500)`, nullable) en `alumnos` y ejecutada en MySQL dentro de `ieshlanz-app`.
  - Extraído `DocumentUploadService::storeSingleDocument()` y `optimizeAndStoreDocumentImage()` para centralizar la subida de documentos (PDFs o imágenes redimensionadas/optimizadas antes de guardarse en `storage/app/public/certificados_primero` y `cvs`), eliminando el archivo previo al reemplazarlo y eliminando duplicación en `ProfileController`.
  - Añadido `'certificado_practicas_primero_url'` a `$fillable` y `$hidden` en `Alumno`, junto con `certificadoPracticasPrimeroValidationRules()`, `declaraPracticasPrimero()`, `certificado_primero_download_filename` y actualización de `haRealizadoPracticasPrimero()`.
- **Controladores, Rutas y Formularios**:
  - `ProfileUpdateRequest`, `ProfileController@update`, `RegisteredUserController@store` y `AlumnoController` (`store`, `update`, `destroy`, `descargarCertificadoPrimero`): validan límite de **1 único archivo** y **2 MB máximo (`max:2048`)** en formatos PDF/JPG/PNG/WebP, exigiendo el certificado en registro y perfil cuando el alumno declara empresa o >0 horas en 1º (si aún no tiene uno guardado).
  - Añadida ruta `alumnos.certificado-primero` protegida con `auth`, `rgpd` y `can:view-alumno,alumno`.
  - Actualizadas `profile/partials/update-profile-information-form.blade.php`, `auth/register.blade.php`, `alumnos/create.blade.php`, `alumnos/edit.blade.php` y `alumnos/show.blade.php` reemplazando el antiguo check de si hizo prácticas en 1º por la subida del certificado complementando los campos de empresa y horas, con validación cliente (2 MB) en `profileEditForm()`.
  - Limpiadas cachés de vistas y rutas en `ieshlanz-app`.
- **Tests (`tests/Feature/AlumnoCertificadoPracticasPrimeroTest.php`, `tests/Feature/AlumnoPracticasChecksTest.php`)**:
  - Creados 5 tests cubriendo UI sin el check previo, obligatoriedad del certificado al declarar prácticas de 1º en perfil y registro, límite de 2 MB, rechazo de múltiples archivos, reemplazo único con optimización de imagen, control de acceso en descarga y CRUD administrativo.
  - Ejecutadas `AlumnoCertificadoPracticasPrimeroTest`, `AlumnoPracticasChecksTest`, `AlumnoNumeroSeguridadSocialTest`, `AlumnoDniTest` y `AlumnoModuleTest` en SQLite aislado: **34 tests y 273 aserciones aprobados al 100%**.

## 2026-12-15 — Número de Seguridad Social del alumno como campo de texto opcional en registro con recordatorio insistente

- **Base de datos y Modelo (`database/migrations/2026_12_15_180000_add_numero_seguridad_social_to_alumnos_table.php`, `app/Models/Alumno.php`, `database/factories/AlumnoFactory.php`)**:
  - Añadida la columna `numero_seguridad_social` (`string(30)->nullable()`) a `alumnos` y ejecutada la migración en el contenedor `ieshlanz-app`.
  - Incluido `'numero_seguridad_social'` en `$fillable` y `$hidden` (RGPD), añadiendo `normalizarNumeroSeguridadSocial()`, `numeroSeguridadSocialValidationRules()`, `faltaNumeroSeguridadSocial()`, `puedeVerNumeroSeguridadSocial(?User)` y sincronización automática de `tiene_numero_seguridad_social` en `booted()` (`static::saving`).
- **Controladores, Requests y Vistas**:
  - `RegisteredUserController@store` y `auth/register.blade.php`: permiten introducir el número de forma opcional durante el registro inicial, informando de su obligatoriedad posterior.
  - `ProfileUpdateRequest`, `ProfileController@update` y `profile/partials/update-profile-information-form.blade.php`: sustituyen el checkbox por el campo de texto `numero_seguridad_social` con bloque destacado en ámbar mientras esté pendiente.
  - `ProfileController@confirmarSeguridadSocial`, `dashboard.blade.php` y `alumnos/show.blade.php`: sustituyen el botón de check por un formulario rápido con campo de texto obligatorio (`Guardar número`) para introducirlo directamente.
  - `layouts/app.blade.php`: añadida barra persistente de recordatorio en todas las vistas autenticadas del alumno (cuando no está en `dashboard` ni `profile.edit`) mientras `faltaNumeroSeguridadSocial()` sea verdadero.
  - `AlumnoController` (`store`, `update`), `alumnos/create.blade.php` y `alumnos/edit.blade.php`: actualizados al nuevo campo de texto.
  - Limpiada la caché de vistas en `ieshlanz-app` (`php artisan view:clear`).
- **Tests (`tests/Feature/AlumnoNumeroSeguridadSocialTest.php`)**:
  - Reescrita la suite con 7 tests cubriendo registro opcional, validación y normalización, guardado en perfil, guardado rápido, recordatorio insistente en dashboard y navegación, CRUD en `alumnos` y privacidad (`$hidden` y `puedeVerNumeroSeguridadSocial`).
  - Ejecutadas `AlumnoNumeroSeguridadSocialTest`, `AlumnoDniTest`, `AlumnoModuleTest` y `AlumnoPracticasChecksTest` en SQLite aislado: **29 tests y 222 aserciones aprobados al 100%**.

## 2026-12-11 — Campo DNI obligatorio para alumnado visible únicamente por el propio alumno y el profesorado

- **Base de datos y Modelo (`database/migrations/2026_12_11_150000_add_dni_to_alumnos_table.php`, `app/Models/Alumno.php`, `database/factories/AlumnoFactory.php`)**:
  - Añadida columna `dni` (`string(20)->nullable()->after('user_id')`) en la tabla `alumnos` y ejecutada la migración en el contenedor (`ieshlanz-app`).
  - Añadido `'dni'` a `$fillable` y `$hidden` en `Alumno` (protegiendo frente a exposición accidental en respuestas JSON/AJAX).
  - Añadidos `Alumno::normalizarDni()`, `Alumno::dniValidationRules()` y `Alumno::puedeVerDni(?User)` que autoriza exclusivamente al propio alumno y al profesorado (`ROLE_PROFESOR`, `ROLE_COORDINADOR_DUAL`, `ROLE_ADMIN`), denegando acceso a otros alumnos, empresas e invitados.
- **Controladores, Requests y Formularios**:
  - `RegisteredUserController@store` y `auth/register.blade.php`: campo `DNI / NIE *` obligatorio en registro de alumnado.
  - `ProfileUpdateRequest`, `ProfileController@update` y `profile/partials/update-profile-information-form.blade.php`: `dni` obligatorio cuando el usuario autenticado es alumno (y no exigido a profesores o empresas).
  - `AlumnoController@store`, `AlumnoController@update`, `AlumnoController@index` (ampliada búsqueda por DNI), `alumnos/create.blade.php` y `alumnos/edit.blade.php`: `dni` obligatorio y único entre alumnos.
  - `alumnos/show.blade.php`, `alumnos/index.blade.php` (escritorio y móvil) y `dashboard.blade.php`: visualización del DNI protegida mediante `@if($alumno->puedeVerDni(auth()->user()))` y aviso en dashboard para alumnos existentes sin DNI cumplimentado.
- **Tests (`tests/Feature/AlumnoDniTest.php`)**:
  - Creados 4 tests cubriendo obligatoriedad en registro/perfil/CRUD, normalización, unicidad, visibilidad exclusiva para alumno y profesorado, bloqueo 403 y ausencia total en vistas de empresas (`ofertas.compartida`, `ofertas.show`, `practicas.show`) y `toArray()`, y banner en dashboard.
  - Actualizados payloads de tests previos (`AlumnoModuleTest`, `AlumnoNumeroSeguridadSocialTest`, `AlumnoPracticasChecksTest`, `AlumnoCheckNoHacePracticasEsteAnoTest`) y verificados en SQLite aislado: **39 tests (221 aserciones)** + `test_admin_can_set_check_in_create_and_edit_forms` (**1 test, 7 aserciones**) aprobados al 100%.

## 2026-12-11 — Filtro de grupo por defecto en ofertas del profesor con opción de ver cualquier grupo

- **Controlador (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - En `index()`, para el profesorado sin rol de Administrador ni Coordinador Dual:
    - Por defecto (sin parámetro `grupo_id` o con `grupo_id=mis_grupos`), filtra las ofertas exclusivamente por los grupos asignados al docente (`$teacherGroupIds`).
    - Permite seleccionar `grupo_id=todos` (o cadena vacía) para ver ofertas de cualquier grupo sin restricción por grupo docente, o seleccionar un `grupo_id` específico tanto propio como de otros grupos.
    - Amplía `$gruposFiltro` para incluir todos los grupos activos del centro (manteniendo además `$teacherGroupIds`) para poder elegir cualquier grupo en el selector.
- **Vista (`resources/views/ofertas/index.blade.php`)**:
  - Actualizado el selector `<select name="grupo_id">` para profesorado con las opciones **«Mis grupos (Por defecto)»**, **«Todos los grupos (Cualquiera)»** y grupos separados en `<optgroup label="Mis grupos">` y `<optgroup label="Otros grupos">`.
  - Ajustada la visibilidad del botón **Limpiar** para que aparezca al salir del filtro por defecto o usar búsqueda/especialidad, restableciendo al listado por defecto (`mis_grupos`) al pulsarlo.
  - Limpiada la caché de vistas en el contenedor (`docker exec ieshlanz-app php artisan view:clear`).
- **Tests (`tests/Feature/OfertaProfesorGruposFiltroTest.php`)**:
  - Actualizado `test_profesor_solo_ve_ofertas_que_afectan_a_sus_grupos` y añadidos `test_profesor_puede_seleccionar_ver_ofertas_de_cualquier_grupo_o_grupo_ajeno` y `test_profesor_sin_grupos_ve_cero_por_defecto_y_puede_ver_todos`.
  - Ejecutadas en SQLite aislado las suites `OfertaProfesorGruposFiltroTest`, `OfertaBusquedaEmpresaTest`, `OfertaCerradaDesasignarCandidatosTest`, `OfertaCoordinadorDualEditarYAsignarTest` y `BuscadorTildesYDesasignarOtrasOfertasTest`: **31 tests y 185 aserciones aprobados al 100%**.

## 2026-12-09 — Métricas del dashboard: alumnado con alguna candidatura sobre pendientes de empresa y prácticas confirmadas

- **Controlador (`app/Http/Controllers/DashboardController.php`)**:
  - Incorporado eager loading de `alumnos.grupos` (filtrados al curso académico activo y con relación `linea`) para evaluar `Alumno::esElegibleEnGrupo($grupo)` sin consultas N+1.
  - Calculado `total_elegibles` por cada grupo excluyendo al alumnado que no realiza prácticas en ese grupo durante el curso (`no_hace_practicas_este_ano`, `repitiendo_modulos_primero` o alumnado matriculado en 1º y 2º del mismo ciclo cuando se calcula el grupo de 1º).
  - Calculados `con_practica` y `faltan_por_empresa` sobre `$alumnosElegibles`, excluyendo en `faltan_por_empresa` a quienes ya tienen práctica confirmada en el curso (`$alumnosConPracticaGlobal`, tanto en `practicas.alumno_id` como vía pivote `alumno_practica`).
  - Calculado `con_candidatura` únicamente sobre `$alumnosFaltanPorEmpresa`, contabilizando candidaturas asignadas/aceptadas (`SolicitudPractica` con estado `'aceptado'`) en ofertas no cerradas (excluyendo solicitudes `'pendiente'` no asignadas por profesorado y al alumnado que ya tiene práctica confirmada).
- **Vista (`resources/views/dashboard.blade.php`)**:
  - Actualizada la primera tarjeta de métricas por grupo de *«Alumnos»* a **«Alumnos que hacen prácticas»**, mostrando `{{ $totalElegibles }} / {{ $total }}` con el número de alumnado elegible destacado (ej. `19 / 20` en 2º DAW - Tarde).
  - Actualizada la segunda tarjeta de métricas por grupo a **«Con alguna candidatura»**, mostrando `{{ $conCandidatura }} / {{ $faltanPorEmpresa }}`.
  - Actualizada la tercera tarjeta de métricas por grupo de *«Con prácticas creadas»* a **«Prácticas confirmadas»**, mostrando `{{ $conPractica }} / {{ $totalElegibles }}` (solo alumnado que realiza prácticas en ese grupo en el curso).
  - Limpiada la caché de vistas en el contenedor `ieshlanz-app` y verificado en BD real (`2º DAW - Tarde`: `19/20` alumnos que hacen prácticas, `7/16` en candidaturas y `3/19` en prácticas confirmadas).
- **Tests (`tests/Feature/DashboardMetricasPracticasGruposTest.php`)**:
  - Actualizado `test_metric_counts_accuracy` y añadidos `test_con_alguna_candidatura_excluye_alumnos_con_practica_y_no_elegibles_en_grupo` y `test_alumno_en_primero_y_segundo_solo_computa_en_pendientes_de_segundo`.
  - Ejecutadas las suites `DashboardMetricasPracticasGruposTest`, `OfertaCerradaDesasignarCandidatosTest` y `AlumnosPrimeroYSegundoElegibilidadPracticasTest` en SQLite aislado: **19 tests y 134 aserciones aprobados al 100%**.

## 2026-12-09 — Salida automática de candidatos no asignados al cerrar una oferta de prácticas

- **Modelo (`app/Models/OfertaPractica.php`)**:
  - Implementado `desasignarCandidatosNoAsignados(OfertaPractica $oferta): void`: obtiene los alumnos que cuentan con práctica formalizada vinculada a esa oferta (por `practicas.alumno_id` o `alumno_practica`) y actualiza a `estado = 'rechazado'` cualquier solicitud pendiente o aceptada del resto de candidatos no asignados.
  - Invocado automáticamente en `booted()` (`static::updated`) inmediatamente después de `NotificacionService::ofertaCerrada($oferta)`, asegurando que los implicados reciban su notificación de cierre y los no seleccionados salgan de la oferta independientemente de si se cerró por formalización, creación directa de práctica o edición manual.
- **Controladores y Modelos relacionados (`PracticaController`, `GrupoPracticaController`, `DashboardController`, `AlumnoController`, `Alumno`)**:
  - `PracticaController@store`: corregido el cierre automático de ofertas vinculadas para contabilizar plazas cubiertas mediante prácticas reales creadas (`Practica`) en lugar de preselecciones (`SolicitudPractica`), evitando cierres prematuros y activando la limpieza al completarse las plazas.
  - Añadido filtro defensivo excluyendo ofertas en estado `cerrada` al consultar opciones/propuestas del alumno en `GrupoPracticaController@getAlumnosSinPractica`, `DashboardController@index`, `AlumnoController@index` y accesores `propuesta_practica` / `empresa_segundo` de `Alumno`.
- **Migración y Saneamiento (`database/migrations/2026_12_09_190000_close_unassigned_solicitudes_on_closed_ofertas.php`)**:
  - Saneadas las solicitudes de ofertas cerradas previamente en base de datos (`#3220` EMPETEL SERVICIOS SL y `#687` Servicopy), quedando 0 ofertas cerradas con candidatos no asignados activos.
  - Actualizada compatibilidad SQLite en `database/migrations/2026_10_22_092500_update_ofertas_practicas_estados.php` para ejecución aislada de tests.
- **Tests (`tests/Feature/OfertaCerradaDesasignarCandidatosTest.php`)**:
  - Creados 3 tests verificando cierre vía `practicas.store`, conteo por plazas cubiertas reales, cierre manual vía `ofertas.update`, conservación de notificaciones y desaparición de las ofertas cerradas como opciones en `practicas.grupos.show` y modelo `Alumno`.
  - Ejecutadas las 7 suites relacionadas en SQLite aislado: **45 tests y 251 aserciones aprobados al 100%**.

## 2026-12-09 — Integración completa de comunicaciones profesor-empresa en auditoría y filtros del panel de cambios

- **Auditoría (`app/Traits/RegistrableCambio.php`)**:
  - En evento `created`: ahora persiste instantánea completa en `despues` (`$model->toArray()`) y, para `ComunicacionEmpresa`, genera descripción descriptiva con canal y empresa (ej. *"Comunicación creada (Email) con Alten"*).
  - En evento `deleted`: para `ComunicacionEmpresa`, genera descripción contextual con canal y empresa.
  - En evento `updated`: añadido formateo legible para valores `DateTimeInterface` evitando volcados `Carbon::__set_state(...)` en `descripcion`, `antes` y `despues`.
- **Panel de Auditoría (`app/Http/Controllers/Admin/CambioController.php`, `resources/views/admin/cambios/index.blade.php`, `resources/views/admin/cambios/show.blade.php`)**:
  - Incorporados `'App\Models\ComunicacionEmpresa'` (*Comunicaciones Empresa*) y `'App\Models\CalendarioPractica'` (*Calendarios Prácticas*) al selector de tipo (`$tiposRegistrable`).
  - Ampliado el selector de **Usuario** para incluir no solo administradores, sino también cualquier profesor o coordinador con cambios registrados en `cambios`.
  - Añadida búsqueda por nombre de usuario en `search`, eager loading `morphWith` para mostrar la empresa asociada en las filas de `ComunicacionEmpresa`, y `->withQueryString()` en la paginación.
  - Corregido en `resources/views/admin/cambios/show.blade.php` el campo mostrado para el autor del cambio (`$cambio->usuario->name` en lugar de `nombre`).
- **Migraciones y Tests (`database/migrations/2026_11_23_230000_create_alumno_practica_table.php`, `tests/Feature/AuditoriaComunicacionesEmpresaTest.php`)**:
  - Protegido `->change()` en SQLite (`DB::getDriverName() !== 'sqlite'`) para permitir pruebas completamente aisladas en SQLite sin afectar a producción.
  - Creados 2 tests en `AuditoriaComunicacionesEmpresaTest` y verificados junto a `CambioHistorialTest` (14 tests, 54 aserciones) y `ComunicacionEmpresaTest` (19 tests, 88 aserciones) al 100% en entorno aislado.

## 2026-12-04 — Excluir en asignación de ofertas por grupos a alumnos con práctica cerrada en el curso actual

- **Modelos (`app/Models/Practica.php`, `app/Models/Alumno.php`)**:
  - Añadido `Practica::alumnoIdsConPracticaEnCurso(int|array|null $cursoAcademicoIds, iterable $alumnoIdsFiltrar = []): array`: obtiene en una consulta única los IDs de alumnos que ya tienen una práctica formalizada/cerrada para el curso indicado, contemplando tanto `practicas.alumno_id` como la relación pivote `alumno_practica`.
  - Añadido `Alumno::tienePracticaEnCurso(?int $cursoAcademicoId = null): bool`.
- **Controladores (`app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/GrupoPracticaController.php`)**:
  - En `OfertaPracticaController`:
    - Añadido helper `resolveCursoObjetivoIdsForOferta` para determinar el curso aplicable de la oferta (o curso activo/grupos).
    - En `enviarForm`: excluye del listado por grupos (y de `alumnosAsignadosIds`) a los alumnos que ya figuran en alguna práctica cerrada/formalizada en el curso correspondiente, manteniendo visibles a quienes tuvieron prácticas en cursos anteriores o candidaturas en ofertas no cerradas.
    - En `enviarAAlumnos`: impide asignar alumnado que ya tiene práctica en curso y evita marcar como `retirado` a los excluidos del listado visual.
  - En `GrupoPracticaController@getAlumnosSinPractica`: unificada la detección mediante `Practica::alumnoIdsConPracticaEnCurso`.
- **Vista (`resources/views/ofertas/enviar.blade.php`)**:
  - Ajustado el texto de grupo sin candidatos disponibles a *"Sin alumnos disponibles para asignar en este grupo."*
- **Tests (`tests/Feature/OfertasEnviarExcluirPracticaCerradaTest.php`)**:
  - Creados 3 tests que cubren: exclusión de alumnos en prácticas individuales (`alumno_id`) y compartidas (`alumno_practica`) del curso actual, conservación de alumnos de cursos anteriores o candidaturas abiertas, y protección backend en `ofertas.enviar`.
  - Ejecutadas las 7 suites de asignación, ofertas y prácticas: **86 tests y 351 aserciones aprobados al 100%**.

## 2026-12-04 — Limitar a 50 caracteres por línea los alumnos participantes en gestión de prácticas

- **Diagnóstico**:
  - En `resources/views/practicas/index.blade.php` (y `resources/views/profesores/show.blade.php`), el bloque de alumnos participantes usaba `truncate` (`white-space: nowrap`) con `max-w-[220px]` dentro de un contenedor flex sin `min-w-0`, además de que el bundle CSS compilado en `public/build` no incluía la clase arbitraria `max-w-[220px]`. Como resultado, cuando participaban muchos alumnos, la cadena de nombres crecía en una sola línea horizontal ensanchando la columna y la tabla completa.
- **Modelo (`app/Models/Practica.php`)**:
  - Añadido `lineasAlumnosParticipantes(int $maxLongitud = 50): array`: distribuye los nombres de todos los alumnos participantes separados por comas en líneas consecutivas de hasta 50 caracteres (UTF-8 con `mb_strlen`/`mb_substr`), garantizando que ninguna línea supere los 50 caracteres incluso ante nombres individuales largos.
- **Vistas y Assets (`resources/views/practicas/index.blade.php`, `resources/views/profesores/show.blade.php`)**:
  - Sustituido el texto truncado en una línea por renderizado multilínea controlado mediante `$practica->lineasAlumnosParticipantes(50)` con `min-w-0` y `whitespace-normal` en tabla escritorio y tarjetas móviles.
  - Recompilado frontend con `npm run build` y limpiada caché de vistas.
- **Tests (`tests/Feature/PracticasLineasAlumnosLimiteTest.php`)**:
  - Añadidos 3 tests que validan el límite estricto de 50 caracteres por línea con múltiples alumnos, nombres individuales largos y renderizado en `practicas.index`.
  - Verificadas 23 pruebas (150 aserciones) en las suites `PracticasLineasAlumnosLimiteTest`, `PracticasMultiplesAlumnosTest`, `ProfesorPerfilEmpresasPracticasTest` y `DashboardMetricasPracticasGruposTest` pasando al 100%.

## 2026-11-26 — Botón interactivo de confirmación y aceptación en mensajes a alumnado de ofertas de prácticas

- **Base de datos (`database/migrations/2026_11_26_180000_add_interactive_action_fields_to_mensajes_tables.php`)**:
  - En tabla `mensajes`: incorporadas columnas `tiene_accion` (boolean), `accion_texto` (string nullable), `accion_tipo` (string nullable) y `oferta_id` (foreignId nullable a `ofertas_practicas` con `nullOnDelete`).
  - En tabla `mensaje_destinatarios`: incorporadas columnas `token` (string unique/indexado de 80 caracteres para enlace seguro directo desde correo), `respuesta` (string nullable, ej. 'aceptada') y `respondido_at` (timestamp nullable).
- **Modelos (`app/Models/Mensaje.php`, `app/Models/OfertaPractica.php`)**:
  - En `Mensaje`: campos añadidos a `$fillable` y `$casts` (`tiene_accion` a boolean), relación `oferta(): BelongsTo`, ampliación de pivote en `destinatarios()` con `token`, `respuesta` y `respondido_at`, y métodos auxiliares `destinatariosAceptados()`, `destinatariosPendientesRespuesta()`, `totalAceptados()`, `haAceptado(int $userId)` y `marcarRespuestaPor(int $userId, string $respuesta = 'aceptada')`.
  - En `OfertaPractica`: relación `mensajes(): HasMany` con la tabla `mensajes`.
- **Servicio y Mailables (`app/Services/NotificacionService.php`, `app/Mail/NotificacionMailable.php`, `resources/views/emails/notificacion.blade.php`)**:
  - `NotificacionService`: parámetros opcionales `$accionUrl` y `$accionTexto` añadidos en `enviarEmail(...)` y `enviar(...)`, vinculándose en `$datos` in-app y trasladándose a `NotificacionMailable`.
  - `NotificacionMailable`: propiedades de acción añadidas en constructor y pasadas a la vista.
  - `emails/notificacion.blade.php`: renderizado destacado de botón de acción ("✓ [Texto]") con estilos de alto contraste en verde esmeralda y enlace directo seguro al hacer clic desde el cliente de correo.
- **Rutas y Controladores (`routes/web.php`, `app/Http/Controllers/MensajeController.php`, `app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/NotificacionController.php`)**:
  - En `routes/web.php`:
    - Ruta pública controlada `GET /mensajes/accion/{token}` (`mensajes.accion`) para confirmación con un solo clic directamente desde el correo electrónico.
    - Ruta autenticada `POST /mensajes/{mensaje}/responder` (`mensajes.responder`) para aceptar propuestas desde la propia plataforma.
  - En `MensajeController`:
    - Implementado `responderAccion(string $token)`: verifica el token, actualiza la respuesta como 'aceptada' con fecha y hora (`respondido_at`), marca la lectura y notificaciones asociadas, de forma idempotente, y devuelve la vista de confirmación `mensajes.accion_confirmada`.
    - Implementado `responderWeb(Request $request, Mensaje $mensaje)`: confirmación interactiva para usuarios autenticados destinatarios del mensaje.
    - Actualizado `show`: permite al profesor/usuario remitente ver el seguimiento de sus propios comunicados (`$puedeVerSeguimiento`), y carga `$miParticipacion`.
    - Actualizado `store`: soporte para incluir botón de confirmación con token en envíos generales de mensajería.
  - En `OfertaPracticaController`:
    - `enviarMensajeAlumnos`: validación de `incluir_confirmacion` y `accion_texto` (por defecto "Acepto la propuesta de prácticas"), generación de token criptográfico único por cada alumno destinatario, persistencia y envío multicanal con enlace directo de respuesta.
    - Redirección con enlace directo al seguimiento del mensaje.
    - `show`: carga ansiosa de `mensajes.remitente` y `mensajes.destinatarios`.
  - En `NotificacionController`: apertura y marcado de notificaciones tipo `mensaje_oferta` actualizan también `leido_at` en `mensaje_destinatarios`.
- **Vistas (`resources/views/mensajes/accion_confirmada.blade.php`, `resources/views/mensajes/show.blade.php`, `resources/views/ofertas/show.blade.php`, `resources/views/mensajes/create.blade.php`)**:
  - `mensajes/accion_confirmada.blade.php`: nueva vista de aterrizaje que certifica la aceptación de la propuesta, mostrando datos del alumno, empresa, especialidad, asunto, remitente y fecha de confirmación.
  - `mensajes/show.blade.php`: distintivo de acción en cabecera, tarjeta interactiva para alumnos destinatarios pendientes de confirmación, métricas de aceptación (`X de Y aceptadas, % tasa de aceptación`) y columna de "Respuesta a propuesta" en la tabla de seguimiento con fecha/hora.
  - `ofertas/show.blade.php`:
    - En el modal "Enviar mensaje a alumnos": toggle/checkbox para "Añadir botón interactivo de aceptación en el correo" con campo personalizable de texto.
    - En la tabla de candidatos: distintivo visual `✅ Propuesta aceptada` cuando el alumno ha confirmado su aceptación para esta oferta.
    - Debajo del listado: bloque de historial "Comunicaciones enviadas al alumnado" con número de destinatarios, porcentaje de aceptación y enlace directo a su seguimiento.
- **Tests automatizados (`tests/Feature/MensajesInteractivosAceptacionPracticasTest.php`)**:
  - Creada suite con 7 pruebas que validan: 1) Creación de tokens y parámetros de acción en correo; 2) Confirmación con token desde correo como invitado; 3) Idempotencia y preservación de timestamp; 4) Error 404 ante token inválido; 5) Seguimiento en `mensajes.show` accesible al profesor remitente reflejando respuestas; 6) Confirmación de alumno autenticado desde la web; 7) Badge "Propuesta aceptada" e historial de comunicaciones en `ofertas.show`.
  - Verificadas las suites `MensajesInteractivosAceptacionPracticasTest`, `OfertaMensajeAlumnosTest`, `MensajeriaTest`, `MensajesEmpresasContactoProfesorTest`, `NotificacionModuleTest` y `PracticaTutorDocenteTest` pasando al 100%.

## 2026-11-26 — Alumnos matriculados en 1º y 2º de un ciclo son elegibles exclusivamente como 2º curso

- **Modelos (`app/Models/Alumno.php`, `app/Models/Grupo.php`, `app/Models/OfertaPractica.php`)**:
  - En `Grupo`:
    - Incorporados los métodos `esPrimero(): bool` y `esSegundo(): bool` para comprobar de manera estandarizada si el grupo pertenece al 1º o 2º curso.
  - En `Alumno`:
    - Añadido `estaEnPrimeroYSegundoDeCiclo(?int $cicloId = null): bool` para identificar si el alumno tiene matrícula activa simultáneamente en 1º y 2º curso del mismo ciclo formativo.
    - Añadido `gruposElegiblesPracticas()` que obtiene los grupos del alumno donde es elegible para realizar prácticas, excluyendo automáticamente los grupos de 1º curso de cualquier ciclo en el que ya curse también 2º curso.
    - Añadido `esElegibleEnGrupo(Grupo $grupo): bool` que deniega la elegibilidad en un grupo de 1º curso si el alumno también está matriculado en 2º curso de ese mismo ciclo.
    - Añadido `esElegibleParaOferta(OfertaPractica $oferta): bool` que verifica que el alumno no sea asignado a ofertas dirigidas exclusivamente a 1º curso si está cursando 2º en dicho ciclo.
  - En `OfertaPractica`:
    - Añadido `esSoloParaPrimero(): bool` que determina si todos los grupos destinatarios de la oferta pertenecen a 1º curso.
    - Añadido `cicloIds(): array` para extraer los identificadores de ciclo formativo de los grupos asignados a la oferta.
- **Controladores (`app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/GrupoPracticaController.php`)**:
  - En `OfertaPracticaController`:
    - En `enviarForm`: el listado de `$alumnosEligibles` filtra con `esElegibleEnGrupo($g)` y `esElegibleParaOferta($oferta)`. Los alumnos matriculados en 1º y 2º no aparecen en ofertas exclusivas de 1º, y en ofertas mixtas (1º y 2º) figuran exclusivamente bajo su grupo de 2º curso.
    - En `enviarAAlumnos`: validación en backend para rechazar asignaciones indebidas a ofertas exclusivas de 1º.
    - En `index`: el listado de ofertas disponibles para alumnos utiliza `gruposElegiblesPracticas()`, evitando que visualicen convocatorias exclusivas de 1º.
    - En `show` y `postularse`: comprobación de pertenencia a grupos elegibles y rechazo con error explicativo si intentan postularse a ofertas dirigidas sólo a 1º.
  - En `GrupoPracticaController`:
    - En `getAlumnosSinPractica` y `getAlumnosConPractica`: se descarta de la gestión y seguimiento del grupo de 1º a aquellos alumnos que están cursando 2º de ese mismo ciclo, gestionándose su proceso de prácticas exclusivamente en su grupo de 2º curso.
- **Tests automatizados (`tests/Feature/AlumnosPrimeroYSegundoElegibilidadPracticasTest.php`)**:
  - Creada suite Feature con 6 tests exhaustivos y 38 aserciones cubriendo métodos de modelo, exclusión en formulario de envío, inclusión limpia solo en 2º en ofertas mixtas, restricciones en portal del alumno y exclusión en prácticas por grupo.
  - Validadas las 92 pruebas de toda la batería de ofertas, prácticas y grupos pasando al 100%.

## 2026-11-23 — Corrección de métricas de prácticas creadas en Dashboard para prácticas de múltiples alumnos

- **Controlador (`app/Http/Controllers/DashboardController.php`)**:
  - Corregido el cálculo global de alumnos con práctica (`con_practica`) y con oferta (`con_oferta`) en el bloque de métricas de seguimiento de grupos del panel principal (`index`).
  - Previamente, `DashboardController` ejecutaba `Practica::whereIn('alumno_id', $allAlumnoIds)->pluck('alumno_id')`, consultando exclusivamente la columna `alumno_id` directa de la tabla `practicas`.
  - En prácticas con múltiples alumnos vinculados (como la práctica compartida de Cívica), el campo `alumno_id` almacenaba al primer alumno (perteneciente a 2º DAM Mañana), mientras que el alumno de 2º DAW Tarde (Hugo Barceló Fernández) y los demás alumnos estaban asociados mediante la tabla pivote `alumno_practica`. Como consecuencia, el grupo 2º DAW Tarde reflejaba `0 con prácticas creadas` en el panel principal a pesar de que al entrar a la vista detallada del grupo (`practicas.grupos.show`) sí figuraba 1 alumno con práctica.
  - Se modificó la consulta para incluir `where(fn($q) => $q->whereIn('alumno_id', $allAlumnoIds)->orWhereHas('alumnos', fn($qa) => $qa->whereIn('alumnos.id', $allAlumnoIds)))` con carga ansiosa (`with('alumnos')`), mapeando todos los IDs de alumnos asociados tanto directamente como a través de la relación pivote.
- **Tests automatizados (`tests/Feature/DashboardMetricasPracticasGruposTest.php`)**:
  - Incorporado el test `test_practica_compartida_multiple_alumnos_computa_correctamente_en_metricas_dashboard` verificando que cuando un alumno pertenece a una práctica compartida a través de la tabla pivote `alumno_practica`, su grupo computa de forma precisa `con_practica = 1` en las métricas del panel principal.
  - Ejecutada la suite completa de 37 tests de seguimiento y prácticas pasando al 100%.

## 2026-11-23 — Columna Solicitudes en plazas disponibles y modal flotante de observaciones en prácticas por grupo

- **Controlador (`app/Http/Controllers/GrupoPracticaController.php`)**:
  - En `getOfertasConPlazasLibres`: añadido el cálculo del número total de solicitudes que tiene cada oferta con `$totalSolicitudes = SolicitudPractica::where('oferta_id', $oferta->id)->count()`, exponiendo `'total_solicitudes'` y `'solicitudes_count'`.
  - En `getAlumnosConPractica`: asegurada la disponibilidad de observaciones y nombre de alumno para posibilitar la consulta de observaciones en alumnos con prácticas ya formalizadas.
- **Vista (`resources/views/practicas/grupos/show.blade.php`)**:
  - En el listado de **Plazas disponibles**:
    - Cabecera modificada de "Plazas libres" a **"Solicitudes"**.
    - Celda actualizada para reflejar el número total de alumnos solicitantes de la oferta (`$of['total_solicitudes']`), preservando la columna "Detalle asignación" (`$of['plazas_asignadas'] / $of['total_plazas'] asignadas`).
    - Versión móvil adaptada con `{{ $of['total_solicitudes'] }} solicitudes`.
  - En los listados de alumnos (sin práctica y con práctica asignada):
    - El distintivo de observaciones `💬 N obs.` es ahora un botón interactivo accesible que invoca `openObservaciones(nombre, obs)`.
  - **Modal flotante de observaciones**:
    - Implementado con Alpine.js (`modalObsOpen`, `modalAlumnoNombre`, `modalObservaciones`).
    - Incluye animación de apertura/cierre, fondo difuminado (backdrop), cierre al hacer clic fuera o pulsar la tecla Escape, cabecera con nombre del alumno y conteo de observaciones, listado con tarjeta para cada observación (docente, fecha, puesto propuesto, título y contenido con saltos de línea preservados) y botón de cierre.
- **Tests automatizados (`tests/Feature/PracticasGruposSolicitudesYModalObservacionesTest.php`)**:
  - Creados 3 tests completos verificando:
    1. Renderizado de la columna "Solicitudes", conteo exacto de solicitudes y persistencia de "Detalle asignación".
    2. Botón interactivo de observaciones y presencia del modal con atributos y campos dinámicos.
    3. Visualización y soporte de observaciones para alumnos con práctica confirmada.
  - 21 aserciones pasando al 100%.

## 2026-11-23 — Prácticas con múltiples alumnos, código de convenio 'Varios' y unificación de prácticas de Cívica

- **Base de Datos y Migración (`database/migrations/2026_11_23_230000_create_alumno_practica_table.php`)**:
  - Convertida la columna `alumno_id` en la tabla `practicas` a nullable para admitir prácticas compartidas sin obligatoriedad de un único alumno principal.
  - Creada tabla pivote `alumno_practica` con columnas `practica_id`, `alumno_id`, `timestamps` e índice único compuesto `['practica_id', 'alumno_id']`.
  - Migradas todas las prácticas preexistentes en la base de datos hacia la tabla pivote `alumno_practica`.
  - Unificadas las 4 prácticas registradas de Cívica (oferta de prácticas ID 2781) en una única práctica (ID 1120):
    - Asociados los 4 alumnos (IDs 391, 409, 1018 y 6657) en `alumno_practica`.
    - Actualizado su código de convenio a `2DAM M_Cívica_Varios`.
    - Eliminadas las prácticas redundantes 1121, 1122 y 1123, consolidando la tutorización laboral y docente en una sola práctica.
- **Modelos y Lógica de Convenio (`app/Models/Practica.php`, `app/Models/Alumno.php`, `app/Services/NotificacionService.php`)**:
  - En `Practica`:
    - Incorporada relación `alumnos(): BelongsToMany` vinculada a la tabla pivote `alumno_practica` con timestamps.
    - Mantenida la relación `alumno(): BelongsTo` para total retrocompatibilidad con consultas heredadas.
    - Añadido hook en `booted` para asociar automáticamente el `alumno_id` a `alumnos()` si no estuviese registrado en la tabla pivote.
    - Añadido accessor `nombre_alumnos` para mostrar de forma limpia `Varios alumnos (N)` o el nombre del alumno individual.
    - Actualizados métodos `generarCodigoConvenio` y `generarCodigoConvenioParaPractica`: cuando la práctica cuenta con más de un alumno asociado, la parte del alumno en el código se establece automáticamente en `Varios` (ej. `{GRUPO}_{EMPRESA}_Varios`), y cuando cuenta con uno solo genera el formato `{GRUPO}_{EMPRESA}_{ALUMNO}` (ej. `2DAW M_Innovasur_A. Megías`).
    - Actualizado método de validación `validarDatos` para aceptar tanto `alumno_ids` (array) como `alumno_id` (individual).
  - En `Alumno`:
    - Relación `practicas(): BelongsToMany` actualizada para consultar a través de la tabla pivote `alumno_practica`.
  - En `NotificacionService`:
    - Método `practicaFormalizada` adaptado para notificar a todos los alumnos asociados a la práctica, garantizando que todos reciban su comunicado y aviso oficial de formalización.
- **Formalización de Ofertas y CRUD de Prácticas (`app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/PracticaController.php`, `app/Http/Controllers/GrupoPracticaController.php`)**:
  - En `OfertaPracticaController@formalizarPracticas`:
    - Al formalizar la oferta con los alumnos seleccionados, ahora se crea **una única práctica** vinculada a todos ellos en lugar de crear N prácticas duplicadas.
    - Se calcula el código de convenio con sufijo `Varios` si son varios alumnos, se sincroniza la relación `alumnos()`, se actualizan sus solicitudes a `aceptado`, se notifica a todos los alumnos y se les desasigna de las demás ofertas activas.
  - En `PracticaController`:
    - En `create` y `store`: soporte para selección múltiple de alumnos (`alumno_ids[]`), validación de aptitud de cada candidato con `puedeHacerPracticas()`, autorización de profesor para cada uno, cálculo de código con `Varios` cuando hay múltiples alumnos y sincronización de `alumnos()`.
    - En `show` y `edit`: carga de todos los alumnos asignados y gestión de la lista de alumnos en el formulario de edición.
    - En `update`: actualización de los alumnos vinculados mediante `$practica->alumnos()->sync($alumnoIds)` y recálculo dinámico del código de convenio según el nuevo número de alumnos.
    - En `misPracticas`: consulta que comprueba tanto `alumno_id` como la presencia en la tabla pivote `alumno_practica`.
    - En `authorizeProfesorPractica`: validación que autoriza al docente si es tutor docente de la práctica o tiene acceso a cualquiera de los alumnos asociados a ella.
  - En `GrupoPracticaController`:
    - En `getAlumnosSinPractica`, `getOfertasConPlazasLibres` y `getAlumnosConPractica`, adaptadas las consultas para comprobar la tabla pivote `alumno_practica`.
- **Vistas e Interfaz de Usuario (`resources/views/practicas/*.blade.php`, `resources/views/empresas/show.blade.php`, `resources/views/profesores/show.blade.php`)**:
  - `practicas/create.blade.php`: selector interactivo con Alpine.js para añadir y quitar alumnos dinámicamente mediante chips/etiquetas, aviso informativo de práctica grupal con código `_Varios` y envío de `alumno_ids[]`.
  - `practicas/edit.blade.php`: selector interactivo para modificar los alumnos asociados a una práctica existente.
  - `practicas/show.blade.php`: bloque de alumnado que muestra la lista completa de alumnos asignados con enlaces directos a sus perfiles cuando la práctica tiene más de un alumno.
  - `practicas/index.blade.php`: columna de alumno con indicador visual destacado `Varios alumnos (N)` y tooltip con la lista de nombres.
  - `empresas/show.blade.php` y `profesores/show.blade.php`: renderizado adaptativo que muestra los nombres de todos los alumnos en prácticas compartidas.
- **Tests Automatizados (`tests/Feature/PracticasMultiplesAlumnosTest.php`)**:
  - Suite de 6 tests y 41 aserciones superados al 100%:
    1. Creación directa de práctica con múltiples alumnos crea 1 sola práctica con sufijo `_Varios`.
    2. Creación directa con 1 solo alumno mantiene el formato individual `{GRUPO}_{EMPRESA}_{ALUMNO}`.
    3. Formalización de oferta con múltiples alumnos crea una única práctica compartida con código `_Varios` y todos los alumnos vinculados.
    4. Todos los alumnos asociados a una práctica compartida pueden visualizarla en su detalle y en `mis-practicas`.
    5. Actualización de práctica recalculando dinámicamente el código de convenio entre individual y `_Varios`.
    6. Renderizado en vistas `index` y `show` de prácticas con múltiples alumnos.

## 2026-11-23 — Calendarios de prácticas por curso y asignación de calendario estimado en ofertas

- **Base de Datos y Modelos (`database/migrations/2026_11_23_220000_create_calendarios_practicas_table.php`, `app/Models/CalendarioPractica.php`, `app/Models/CursoAcademico.php`, `app/Models/OfertaPractica.php`)**:
  - Creada tabla `calendarios_practicas` con campos `curso_academico_id`, `nombre`, `fecha_inicio`, `fecha_fin`, `horas_diarias` (decimal 4,2), `horas_totales` (unsigned smallint), `descripcion` (nullable text) e `is_active` (boolean, default true).
  - Añadida columna foránea `calendario_practica_id` (nullable, nullOnDelete) en la tabla `ofertas_practicas`.
  - Creado modelo `CalendarioPractica` con casts (`fecha_inicio:date`, `fecha_fin:date`, `horas_diarias:float`, `horas_totales:integer`, `is_active:boolean`), relaciones `cursoAcademico()` y `ofertasPracticas()`, scopes `active()` y `delCurso()`.
  - Añadida relación `calendariosPracticas(): HasMany` en `CursoAcademico`.
  - Añadida relación `calendarioPractica(): BelongsTo` en `OfertaPractica` y actualizado `$fillable`.
  - Creada factoría `database/factories/CalendarioPracticaFactory.php`.
- **Módulo y CRUD de Calendarios de Prácticas (`app/Http/Controllers/CalendarioPracticaController.php`, `routes/web.php`, `resources/views/calendarios_practicas/*.blade.php`)**:
  - Implementado `CalendarioPracticaController` con acciones `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`:
    - Control de acceso restringido a `ROLE_ADMIN` y `ROLE_COORDINADOR_DUAL` (y visualización de detalle para profesorado).
    - Filtrado reactivo por curso académico y búsqueda insensible a tildes con `StrSort::applySearch`.
    - Validación de fechas (`after_or_equal`), horas y campos obligatorios.
    - Control en `destroy` para impedir la eliminación si el calendario está asignado a ofertas de prácticas activas.
  - Creadas vistas Blade con interfaz moderna, responsive y soporte para modo oscuro:
    - `calendarios_practicas/index.blade.php`: listado con tarjetas resumen, filtros por curso, buscador y acciones rápidas.
    - `calendarios_practicas/create.blade.php` y `edit.blade.php`: formularios interactivos con información de cálculo orientativo.
    - `calendarios_practicas/show.blade.php`: ficha detallada del calendario con listado de ofertas asociadas.
  - Añadido enlace de navegación "Calendarios de Prácticas" bajo la sección "Prácticas y FCT" en el menú lateral (`resources/views/layouts/app.blade.php`).
- **Integración en Ofertas de Prácticas (`app/Http/Controllers/OfertaPracticaController.php`, `resources/views/ofertas/*.blade.php`)**:
  - En `ofertas.create` y `ofertas.edit`: incorporado selector de calendario de prácticas con los calendarios activos del curso académico, acompañado del texto informativo: *"Calendario estimado: indica las fechas orientativas y horas previstas para estas prácticas. Podrá adaptarse al formalizar las prácticas con el alumnado."*
  - En `ofertas.show`: bloque destacado con icono, nombre del calendario estimado, periodo previsto (`d/m/Y`), jornada diaria (`h/día`), total de horas estimadas y aviso explícito: `* Puede sufrir cambios o adaptarse al formalizar las prácticas`.
  - En `ofertas.show` (modal de formalización de prácticas): precarga automática de las fechas de inicio y fin desde el calendario de prácticas estimado de la oferta.
  - En `ofertas.compartida` (vista pública por token para empresas colaboradoras): bloque informativo del calendario estimado de prácticas con aviso de fechas orientativas.
- **Tests Automatizados (`tests/Feature/CalendariosPracticasTest.php`)**:
  - Suite completa con 8 tests y 40 aserciones superados al 100%:
    1. Visualización de índice por Administrador y Coordinador Dual.
    2. Control de acceso 403 para usuarios sin permisos (alumnado).
    3. Creación exitosa de calendario por Administrador.
    4. Validación de campos requeridos y coherencia de fechas (`fecha_fin` >= `fecha_inicio`).
    5. Edición y actualización de calendario existente.
    6. Eliminación de calendario no asignado a ofertas.
    7. Bloqueo de eliminación si el calendario está asignado a ofertas.
    8. Creación de oferta con calendario estimado, persistencia de la relación, renderizado en vista de detalle y en vista compartida de empresa.
  - Verificados 97 tests relacionados de ofertas y prácticas sin fallos ni regresiones.

## 2026-11-23 — Desasignación de alumnos de otras ofertas al formalizar prácticas y buscador insensible a tildes

- **Desasignación al Formalizar Prácticas (`app/Models/OfertaPractica.php`, `app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/PracticaController.php`)**:
  - Creado método estático `OfertaPractica::desasignarAlumnoDeOtrasOfertas(int $alumnoId, ?int $exceptOfertaId = null)`:
    - Recupera las solicitudes del alumno en las demás ofertas de prácticas y las elimina definitivamente (`$solicitud->delete()`), desasignando al alumno de dichas ofertas en lugar de dejar registros en estado `retirado`.
    - Si alguna de las otras ofertas afectadas se encontraba en estado `solicitada` y tras la eliminación ya no cuenta con más alumnos asignados activos (`whereIn('estado', ['aceptado', 'pendiente'])`), su estado se revierte de forma automática a `pendiente`.
  - En `OfertaPracticaController@formalizarPracticas`: sustituida la actualización a `retirado` por la llamada a `OfertaPractica::desasignarAlumnoDeOtrasOfertas($alumno->id, $oferta->id)` y actualizado el mensaje descriptivo de confirmación.
  - En `PracticaController@store`: al crear una práctica asociada a una oferta o de forma directa, se invoca `OfertaPractica::desasignarAlumnoDeOtrasOfertas` para desasignar al alumno del resto de ofertas.
- **Buscador Insensible a Tildes en Backend (`app/Support/StrSort.php`)**:
  - Implementados los métodos `ensureSqliteFunctions()`, `whereLike()`, `orWhereLike()` y `applySearch()` en `StrSort`:
    - En conexiones SQLite (entorno de pruebas y desarrollo local): asegura el registro de la función PDO `STR_SORT_KEY` y ejecuta consultas `STR_SORT_KEY(column) LIKE STR_SORT_KEY(?)`, normalizando caracteres acentuados tanto en las columnas como en los términos de búsqueda.
    - En conexiones MySQL / PostgreSQL: aprovecha la colación nativa `utf8mb4_unicode_ci` y, cuando el término de búsqueda incluye tildes, busca de forma transparente tanto la versión original como la versión normalizada sin tilde.
  - Actualizados todos los controladores que implementan búsqueda y filtrado:
    - `AlumnoController.php` (búsqueda en `users.name` y `users.email`).
    - `EmpresaController.php` (búsqueda en `nombre`, `cif`, `email`, `telefono`, `telefono_2`).
    - `OfertaPracticaController.php` (búsqueda en `descripcion`, `especialidad_requerida`, `empresa.nombre`, `empresa.cif`).
    - `PracticaController.php` (búsqueda en `alumno.user.name` y `empresa.nombre`).
    - `ProfesorController.php` (búsqueda en `users.name` y `users.email`).
    - `ProyectoController.php` (búsqueda en `titulo` y `descripcion` en listado general y en portfolio público).
    - `Admin/UserController.php` (búsqueda en `name` y `email`).
    - `Admin/CambioController.php` (búsqueda en `descripcion` y `campo`).
    - `Admin/Estructura/GrupoController.php` (búsqueda de alumnos candidatos para grupo en `name` y `email`).
    - `AnotacionController.php` (filtro por nombre de alumno en `alumno.user.name`).
    - `CalificacionController.php` (filtro por nombre de alumno en `alumno.user.name`).
- **Buscador Insensible a Tildes en JavaScript (`resources/views/mensajes/create.blade.php`, `resources/views/auth/register.blade.php`)**:
  - En `mensajes.create`: incorporada la función de normalización `normalizeText(str)` (`.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()`) en el componente Alpine.js para la búsqueda reactiva de alumnos y el filtrado de empresas/profesores.
  - En `auth.register`: implementada la normalización de texto en el buscador de grupos y ciclos para permitir filtrar indistintamente con o sin acentos.
- **Factorías y Tests (`database/factories/SolicitudPracticaFactory.php`, `tests/Feature/BuscadorTildesYDesasignarOtrasOfertasTest.php`, `tests/Feature/FormalizarOfertaAPracticasTest.php`)**:
  - Ajustado `SolicitudPracticaFactory` para establecer por defecto el estado `'pendiente'`.
  - Creada suite de pruebas automatizadas `tests/Feature/BuscadorTildesYDesasignarOtrasOfertasTest.php` con 9 tests y 58 aserciones superadas al 100%:
    1. Desasignación completa del alumno en otras ofertas al formalizar (`assertDatabaseMissing`).
    2. Reversión de estado de oferta afectada de `solicitada` a `pendiente`.
    3. Desasignación de otras ofertas al registrar práctica directamente en `PracticaController@store`.
    4. Búsqueda en alumnado con y sin tildes (`garcia` / `garcía`).
    5. Búsqueda en empresas con y sin tildes (`alhendin` / `alhendín`, `optica` / `electrónica`).
    6. Búsqueda en ofertas con y sin tildes (`programacion` / `programación`, `administracion`).
    7. Búsqueda en profesorado con y sin tildes (`ramon` / `ramón`).
    8. Búsqueda en prácticas con y sin tildes por alumno y por empresa (`martin` / `martínez`).
    9. Búsqueda en proyectos con y sin tildes (`medica` / `médica`, `clinica`).
  - Verificados 84 tests de ofertas y prácticas con 252 aserciones pasando al 100%.

## 2026-11-20 — Campo «Tengo número de la seguridad social» con presentación destacada condicional y migración de alumnos de 2º

- **Base de Datos y Migración (`database/migrations/2026_11_20_160000_add_tiene_numero_seguridad_social_to_alumnos_table.php`)**:
  - Incorporada columna `tiene_numero_seguridad_social` (boolean, default false) a la tabla `alumnos`.
  - En la propia migración se implementó la actualización de la base de datos para marcar automáticamente con `tiene_numero_seguridad_social = true` a todo el alumnado matriculado en 2º curso que ya hubiera realizado prácticas en 1º curso (`$alumno->esSegundoCurso() && ($alumno->haRealizadoPracticasPrimero() || $alumno->practicas()->exists())`), actualizando 87 alumnos en el sistema.
- **Modelos y Factorías (`app/Models/Alumno.php`, `database/factories/AlumnoFactory.php`)**:
  - Añadido `tiene_numero_seguridad_social` a `$fillable` y como `'boolean'` a `$casts` del modelo `Alumno`.
  - Definido `tiene_numero_seguridad_social => false` en la factoría de alumnos.
- **Controladores y Peticiones (`app/Http/Controllers/ProfileController.php`, `app/Http/Controllers/AlumnoController.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `routes/web.php`)**:
  - En `ProfileUpdateRequest` y `ProfileController@update`: admitido y persistido el campo `tiene_numero_seguridad_social`.
  - Creada acción rápida `POST /profile/seguridad-social` (`ProfileController@confirmarSeguridadSocial`) para permitir confirmar el check con un solo clic tanto desde el Dashboard como desde la ficha de detalle del alumno.
  - En `AlumnoController@store` y `AlumnoController@update`: habilitada la gestión administrativa de este campo para profesorado y administradores.
- **Interfaz de Usuario y Vistas (`resources/views/profile/partials/update-profile-information-form.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/alumnos/show.blade.php`, `resources/views/alumnos/create.blade.php`, `resources/views/alumnos/edit.blade.php`)**:
  - En `profile.edit` (formulario de perfil): mientras el alumno no tenga marcado el check, se muestra en un contenedor destacado en ámbar de alta visibilidad con icono de advertencia, el check *"Tengo número de la seguridad social"* y la aclaración exacta: *"Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo"*. Una vez marcado, el contenedor cambia a presentación limpia y discreta exclusivamente informativa (borde estándar, sin color de resalte y omitiendo la aclaración larga).
  - En `dashboard`: para todo alumno que no haya confirmado el check, se muestra un banner destacado superior con aviso y botón de confirmación inmediata *"Confirmar: Ya lo tengo"*. Al confirmarlo, el aviso desaparece del panel principal.
  - En `alumnos.show`: presentación condicional: destacado con advertencia si está pendiente y badge verde informativo discreto si ya está confirmado.
  - En `alumnos.create` y `alumnos.edit`: añadido el selector de seguridad social.
- **Tests y Validación (`tests/Feature/AlumnoNumeroSeguridadSocialTest.php`)**:
  - Creada suite de pruebas con 9 tests y 35 aserciones verificando: presentación destacada con aclaración cuando está pendiente, presentación informativa sin aclaración cuando está confirmado, actualización de perfil, confirmación rápida con 1 clic, visualización condicional en Dashboard y en ficha de alumno, gestión administrativa en CRUD de alumnos, y lógica de migración para alumnos de 2º.
  - Verificados 35 tests del módulo de alumnado con 164 aserciones pasando al 100%.

## 2026-11-16 — Tutor docente obligatorio al crear prácticas y al confirmar oferta de prácticas

- **Base de Datos y Migración (`database/migrations/2026_11_16_110000_add_tutor_docente_id_to_practicas_table.php`)**:
  - Incorporada columna `tutor_docente_id` (foreign key hacia la tabla `profesores(id)`, nullable en BD para respetar registros históricos previos, con borrado restrictivo e índice correspondiente).
- **Modelo Practica y Profesor (`app/Models/Practica.php`, `app/Models/Profesor.php`)**:
  - En `Practica.php`:
    - Añadido `tutor_docente_id` al atributo `$fillable`.
    - Definida la relación `tutorDocente(): BelongsTo` vinculando con el modelo `Profesor`.
    - En el validador `validarDatos(array $datos)`: agregada regla `'tutor_docente_id' => 'required|exists:profesores,id'` con mensaje personalizado en español: `"Debes asignar un tutor docente a las prácticas."`.
  - En `Profesor.php`:
    - Definida la relación inversa `practicasTutorizadas(): HasMany` vinculando con el modelo `Practica`.
- **Controlador de Prácticas (`app/Http/Controllers/PracticaController.php`, `app/Http/Controllers/ProfesorController.php`)**:
  - En `PracticaController@create`: se obtienen los profesores activos (`Profesor::active()->with('user')`), se preselecciona el tutor docente si el usuario autenticado es profesor o según el tutor de prácticas del alumno, y se suministran a la vista.
  - En `PracticaController@store` y `PracticaController@update`: se exige obligatoriamente `'tutor_docente_id' => 'required|exists:profesores,id'`, bloqueando la confirmación de cualquier práctica que carezca de tutor docente asignado.
  - En `PracticaController@show`: se incluye la relación `tutorDocente.user` en la carga ansiosa.
  - En `PracticaController@authorizeProfesorPractica`: se autoriza el acceso a la práctica si el profesor autenticado es el tutor docente asignado (`$practica->tutor_docente_id === $user->profesor->id`).
  - En `ProfesorController@show`: se incluyen las prácticas tutorizadas por el profesor en su panel de perfil docente.
- **Formalización de Ofertas a Prácticas (`app/Http/Controllers/OfertaPracticaController.php`, `resources/views/ofertas/show.blade.php`)**:
  - En `OfertaPracticaController@show`: se cargan los profesores activos (`Profesor::active()->with('user')`) y se calcula el `$tutorDocenteDefaultId` para precargarlo en el formulario modal.
  - En `resources/views/ofertas/show.blade.php`: incorporado en el modal de formalización el selector obligatorio de tutor docente asignado (`<select name="tutor_docente_id" required>`), con badges y estilos unificados.
  - En `OfertaPracticaController@formalizarPracticas`: se valida obligatoriamente `'tutor_docente_id' => ['required', 'exists:profesores,id']`, asignándolo a cada una de las prácticas oficiales generadas para los alumnos seleccionados.
- **Vistas y UI (`resources/views/practicas/create.blade.php`, `resources/views/practicas/edit.blade.php`, `resources/views/practicas/show.blade.php`, `resources/views/alumnos/show.blade.php`, `resources/views/practicas/grupos/show.blade.php`)**:
  - En `practicas.create` y `practicas.edit`: selector obligatorio de Tutor Docente con listado de profesores activos y preselección inteligente.
  - En `practicas.show`: nuevo bloque destacado "Tutoría Docente del Centro" con nombre, especialidad y correo corporativo del profesor asignado.
  - En `alumnos.show` y `practicas.grupos.show`: detalle del tutor docente asignado visible para facilitar el seguimiento académico.
- **Factorías y Tests (`database/factories/PracticaFactory.php`, `tests/Feature/PracticaTutorDocenteTest.php`)**:
  - Actualizado `PracticaFactory` asignando por defecto `'tutor_docente_id' => fn () => Profesor::factory()`.
  - Creada suite de pruebas automatizadas `tests/Feature/PracticaTutorDocenteTest.php` con 8 tests y 27 aserciones verificando obligatoriedad, persistencia, exclusión de docentes inactivos, validación en formalización y visualización.
  - Actualizadas suites de ofertas y prácticas (`PracticaModuleTest`, `FormalizarOfertaAPracticasTest`, `OfertaNotificacionesAsignacionYCierreTest`, `OfertaEstadosAndNotificacionesFixTest`, `OfertaPracticaTest`), alcanzando 58 tests y 200 aserciones pasando al 100%.

## 2026-11-16 — Buscador de empresas incluye cualquier tipo de empresa por defecto al buscar por nombre

- **Controlador (`app/Http/Controllers/EmpresaController.php`)**:
  - Al realizar una consulta con término de búsqueda en el listado de empresas (`$request->filled('search')`), los valores por defecto de los filtros `active` y `admite_alumnos` cambian a `'todas'` en lugar de `'1'`, permitiendo que en los resultados de búsqueda figuren tanto empresas activas como inactivas, así como aquellas que no admiten alumnado este curso (empresas ocultas por defecto).
  - Si el usuario selecciona explícitamente un filtro específico (como `active = 1` o `admite_alumnos = 0`), se respeta la selección manual.
  - Sin búsqueda activa, se mantienen los valores por defecto habituales (solo activas y que cogen alumnado).
- **Interfaz de Usuario (`resources/views/empresas/index.blade.php`)**:
  - Implementada reactividad en la barra de búsqueda y filtros con Alpine.js (`searchTerm`, `activeVal`, `admiteVal`, `onSearchInput`): al escribir en el campo de búsqueda por nombre, los selectores de filtro cambian automáticamente a *"Todas las empresas"* y *"Todas las disponibilidades"*. Al borrar el texto de búsqueda, retornan de forma automática a los valores iniciales por defecto a menos que hayan sido modificados manualmente.
- **Tests y Validación (`tests/Feature/BuscadorEmpresasIncluyeOcultasTest.php`, `tests/Feature/EmpresaAdmiteAlumnosCursoActualTest.php`)**:
  - Creada suite de pruebas con 6 tests y 23 aserciones superadas al 100%.
  - Actualizado test de comportamiento de búsqueda y verificados los 66 tests del módulo de empresas con 292 aserciones pasando.

## 2026-11-13 — Visualización del nombre y DNI del responsable de la empresa y DNI del tutor laboral en el detalle de la práctica

- **Vista de Detalle de Práctica (`resources/views/practicas/show.blade.php`)**:
  - Reestructurada la presentación visual de la práctica confirmada en bloques organizados y semánticos:
    - **Empresa Colaboradora y Responsable**: visualiza el nombre de la empresa colaboradora, CIF, nombre de la persona responsable (`empresa.responsable_nombre`) y su DNI (`empresa.responsable_dni`).
    - **Tutoría Laboral**: visualiza el nombre del tutor laboral asignado (`tutorLaboral.nombre`) y el DNI del tutor laboral (`tutorLaboral.dni`).
    - Manejo elegante de campos nulos o no cumplimentados mostrando `"No especificado"` o `"Sin asignar"`.
  - Botón de navegación "Volver" dinámico para redirigir al panel o al listado según el rol del usuario autenticado.
- **Autorización y Control de Acceso (`app/Http/Controllers/PracticaController.php`)**:
  - En `PracticaController@show`: autorizada la visualización para usuarios con rol Alumno (`ROLE_ALUMNO`) exclusivamente respecto a sus propias prácticas (`(int) $practica->alumno_id === (int) $user->alumno?->id`), bloqueando intentos de acceso no autorizados con error 403 Forbidden.
- **Vistas Complementarias (`resources/views/alumnos/show.blade.php`, `resources/views/practicas/grupos/show.blade.php`, `app/Http/Controllers/GrupoPracticaController.php`)**:
  - En la ficha del alumno (`alumnos.show`), sección "Prácticas / FCT en Curso": se detalla el responsable de la empresa (con su DNI) y el tutor laboral (con su DNI) junto a un enlace directo para consultar el detalle completo de la práctica.
  - En el seguimiento de prácticas por grupo (`practicas.grupos.show`): tanto en la tabla para escritorio como en las tarjetas móviles, se incluye la información del responsable de empresa, su DNI y el tutor laboral con su DNI, optimizando la consulta con carga ansiosa (`with('tutorLaboral')`) en el controlador.
- **Tests y Validación (`tests/Feature/PracticaShowResponsableYDniTest.php`)**:
  - Creada suite de pruebas automatizadas con 6 tests y 27 aserciones verificando:
    - Visualización del nombre del responsable, su DNI y el DNI del tutor laboral en `practicas.show`.
    - Manejo correcto de valores por defecto cuando los datos no están cumplimentados.
    - Acceso autorizado para el alumno a su propia práctica confirmada.
    - Restricción 403 para alumnos que intenten consultar la práctica de otro compañero.
    - Visualización de los datos del responsable y tutor en `alumnos.show` y `practicas.grupos.show`.
  - Verificados 39 tests de prácticas y convenios con 118 aserciones pasando al 100%.

## 2026-11-13 — Formalizar oferta de prácticas a prácticas oficiales con código de convenio copiable y exclusión de otras ofertas

- **Base de Datos y Modelo (`database/migrations/2026_11_13_120000_add_codigo_convenio_to_practicas_table.php`, `app/Models/Practica.php`)**:
  - Incorporada columna `codigo_convenio` (string 120, nullable, indexada) a la tabla `practicas`.
  - En `Practica.php`:
    - Añadido `codigo_convenio` a `$fillable`.
    - Implementados métodos generadores normalizados:
      - `generarCodigoGrupo(?Grupo $grupo)`: genera el código del grupo a partir del curso, ciclo y turno (ej. `2DAW M`, `2DAW T`, `1DAM M`).
      - `generarCodigoEmpresa(?Empresa $empresa)`: extrae las 9 primeras letras/caracteres del nombre de la empresa colaboradora (ej. `Innovasur`, `Aircury`, `Academia`).
      - `generarCodigoAlumno(?string $nombreCompleto)`: formatea la inicial del nombre de pila seguido de punto y primer apellido (ej. `A. Megías` para Alejandro Megías Moles o Antonio Megías).
      - `generarCodigoConvenio(?Grupo $grupo, ?Empresa $empresa, ?Alumno $alumno)`: combina los elementos en el formato especificado `{GRUPO}_{EMPRESA}_{ALUMNO}` (ej. `2DAW M_Innovasur_A. Megías`).
      - `generarCodigoConvenioParaPractica(Practica $practica)`: resuelve automáticamente el grupo correspondiente y genera el código de convenio de la práctica.
    - Hook de modelo `booted()` con evento `creating` para auto-generar el código de convenio si no se proporciona expresamente.
- **Controlador y Reglas de Negocio (`app/Http/Controllers/OfertaPracticaController.php`, `app/Http/Controllers/PracticaController.php`)**:
  - Implementado `canFormalizarPracticas(OfertaPractica $oferta): bool`, autorizando a usuarios con rol `admin`, `coordinador_dual` o `profesor` para formalizar las ofertas (las empresas no formalizan convenios académicos de forma unilateral).
  - Implementado `formalizarPracticas(Request $request, OfertaPractica $oferta): RedirectResponse`:
    - Valida los `alumno_ids` seleccionados por el docente/coordinador/admin.
    - Ejecuta en una transacción de base de datos la creación/actualización del registro de `Practica` para cada alumno confirmado con su correspondiente `codigo_convenio`.
    - Marca la solicitud del alumno en dicha oferta como `aceptado`.
    - Retira automáticamente al alumno de todas las demás ofertas activas en las que figurase (`SolicitudPractica::where('alumno_id', $alumnoId)->where('oferta_id', '!=', $ofertaId)->whereIn('estado', ['pendiente', 'aceptado'])->update(['estado' => 'retirado'])`).
    - Actualiza el estado de la oferta a `cerrada`.
    - Envía notificación oficial al alumno mediante `NotificacionService::practicaFormalizada`.
    - Marca las candidaturas no seleccionadas de esa oferta como `rechazado`.
  - En `PracticaController@store`: se añade la extracción automática del alumno de otras ofertas (`retirado`) cuando se crea una práctica vinculada a una oferta.
- **Rutas (`routes/web.php`)**:
  - Registrada la ruta `POST /ofertas/{oferta}/formalizar-practicas` con nombre `ofertas.formalizar-practicas`.
- **Interfaz de Usuario y Botones de Copia (`ofertas/show.blade.php`, `practicas/show.blade.php`, `practicas/grupos/show.blade.php`)**:
  - En `ofertas/show.blade.php`:
    - Añadido botón "Formalizar prácticas" en la botonera superior y en la barra de acciones de candidaturas para ofertas no cerradas.
    - Desarrollado modal interactivo Alpine.js que lista a los candidatos con casillas de verificación, vista previa en tiempo real de su Código de Convenio generado, selector de fechas y tutor laboral.
    - Banner informativo tras la formalización que detalla los códigos generados y ofrece botón de copiar para cada alumno.
    - En la tabla de alumnado asignado, para cada alumno con práctica creada se muestra el distintivo de su `codigo_convenio` junto a un botón de copia al portapapeles (`navigator.clipboard.writeText`) con feedback reactivo "¡Copiado!".
  - En `practicas/show.blade.php`: incorporado bloque destacado con el código de convenio y botón de copia.
  - En `practicas/grupos/show.blade.php`: agregada la columna "Código Convenio" con botón de copia en la tabla de escritorio y en las tarjetas para dispositivos móviles.
- **Tests y Validación**:
  - Creada suite de pruebas automatizada `tests/Feature/FormalizarOfertaAPracticasTest.php` con 8 tests y 32 aserciones superados al 100%.
  - Ejecutada suite completa de verificación relacionada con 64 tests y 243 aserciones pasando al 100%.

## 2026-11-13 — Permiso a Coordinador Dual para editar cualquier oferta y asignarle alumnos sin importar creador

- **Controlador y Reglas de Autorización (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - En `canEditOferta(OfertaPractica $oferta)`: se incorporó la comprobación `$user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL])`, facultando al Coordinador Dual para editar (`ofertas.edit`), actualizar (`ofertas.update`), consultar solicitudes (`ofertas.solicitudes`) y eliminar (`ofertas.destroy`) cualquier oferta de prácticas, con independencia de si fue creada por un profesor, por una empresa o por otro usuario.
  - En `canEnviarOferta(OfertaPractica $oferta)`: se garantizó que los usuarios con rol Coordinador Dual (`ROLE_COORDINADOR_DUAL`) tengan permisos directos para acceder al formulario de asignación (`ofertas.enviar-form`) y asignar o actualizar alumnos en la oferta (`ofertas.enviar`).
  - En la vista de detalle de la oferta (`ofertas.show`), las variables `$thisCanEdit` y `$thisCanEnviar` se resuelven a `true` para los coordinadores duales, mostrando de manera clara los botones "Editar oferta" y "Asignar alumnos".
- **Tests y Validación**:
  - Creada suite de pruebas automatizada `tests/Feature/OfertaCoordinadorDualEditarYAsignarTest.php` con 7 tests y 31 aserciones superadas al 100%:
    1. Edición y actualización por coordinador dual de ofertas creadas por profesores.
    2. Edición y actualización por coordinador dual de ofertas creadas por empresas colaboradoras.
    3. Asignación y envío de alumnos por coordinador dual a ofertas creadas por profesores.
    4. Asignación y envío de alumnos por coordinador dual a ofertas creadas por empresas.
    5. Visualización garantizada de los botones de acción ("Editar oferta" y "Asignar alumnos") en `ofertas.show` para coordinadores duales.
    6. Mantenimiento de la restricción para profesores regulares (no creadores ni coordinadores), bloqueando su edición con 403 Forbidden.
    7. Eliminación de ofertas por parte del coordinador dual.
  - Verificada la suite completa de ofertas con 42 tests y 212 aserciones pasando al 100%.

## 2026-11-13 — Envío de mensajes por correo electrónico al alumnado de una oferta de prácticas

- **Controlador y Lógica de Negocio (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - Implementado el método `canContactarAlumnos(OfertaPractica $oferta): bool` que autoriza a usuarios con rol `admin`, `coordinador_dual`, `profesor`, y a usuarios de tipo `empresa` sobre ofertas pertenecientes a su propia empresa, impidiendo el acceso a alumnos y empresas ajenas.
  - Implementado el método `enviarMensajeAlumnos(Request $request, OfertaPractica $oferta): RedirectResponse`:
    - Validación de campos: `asunto` (requerido, string, max:255), `mensaje` (requerido, string, min:3) y `alumno_ids` (array opcional de IDs de alumnos).
    - Carga únicamente a los alumnos con solicitudes activas (`whereIn('estado', ['aceptado', 'pendiente'])`), excluyendo de forma automática a los alumnos retirados/desasignados.
    - Registro del comunicado en la tabla de base de datos `mensajes` (`tipo_destinatario = 'alumnos_oferta'`) y asociación en la tabla pivote `mensaje_destinatarios` para trazabilidad y acuse de lectura.
    - Envío de correos electrónicos mediante `NotificacionService::enviar` (utilizando `Mail` y la plantilla oficial `NotificacionMailable`) a cada alumno destinatario con el remitente correspondiente y cabecera `reply-to` para respuesta directa.
    - Creación simultánea de notificación in-app con enlace a la oferta.
    - Redirección a `ofertas.show` con mensaje flash de éxito indicando el número exacto de alumnos notificados.
- **Ruta y Endpoints (`routes/web.php`)**:
  - Definida la ruta `POST /ofertas/{oferta}/mensaje-alumnos` con nombre `ofertas.mensaje-alumnos` protegida bajo los middlewares `auth`, `active` y `rgpd`.
- **Interfaz de Usuario y Modal Interactivo (`resources/views/ofertas/show.blade.php`)**:
  - Añadido botón "Mensaje a alumnos" en la botonera principal superior de la oferta (`header actions`) y botón "Contactar alumnado" en la cabecera de la sección de solicitudes y alumnado asignado.
  - Desarrollada ventana modal interactiva en Alpine.js (`modalMensajeOpen: false`) que incluye:
    - Selector interactivo de alumnos destinatarios con casillas de verificación (todos preseleccionados por defecto) y botones rápidos para "Marcar todos" o "Desmarcar todos".
    - Campo de asunto del mensaje precompletado con la especialidad y empresa de la oferta.
    - Área de texto para la redacción del cuerpo del comunicado.
    - Aviso informativo indicando que el mensaje se remitirá directamente al correo de cada alumno y a sus notificaciones.
    - Botón de envío que muestra dinámicamente el conteo de alumnos seleccionados y se deshabilita si no hay ningún alumno marcado.
- **Tests y Validación**:
  - Creada suite de pruebas automatizada `tests/Feature/OfertaMensajeAlumnosTest.php` con 8 tests y 37 aserciones superadas al 100%, verificando la visualización del botón y modal, el envío de correos vía Mail fake a todos o subconjuntos de alumnos, la recepción por alumnos, la autorización por roles (profesor, empresa propia, rechazo a empresa ajena y a alumno), la exclusión de alumnos retirados y la validación de campos obligatorios.
  - Verificada la ejecución de toda la batería de ofertas (35 tests, 181 aserciones pasando al 100%).

## 2026-11-12 — Redirección a dashboard en raíz para usuarios autenticados y eliminación de perfil/logout del menú lateral

- **Redirección en Raíz (`app/Http/Controllers/ProyectoController.php`)**:
  - En `ProyectoController@portfolio`: se añadió comprobación anticipada `if (Auth::check()) { return redirect()->route('dashboard'); }`.
  - Cuando un usuario con sesión iniciada visita la URL raíz (`/`), es redirigido inmediatamente a su panel principal (`/dashboard`), ahorrando pasos innecesarios.
  - Los visitantes no autenticados (invitados) continúan accediendo directamente al portfolio público con código HTTP 200.
- **Simplificación y Limpieza del Menú Lateral (`resources/views/layouts/app.blade.php`)**:
  - Se eliminó el bloque inferior redundante de pie de usuario (`@auth` en `#sidebar`) que contenía el avatar, nombre, email, botón "Perfil" (`route('profile.edit')`) y botón "Salir" (`route('logout')`).
  - Todas las acciones de perfil y sesión se gestionan exclusivamente desde el menú desplegable superior en la cabecera (`header`), el cual incluye la información de cuenta, enlace a "Perfil y Configuración", "Mi Perfil Docente", "Panel de Administración" y "Cerrar Sesión".
  - El contenedor de navegación `<nav class="flex-1 overflow-y-auto ... min-h-0">` aprovecha ahora la totalidad de la altura del sidebar, mejorando el espacio disponible para los accesos y el scroll interno.
- **Tests y Validación**:
  - Actualizado `tests/Feature/SidebarNavigationTest.php` para verificar la estructura sin el bloque inferior de perfil/salir.
  - Creada suite automatizada `tests/Feature/RootRedirectAndSidebarProfileCleanupTest.php` con 7 tests y 23 aserciones que validan:
    1. Acceso de invitados a `/` mostrando el portfolio público.
    2. Redirección de administradores autenticados desde `/` hacia `/dashboard`.
    3. Redirección de profesores autenticados desde `/` hacia `/dashboard`.
    4. Redirección de alumnos autenticados desde `/` hacia `/dashboard`.
    5. Redirección de empresas autenticadas desde `/` hacia `/dashboard`.
    6. Ausencia total del enlace de perfil y botón de salida en el menú lateral `#sidebar`.
    7. Presencia y operatividad del menú desplegable con perfil y logout en la barra superior.
  - Verificados los 14 tests de navegación y layout al 100%.

## 2026-11-12 — Exclusión de solicitudes desasignadas/retiradas en detalle de oferta, vista pública y descarga de CVs

- **Alineación de Conteo y Exclusión de Solicitudes Retiradas (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - En `OfertaPracticaController@show`: se cargan las solicitudes activas de la oferta filtrando por `whereIn('estado', ['aceptado', 'pendiente'])`. De este modo, tanto el contador del encabezado (`Alumnado Asignado y Solicitudes`) como la tabla principal muestran con exactitud los candidatos activos (ej. 14 en la oferta 3218), resolviendo la discrepancia con el formulario de asignación (`ofertas.enviar-form`).
  - Se obtienen las solicitudes retiradas (`estado = 'retirado'`) de forma independiente (`$solicitudesRetiradas`) y se pasan a la vista `ofertas.show`.
- **Vista Pública Compartida con Empresas (`resources/views/ofertas/compartida.blade.php`, `OfertaPracticaController@compartida`)**:
  - En `OfertaPracticaController@compartida`, se cargan únicamente las solicitudes activas (`whereIn('estado', ['aceptado', 'pendiente'])`), asegurando que el contador `Alumnos Asignados` refleje estrictamente los candidatos en curso.
  - En la plantilla `compartida.blade.php`, se incorpora doble salvaguarda defensiva para omitir cualquier registro retirado (`@continue`), impidiendo que empresas colaboradoras vean alumnos desasignados.
- **Descargas de CVs Seguras (ZIP e Individual)**:
  - En `descargarCvsZip`, `descargarCvsZipCompartida` y `generarZipCvs`, se procesan y empaquetan única y exclusivamente los CVs de alumnos con solicitudes activas.
  - En `descargarCvAlumno` y `descargarCvAlumnoCompartida`, si se intenta descargar el CV de un alumno cuya solicitud fue retirada, el sistema responde con `404 Not Found`.
- **Detalle de la Oferta (`resources/views/ofertas/show.blade.php`)**:
  - En la columna de estado, las solicitudes con estado `aceptado` se etiquetan con la insignia azul `Candidato` y las pendientes con `Pendiente`, reservando `Asignado` (verde) para aquellos con práctica formalizada.
  - Al pie del bloque de solicitudes, se incorpora un desplegable colapsable opcional (`x-data="{ open: false }"`) que permite a los docentes consultar el histórico de alumnos desasignados previamente con la fecha y hora de la desasignación, sin distorsionar el cómputo oficial de asignados.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/OfertaExclusionSolicitudesRetiradasTest.php` con 2 tests y 15 aserciones superadas al 100%, verificando la coherencia entre `show`, `compartida` y `descargar-cvs`.
  - Verificada la ejecución de la batería completa de pruebas de ofertas (`DesasignarAlumnoOfertaTest`, `OfertaEstadosAndNotificacionesFixTest`, `OfertaNotificacionesAsignacionYCierreTest`) con 27 tests y 144 aserciones pasando al 100%.

## 2026-11-12 — Check en alumnado "Este año no hace prácticas" (menor de 16 años, PRL) y exclusión de elegibilidad

- **Base de Datos y Modelo (`database/migrations/2026_11_12_140000_add_no_hace_practicas_este_ano_to_alumnos_table.php`, `app/Models/Alumno.php`)**:
  - Añadida columna booleana `no_hace_practicas_este_ano` (default `false`) a la tabla `alumnos`.
  - Agregado al `$fillable` y `$casts` (`'no_hace_practicas_este_ano' => 'boolean'`).
  - Actualizado el método central `puedeHacerPracticas()`: `return !$this->repitiendo_modulos_primero && !$this->no_hace_practicas_este_ano;`
  - Actualizado el query scope `scopePuedenHacerPracticas()` para filtrar automáticamente `where('no_hace_practicas_este_ano', false)`.
- **Controladores y Reglas de Negocio / Autorización**:
  - **`AlumnoController`**:
    - Actualizados métodos `store` y `update` con validación booleana de `no_hace_practicas_este_ano`.
    - Implementado método `updateSituacionPracticas(Request $request, Alumno $alumno)` vinculado a la ruta `PATCH /alumnos/{alumno}/situacion-practicas`. Permite a profesores (`ROLE_PROFESOR`), coordinadores duales (`ROLE_COORDINADOR_DUAL`) y administradores marcar y desmarcar directamente la situación de prácticas del alumno con feedback flash inmediato. Se bloquea el acceso a alumnos con código HTTP `403`.
  - **`PracticaController`**:
    - En `create`: los alumnos con el check marcado quedan automáticamente excluidos del selector y lista de alumnos.
    - En `store`: incorporada validación de servidor que comprueba `$alumno->puedeHacerPracticas()`, rechazando la petición con error `'alumno_id'` si el alumno tiene el check activo.
  - **`OfertaPracticaController`**:
    - En `enviarForm`: el cálculo de candidatos por grupo omite a cualquier alumno no elegible.
    - En `enviarAAlumnos`: validación defensiva para filtrar solo alumnos que cumplan `$alumno->puedeHacerPracticas()`.
    - En `postularse`: el alumno no puede postularse si `$alumno->puedeHacerPracticas()` es falso.
  - **`ProfileController` y `ProfileUpdateRequest`**:
    - Se garantiza que el propio alumno no pueda visualizar ni modificar este campo en su formulario de perfil (`profile.edit` / `profile.update`), restringiendo la modificación exclusivamente al profesorado y administración.
- **Interfaces de Usuario y Vistas**:
  - **`resources/views/alumnos/show.blade.php`**:
    - Añadida tarjeta "Situación de Prácticas para este Curso" que muestra el estado actual (insignias "🚫 Este año no hace prácticas", "⚠️ No hace prácticas (Repite 1º)" o "✓ Elegible para prácticas").
    - Si está marcado, se despliega una alerta informativa avisando que el alumno no aparecerá elegible para prácticas ni ofertas durante este curso escolar.
    - Para profesores, coordinadores y administradores se presenta un formulario interactivo directo con el checkbox y los casos más comunes explícitos:
      - *"Tiene menos de 16 años en el momento de comenzar las prácticas"*
      - *"No ha superado la Formación en Riesgos Laborales"*
  - **`resources/views/alumnos/edit.blade.php` y `create.blade.php`**:
    - Incorporado el checkbox "Este año no hace prácticas" con los casos comunes detallados para su gestión durante el alta o edición global de alumnos.
  - **`resources/views/alumnos/index.blade.php`**:
    - En la columna "Prácticas 2026-2027" (tabla desktop) y en las tarjetas móviles, se visualiza la insignia de advertencia `"No hace prácticas"` cuando el alumno tiene marcado el check.
- **Tests y Verificación**:
  - Creada suite automatizada `tests/Feature/AlumnoCheckNoHacePracticasEsteAnoTest.php` con 8 tests y 35 aserciones superadas al 100%:
    1. Profesor puede marcar y desmarcar el check vía `PATCH /alumnos/{alumno}/situacion-practicas`.
    2. Alumno no puede actualizarlo vía la ruta patch (403) ni a través de `profile.update`.
    3. Alumno con el check marcado no puede postularse a ofertas de prácticas.
    4. Alumno con el check marcado no aparece en la asignación de ofertas (`ofertas.enviar-form`) y se rechaza en `ofertas.enviar`.
    5. Alumno con el check marcado no aparece en `practicas.create` y es rechazado en `practicas.store`.
    6. Alumno con el check marcado no aparece en la lista de alumnos sin prácticas de `practicas.grupos.show`.
    7. Vista `alumnos.show` muestra la alerta explicativa y los casos más comunes, y `alumnos.index` muestra la insignia "No hace prácticas".
    8. Administrador puede marcar y desmarcar el check en los formularios de creación y edición.
  - Ejecutada la suite de pruebas relacionadas (`AlumnoIndexColumnasYColoresTest`, `AlumnoListadoColumnasCursosPracticasTest`, `AlumnoPracticasChecksTest`, `OrdenacionAlumnosEvaluacionPracticasTest`, `ListadosResponsiveTablesTest`) con 22 tests y 164 aserciones pasando al 100%.

## 2026-11-11 — Disposición en 2 filas de la barra de filtros y búsqueda en ventanas reducidas

- **Reorganización en 2 filas del Toolbar de Filtros (`resources/views/alumnos/index.blade.php`)**:
  - Se sustituyó la disposición forzada en fila única (`lg:flex-row`) por una maquetación adaptativa que adopta 2 filas limpias y equilibradas en pantallas medianas o ventanas estrechas (`flex-col 2xl:flex-row`).
  - **Fila 1:** El buscador por nombre/email se extiende al ancho completo (`w-full 2xl:flex-1`), garantizando máxima legibilidad del texto ingresado y su placeholder sin compresión.
  - **Fila 2:** Los selectores de filtro (`Grupo`, `Ciclos`, `Turno`) y los botones de acción (`Filtrar`, `Ampliar opciones de filtro`, `Limpiar`) se ubican en la fila inferior (`w-full 2xl:w-auto`), distribuyéndose con `justify-between` y protección contra desbordamientos visuales.
  - Se añadieron clases `whitespace-nowrap` a los botones de acción para impedir cortes de texto en pantallas compactas.
- **Prevención de desbordamiento en otras barras de filtro del sistema**:
  - En **Empresas** (`resources/views/empresas/index.blade.php`): buscador amplio en fila 1 y selectores de estado, admisión y seguimiento junto con botones en fila 2.
  - En **Profesores** (`resources/views/profesores/index.blade.php`): buscador amplio en fila 1 y filtros de tutoría y coordinación con botones en fila 2.
  - En **Ofertas de prácticas** (`resources/views/ofertas/index.blade.php`): buscador en fila 1 y selectores de especialidad y grupo en fila 2.
  - En **Prácticas** (`resources/views/practicas/index.blade.php`): buscador en fila 1 y selectores de estado, convenio y curso en fila 2.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/FiltrosToolbarResponsiveTest.php` con 2 tests y 14 aserciones, verificando la estructura en 2 filas en `alumnos.index` y las clases de protección responsiva en los demás listados.
  - Verificada la ejecución satisfactoria de toda la batería de tests relacionados (17 tests, 101 aserciones).

## 2026-11-11 — Cierre automático del menú lateral en pantallas <1050px, paginación en español y simplificación de columna grupos en alumnado

- **Cierre automático del menú lateral en pantallas < 1050 px (`resources/views/layouts/app.blade.php`)**:
  - En el componente raíz Alpine.js, se inicializa `sidebarDesktopOpen` como cerrado (`false`) si la anchura de la ventana es menor a 1050 px (`(window.innerWidth < 1050) ? false : ...`).
  - En la función de inicialización `init()`, se verifica nuevamente la resolución para asegurar que inicie replegado en dispositivos o ventanas con ancho inferior a 1050 px.
  - Se añadió un listener del evento `resize` de la ventana para cerrar dinámicamente el menú lateral (`sidebarDesktopOpen = false`) tan pronto como el usuario reduzca la ventana por debajo de 1050 px, y cerrar el overlay móvil (`sidebarOpen = false`) si se expande a escritorio.
  - En `toggleSidebar()`, se permite al usuario abrir o cerrar el menú manualmente en cualquier momento, pero la preferencia permanente en `localStorage` solo se persiste si la pantalla es de tamaño de escritorio amplio (`>= 1050 px`), evitando que una pantalla estrecha quede bloqueada con el menú abierto tras recargar.
- **Traducción integral de la paginación al español (`lang/es/pagination.php`, `lang/es.json`)**:
  - Creado el archivo de idioma `lang/es/pagination.php` con las claves oficiales de Laravel: `'previous' => '&laquo; Anterior'`, `'next' => 'Siguiente &raquo;'`, `'showing' => 'Mostrando'`, `'to' => 'a'`, `'of' => 'de'`, `'results' => 'resultados'`.
  - Creado `lang/es.json` con las traducciones de cadenas JSON para las plantillas que utilizan `__('Showing')`, `__('to')`, `__('of')`, `__('results')`, traduciendo con exactitud textos como *"Showing 1 to 15 of 204 results"* a *"Mostrando 1 a 15 de 204 resultados"*.
- **Simplificación de la columna de grupos en el listado de alumnado (`resources/views/alumnos/index.blade.php`)**:
  - Renombrada la cabecera de la columna a `<th>Grupos</th>`.
  - Se retiraron las insignias redundantes de ciclos formativos (`stitch-badge-info` con `$ciclo->codigo`) tanto en la tabla para ordenadores de escritorio como en las tarjetas para dispositivos móviles, dejando exclusivamente las insignias de los grupos en los que está matriculado el alumno (`$grp->nombre`), dado que la propia nomenclatura del grupo identifica con claridad el ciclo correspondiente (ej. 1º DAW Mañana, 2º DAM Tarde).
- **Tests y Verificación**:
  - Creada suite automatizada `tests/Feature/SidebarPaginacionYAlumnosGruposTest.php` con 3 tests y 16 aserciones, comprobando:
    1. La lógica de auto-cierre de sidebar bajo 1050px y registro de listener `resize`.
    2. La renderización de la paginación en español ("Mostrando ... a ... de ... resultados") y ausencia de textos en inglés.
    3. La cabecera `<th>Grupos</th>` y la omisión de las insignias de ciclo en las filas de alumnos.
  - Actualizado `tests/Feature/AlumnoIndexColumnasYColoresTest.php` para validar la nueva cabecera y estructura simplificada.
  - Ejecución satisfactoria de todas las suites relacionadas (15 tests, 87 aserciones).

## 2026-11-11 — Diseño y comportamiento completamente responsivo en listados, tablas y vistas del sistema

- **Contenedores de tabla y estilos globales (`resources/css/app.css`)**:
  - Fortalecida la clase utilitaria `.stitch-table-container` con `max-w-full`, `-webkit-overflow-scrolling: touch` y estilizado sutil de barra de desplazamiento (`::-webkit-scrollbar`), garantizando scroll horizontal fluido en pantallas táctiles y escritorios con anchos reducidos sin quebrar la maquetación.
  - Recompilados assets de producción mediante `npm run build` (Vite v5.4.21).
- **Enfoque híbrido / dual responsivo (Tabla desktop protegida + Tarjetas móviles fluidas)**:
  - Se elevó el breakpoint de corte de `sm:` (640px) a `md:` (768px) en las vistas principales (`hidden md:block` para tablas y `md:hidden` para tarjetas): al tener el menú lateral fijo o colapsable (256px de ancho), las pantallas de tablet y ventanas reducidas (~768px a 900px) disponían únicamente de ~450-600px de espacio útil en el contenido principal, lo cual comprimía indebidamente tablas densas de 6 u 8 columnas.
  - **Listado de Alumnado (`resources/views/alumnos/index.blade.php`)**:
    - Tabla desktop encapsulada en `.stitch-table-container` con `min-w-[920px]`, evitando que las columnas se aplasten o pierdan alineación al redimensionar la ventana o expandir la barra lateral.
    - Acciones aseguradas con `whitespace-nowrap shrink-0` para impedir salto de línea en los iconos de descarga de CV, edición y desactivación.
    - Cuadrícula de tarjetas móviles responsiva (`md:hidden grid-cols-1 sm:grid-cols-2`) con presentación limpia de datos de contacto, ciclos, grupos, prácticas por curso y botones táctiles.
  - **Listado de Prácticas por Grupos (`resources/views/practicas/grupos/show.blade.php`)**:
    - Creadas vistas de tarjetas móviles (`md:hidden space-y-3`) para las 3 secciones operativas:
      1. *Alumnos sin práctica*: tarjeta con avatar, puesto en clase / observaciones, badges de repetición y horas de 1º curso, y candidaturas con estado y botón directo para desasignar.
      2. *Plazas disponibles*: tarjeta con datos de la empresa, plazas libres y botón destacado para asignar alumnado.
      3. *Alumnos con práctica asignada*: tarjeta con empresa adjudicada, especialidad requerida y estado del convenio de prácticas.
    - Tablas de escritorio protegidas con `min-w-[700px]`, `min-w-[720px]` y `min-w-[700px]`.
  - **Listado de Empresas (`resources/views/empresas/index.blade.php`)**:
    - Tabla desktop protegida con `min-w-[850px]` y acciones `whitespace-nowrap shrink-0`.
    - Tarjetas móviles (`md:hidden grid-cols-1 sm:grid-cols-2`) con datos de contacto, teléfono dual, CIF, estado de admisión y menú de acciones.
  - **Listado de Profesores (`resources/views/profesores/index.blade.php`)**:
    - Tabla desktop protegida con `min-w-[760px]` y acciones `whitespace-nowrap shrink-0`.
    - Tarjetas móviles (`md:hidden grid-cols-1 sm:grid-cols-2`) con avatar, departamento, grupos impartidos y acciones.
  - **Módulo de Prácticas (`resources/views/practicas/index.blade.php` y `mis-practicas.blade.php`)**:
    - Tablas desktop con `min-w-[850px]` y `min-w-[700px]`; tarjetas móviles con badges legibles y acciones directas.
  - **Módulo de Anotaciones y Observaciones (`resources/views/anotaciones/create.blade.php` e `index.blade.php`)**:
    - Tabla de registro masivo con `min-w-[720px]`; tarjetas móviles con inputs táctiles optimizados para tablets y móviles.
    - Barra de herramientas con filtros adaptables (`flex-col md:flex-row`) y botones de acción `shrink-0`.
- **Blindaje integral de tablas secundarias y de administración**:
  - Aplicados anchos mínimos seguros (`min-w-[550px]` a `min-w-[780px]`) y contenedores con `overflow-x-auto` en:
    - Administración de usuarios (`resources/views/admin/users/index.blade.php`).
    - Auditoría e historial de cambios (`resources/views/admin/cambios/index.blade.php`).
    - Estructura académica (cursos, familias, ciclos, asignaturas).
    - Calificaciones (`resources/views/calificaciones/index.blade.php`).
    - Mensajería interna (`resources/views/mensajes/index.blade.php` y `show.blade.php`).
    - Detalle de ofertas (`resources/views/ofertas/show.blade.php` y `compartida.blade.php`).
    - Detalle de perfil docente (`resources/views/profesores/show.blade.php`).
    - Detalle de alumno (`resources/views/alumnos/show.blade.php`).
- **Tests y Validación**:
  - Implementada la suite `tests/Feature/ListadosResponsiveTablesTest.php` con 6 tests y 29 aserciones, validando la presencia de las clases de protección responsiva (`stitch-table-container`, `min-w-[...]`, `md:hidden`, `hidden md:block`) en todas las vistas clave del sistema.
  - Verificada la ejecución exitosa de los tests específicos y regresión con PHPUnit y Laravel Artisan.

## 2026-11-11 — Edición de grupos y módulos impartidos en el perfil docente del profesor

- **Autorización y Gates (`app/Providers/AuthServiceProvider.php`)**:
  - Actualizado el gate `update-profesor`: permite a un usuario con rol profesor editar su propio perfil docente (`$profesor->user_id === $user->id`), manteniendo el control de acceso completo para administradores y coordinadores duales.
  - Bloqueo estricto para impedir que un profesor edite los perfiles de otros docentes (error 403).
- **Controlador de Profesores (`app/Http/Controllers/ProfesorController.php`)**:
  - En `edit`:
    - Resuelve la familia profesional por defecto si solo existe una activa o la del docente, garantizando que el listado de grupos nunca quede vacío.
    - Carga los grupos del curso actual pertenecientes a la familia y además aquellos que el docente ya tenga asignados previamente para no desvincularlos involuntariamente.
  - En `update`:
    - Permite a los profesores actualizar sus datos personales, especialidad, familia y la selección de grupos a los que dan clase junto con el módulo que imparten en cada uno.
    - Persiste y actualiza las asignaciones en la tabla pivote `grupo_profesor` (`grupo_id`, `profesor_id`, `asignatura_id`) y sincroniza la relación `asignaturas` del profesor.
    - Control de seguridad estricto: la asignación del rol `ROLE_COORDINADOR_DUAL` y la asignación oficial de tutorías (`tutor_grupo_id`) solo pueden ser modificadas por administradores o coordinadores duales. Si un profesor envía estos campos, son ignorados en el servidor para evitar elevación de privilegios.
  - En `storeSustitucion` y `destroySustitucion`: asegurado `abort_unless` para restringir la gestión de sustituciones exclusivamente a admin y coordinador dual.
- **Vista de Perfil Docente (`resources/views/profesores/show.blade.php`)**:
  - En la cabecera: botón de acción "Editar perfil docente" visible para el propio profesor (mediante `@can('update-profesor', $profesor)`).
  - En la tarjeta "Grupos y módulos que imparte":
    - Botón de acción directa "Editar grupos y módulos".
    - Visualización con diseño de tarjetas distinguiendo el grupo, ciclo y el módulo impartido.
    - Estado de bienvenida amigable e invitación ("Asignar grupos y módulos") cuando el profesor aún no tiene grupos registrados.
- **Formulario de Edición (`resources/views/profesores/edit.blade.php`)**:
  - Título y subtítulo adaptados cuando el profesor edita su propio perfil ("Editar Perfil Docente").
  - Si es el propio profesor, se ocultan los controles de Coordinador Dual y selector de tutor de grupo (mostrando informativamente la tutoría si la tiene asignada).
  - Bloque destacado para selección interactiva de grupos del curso actual y selector de módulo formativo (`— Seleccionar módulo que imparte —`) con validación y avisos dinámicos en cliente y servidor.
- **Accesos Rápidos**:
  - En el panel principal (`resources/views/dashboard.blade.php`): añadido botón directo "Mi Perfil Docente" para profesores.
  - En `profile.edit` (`resources/views/profile/partials/update-profile-information-form.blade.php`): añadida tarjeta informativa con enlace directo a "Editar grupos y módulos".
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/ProfesorEdicionGruposModulosPerfilTest.php` con 6 tests y 30 aserciones, verificando:
    1. Visualización del formulario de edición del perfil docente por el propio profesor.
    2. Guardado y actualización de grupos y módulos impartidos en `grupo_profesor`.
    3. Visualización correcta en `profesores.show` con botones de edición y módulos.
    4. Bloqueo 403 al intentar acceder o editar el perfil de otro profesor.
    5. Protección contra autoasignación de Coordinador Dual y tutorías oficiales.
    6. Desvinculación de grupos al desmarcarlos en el formulario.
  - Verificada la ejecución exitosa de los 35 tests del conjunto de profesorado al 100%.

## 2026-11-11 — Renombrar columnas de prácticas por curso académico y vaciar columna 2025-2026 para alumnos de 1º

- **Listado de Alumnado (`resources/views/alumnos/index.blade.php`)**:
  - Renombradas las cabeceras de tabla en la vista de escritorio:
    - `Prácticas 1º` pasa a ser `Prácticas 2025-2026`.
    - `Prácticas 2º` pasa a ser `Prácticas 2026-2027` (curso académico actual).
  - Renombradas las etiquetas en las tarjetas de la vista móvil responsive:
    - `Prácticas 1º:` pasa a ser `Prácticas 2025-2026:`.
    - `Prácticas 2º:` pasa a ser `Prácticas 2026-2027:`.
  - La celda de `Prácticas 2025-2026` ahora se condiciona con `@if(!$alumno->soloEnGruposPrimero())`:
    - Para los alumnos que pertenecen exclusivamente a grupos de primer curso, la columna queda completamente vacía (no muestra empresa, horas ni la etiqueta "Sin empresa").
    - Para los alumnos que cursan 2º o grupos mixtos de 1º y 2º, se continúa mostrando la información de empresa y horas de prácticas del primer curso (o "Sin empresa" / "Sin prácticas 1º (0h)").
- **Modelo Alumno (`app/Models/Alumno.php`)**:
  - Implementado el método `soloEnGruposPrimero(): bool`:
    - Comprueba si el alumno tiene grupos asignados y ninguno de ellos es de 2º curso (`!$this->esSegundoCurso()`).
    - Valida que todos los grupos asociados tengan `numero === 1` o indiquen `1º` en el nombre del grupo.
- **Migraciones y Soporte SQLite**:
  - Ajustada la migración `database/migrations/2026_11_04_173000_make_cif_nullable_on_empresas_table.php` para omitir llamadas a `->change()` cuando el motor sea SQLite, evitando excepciones por falta de `doctrine/dbal` durante la ejecución de tests automatizados.
- **Tests y Validación**:
  - Creada la suite `tests/Feature/AlumnoListadoColumnasCursosPracticasTest.php` con 4 tests (25 aserciones):
    - `test_alumnos_index_shows_headers_practicas_2025_2026_and_2026_2027`: comprueba las nuevas cabeceras de tabla y la ausencia de los textos antiguos.
    - `test_first_year_only_student_has_empty_practicas_2025_2026_column`: comprueba que un alumno solo de 1º deja la columna 2025-2026 vacía (sin nombre de empresa ni "Sin empresa").
    - `test_second_year_student_displays_practicas_2025_2026_column_data`: comprueba que un alumno de 2º muestra su empresa y horas en la columna 2025-2026.
    - `test_student_in_both_first_and_second_year_groups_is_not_solo_primero`: comprueba que un alumno matriculado simultáneamente en 1º y 2º no se clasifica como solo de 1º y muestra sus datos.
  - Ejecución de la suite validada al 100% (4 tests, 25 aserciones OK).

## 2026-11-11 — Prácticas por grupo: supresión de observaciones grupales y visualización y ordenación por puesto en clase

- **Ajustes en Prácticas por Grupo (`resources/views/practicas/grupos/show.blade.php` y `GrupoPracticaController.php`)**:
  - Suprimido el bloque superior de "Observaciones del profesorado de este grupo" en `practicas/grupos/show.blade.php`.
  - En la tabla de alumnos sin práctica:
    - Cabecera renombrada a `Puesto en clase`.
    - Controles de ordenación actualizados para ordenar por `Nombre (A-Z)` o `Puesto en clase` (aceptando `?orden=puesto` y `?orden=evaluacion`).
    - En cada fila se muestra de manera destacada la insignia del puesto en clase: `🥇 Puesto 1 en clase (Mejor alumno)`, `🥈 Puesto 2 en clase (2º mejor)`, `🥉 Puesto 3 en clase` o `Puesto {N} en clase` (ej. `Puesto 8 en clase`), o `Sin evaluar` / `Sin puesto en clase`.
  - En la tabla de alumnos con práctica asignada:
    - Incorporada la columna `Puesto en clase` cuando existen evaluaciones en el grupo, mostrando el puesto asignado del alumno.
  - En `GrupoPracticaController.php`:
    - `getAlumnosConPractica` ahora vincula el puesto de clase del alumno calculando evaluaciones grupales sin queries redundantes.
    - Soporte transparente para `?orden=puesto` o `?orden=evaluacion`.
- **Tests y Validación**:
  - Actualizada la suite `tests/Feature/OrdenacionAlumnosEvaluacionPracticasTest.php`:
    - Verificada la ausencia del bloque de observaciones grupales (`Observaciones del profesorado de este grupo`).
    - Verificada la presencia de la columna `Puesto en clase`, los distintivos y la ordenación con `?orden=puesto`.
    - Verificada la suite completa de 143 tests (478 aserciones) pasando al 100%.

## 2026-11-11 — Distinción explícita del puesto en clase del alumno en asignación de ofertas y prácticas por grupo

- **Cálculo y Exposición de Puesto en Clase (`EvaluacionGrupoService.php`)**:
  - `calcularEvaluacionesGrupo()` calcula y expone explícitamente el `puesto` asignado por el profesorado en clase (ej. 1, 2, 8) para cada alumno, diferenciándolo de un índice de ranking posicional genérico.
  - La ordenación por evaluación sitúa a los alumnos por su puesto en orden ascendente (menor número = mejor alumno: puesto 1 < puesto 2 < puesto 8), preservando el orden numérico asignado en clase por los profesores.
- **Asignación de Ofertas a Alumnado (`OfertaPracticaController.php` y `resources/views/ofertas/enviar.blade.php`)**:
  - `OfertaPracticaController@enviarForm`: propaga la propiedad `puesto` en la estructura de datos enviada a la vista para cada alumno.
  - En la vista `resources/views/ofertas/enviar.blade.php`:
    - En cada tarjeta de alumno se muestra un distintivo con la mención explícita al puesto en clase:
      - `🥇 Puesto 1 en clase (Mejor alumno)`
      - `🥈 Puesto 2 en clase (2º mejor)`
      - `🥉 Puesto 3 en clase`
      - `Puesto {N} en clase` (ej. `Puesto 8 en clase`)
    - Si el grupo tiene evaluaciones pero el alumno carece de puesto o evaluación, se muestra claramente `Obs. sin puesto en clase` o `Sin evaluar`.
    - La ventana modal de observaciones de cada alumno muestra en su cabecera `Puesto en clase: {X}` y en cada tarjeta individual `Puesto en clase: #{X}` (o `Sin puesto`).
    - La función reactiva `getAlumnosOrdenados(grupo)` ordena numéricamente por `puesto` ascendente cuando se selecciona ordenar por evaluación.
- **Prácticas por Grupo (`GrupoPracticaController.php` y `resources/views/practicas/grupos/show.blade.php`)**:
  - `GrupoPracticaController@getAlumnosSinPractica` propaga `puesto`.
  - En `resources/views/practicas/grupos/show.blade.php`: los distintivos de evaluación se unifican mostrando explícitamente `Puesto 1 en clase (Mejor alumno)`, `Puesto 2 en clase (2º mejor)` o `Puesto {N} en clase` (ej. `Puesto 8 en clase`).
- **Tests y Validación**:
  - Actualizada la suite `tests/Feature/OrdenacionAlumnosEvaluacionPracticasTest.php` incorporando un alumno evaluado con puesto 8 (`Daniel Ruiz`) y verificando las aserciones explícitas de texto de `Puesto 1 en clase (Mejor alumno)`, `Puesto 2 en clase (2º mejor)` y `Puesto 8 en clase` tanto en la asignación de ofertas como en prácticas por grupo.
  - Ajustado test `AnotacionModuleTest::test_anotaciones_index_can_filter_by_alumno` con identificador único para evitar colisión con alumnos previamente sembrados con el nombre común "Juan".
  - Verificados 143 tests (480 aserciones) pasando con éxito al 100%.

## 2026-11-11 — Ordenación por nombre o evaluación en ofertas y prácticas por grupo y visualización de observaciones para coordinadores duales

- **Nuevo Servicio `App\Services\EvaluacionGrupoService`**:
  - Implementada la lógica de cálculo de ranking y posiciones de alumnos (`#1`, `#2`, `#3`...) dentro de un grupo en base a la media de los puestos asignados por los profesores en sus observaciones de evaluación (`anotaciones`).
  - Detección automática de existencia de evaluaciones (`tiene_evaluaciones`): si ningún alumno del grupo tiene observaciones con puesto asignado, el tema de evaluación se omite por completo.
  - Ordenación flexible con `ordenarLista($items, $criterio)`: soporta orden alfabético por nombre (`nombre`) y orden por evaluación (`evaluacion`), colocando a los alumnos evaluados en orden ascendente de posición (#1 primero, #2 segundo, etc.) y a los no evaluados a continuación.
  - Recopilación en lote (single query, sin N+1) de las observaciones individuales de los profesores para cada alumno.
- **Asignación de Ofertas a Alumnado (`OfertaPracticaController.php` y `resources/views/ofertas/enviar.blade.php`)**:
  - `enviarForm()`: computa las posiciones de evaluación de los alumnos de cada grupo destinatario y detecta si el grupo tiene evaluaciones.
  - En la vista `ofertas.enviar`:
    - Si el grupo tiene evaluaciones, se incorporan botones para alternar la ordenación del listado entre **Nombre (A-Z)** y **Evaluación (Puestos)**.
    - Se muestran distintivos de posición destacados para los alumnos evaluados: `#1 Mejor alumno`, `#2 Segundo`, `#3`, etc.
    - Cada alumno con observaciones cuenta con un botón interactivo para abrir una modal que detalla las anotaciones de los profesores (docente, puesto, título, contenido y fecha).
    - Si el grupo no tiene observaciones de evaluación, se omiten tanto los controles de ordenación como los distintivos de posición.
- **Prácticas por Grupo (`GrupoPracticaController.php` y `resources/views/practicas/grupos/show.blade.php`)**:
  - `show()` y `getAlumnosSinPractica()`: adaptados para recibir el criterio de ordenación (`?orden=nombre` o `?orden=evaluacion`), computar las posiciones de ranking y pasar a la vista las observaciones del grupo.
  - En la vista `practicas.grupos.show`:
    - En la sección de alumnos sin práctica, si el grupo cuenta con observaciones de evaluación, se muestran los controles para alternar la ordenación entre Nombre y Evaluación y la columna **Posición / Evaluación** con insignias (#1 Mejor alumno, #2 Segundo mejor, etc.).
    - Si el grupo no tiene observaciones de evaluación, se omiten completamente los controles de ordenación y la columna de evaluación.
    - Se añade la tarjeta desplegable **"Observaciones del profesorado de este grupo"** para que los coordinadores duales, profesores y administradores puedan consultar todas las observaciones registradas por el equipo docente para el grupo.
- **Módulo de Observaciones / Tutorías (`AnotacionController.php` y vistas de Anotaciones)**:
  - En `AnotacionController@index`: corregido el control de acceso para que los coordinadores duales (incluso si tienen también el rol profesor) tengan acceso completo a todas las observaciones, e incorporado el filtro por `grupo_id`.
  - En `resources/views/anotaciones/index.blade.php`: añadido desplegable de selección de grupo para filtrar rápidamente las observaciones del equipo docente de un grupo concreto.
  - En `AnotacionController@create` y `resources/views/anotaciones/create.blade.php`: los coordinadores duales pueden visualizar las observaciones registradas por otros profesores para el grupo seleccionado.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/OrdenacionAlumnosEvaluacionPracticasTest.php` (6 tests, 56 aserciones) verificando:
    1. Ordenación por nombre y evaluación en prácticas por grupo con cálculo de posiciones #1, #2...
    2. Omisión de columnas y controles cuando el grupo no tiene observaciones de evaluación.
    3. Controles de ordenación y distintivos de posición en la vista de asignación de ofertas (`ofertas.enviar`).
    4. Consulta de observaciones de profesores por parte de coordinadores duales en prácticas por grupo.
    5. Filtrado por grupo en el listado de observaciones (`anotaciones.index`) para coordinadores duales.
    6. Visualización de observaciones docentes en la creación/tabla de grupo (`anotaciones.create`) para coordinadores duales.
  - Verificados todos los tests pasando al 100% (139 tests, 444 aserciones en el conjunto de suites relacionadas).

## 2026-11-06 — Mejora visual de la lista y scroll de grupos en el registro de alumnos

- **Vista Blade (`resources/views/auth/register.blade.php`)**:
  - **Carril y Barra de Scroll de Alto Contraste (`.grupos-scroll-box`, `overflow-y-scroll`):**
    - Se fuerza `overflow-y-scroll` para que la barra de desplazamiento y su carril estén siempre presentes de forma visible e inequívoca tanto en WebKit (Chrome, Safari, Edge) como en Firefox.
    - Estilizada con carril suave (`#F1F5F9`) y barra de desplazamiento en tono índigo contrastado (`#818CF8` con hover `#4F46E5`).
  - **Contador e Instrucciones en Cabecera:**
    - Indicador numérico distintivo con el total de grupos disponibles (`{{ count($grupos) }} grupos disponibles`) y texto explicativo indicando desplazamiento vertical.
  - **Buscador Rápido en Tiempo Real:**
    - Para centros o cursos con más de 4 grupos, se incluye un campo de búsqueda en la parte superior del contenedor que filtra instantáneamente por nombre de grupo o ciclo formativo con botón de limpieza.
  - **Banner Interactivo de Desbordamiento ("Hay más grupos hacia abajo"):**
    - Indicador dinámico reactivo en Alpine.js que detecta si la lista tiene contenido desplazable y no ha llegado al fondo (`canScroll && !atBottom`).
    - Muestra un banner con icono animado `animate-bounce` que invita a desplazar o pulsar para ver más grupos. Al hacer clic sobre él, desplaza suavemente la lista hacia abajo (`smooth scroll`).
  - **Gradiente Inferior de Desbordamiento y Mensaje de Confirmación:**
    - Gradiente suave inferior que refuerza visualmente que el contenido continúa por debajo del margen visible.
    - Al llegar al final de la lista de grupos, el banner se sustituye por una confirmación con icono verde indicando que se han revisado todos los grupos disponibles.
- **Estilos CSS (`resources/css/app.css` y Assets Compilados):**
  - Añadidas las reglas de estilo para `.grupos-scroll-box` en `app.css` y recompilados los assets con Vite (`npm run build`).
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/AlumnoRegistroScrollGruposTest.php` (4 tests, 28 aserciones):
    1. `test_registration_view_renders_group_scroll_container_and_indicators`.
    2. `test_registration_view_renders_filter_input_when_more_than_four_groups`.
    3. `test_student_can_register_selecting_groups_from_scroll_list`.
    4. `test_registration_without_groups_shows_informative_warning`.
  - Verificados todos los tests pasando al 100% junto a las suites completas de registro `AlumnoRegistrationApprovalTest` (7 tests) y `TeacherRegistrationTest` (11 tests).

## 2026-11-06 — Restricción de acceso para usuarios de tipo empresa exclusivamente a ofertas y prácticas de su propia empresa

- **Base de Datos y Modelos**:
  - Creada migración `database/migrations/2026_11_06_183000_add_empresa_id_to_users_table.php` agregando la columna nullable `empresa_id` con clave foránea a `empresas` en la tabla `users`.
  - En `App\Models\User`: añadido `empresa_id` a `$fillable` y `$casts`, implementada relación `empresa(): BelongsTo` y accessor `getEmpresaAttribute()` que resuelve la empresa asociada mediante `empresa_id` directo o mediante fallback por coincidencia de email (`Empresa::where('email', ...)`, `TutorLaboral::where('email', ...)`, o creador de `OfertaPractica`).
  - En `App\Models\Empresa`: implementada relación inversa `users(): HasMany`.
  - En `App\Http/Controllers/MensajeController`: sincronización automática de `'empresa_id' => $empresa->id` al registrar o asociar usuarios empresa.
- **Controladores (`OfertaPracticaController.php` y `PracticaController.php`)**:
  - `OfertaPracticaController`:
    - `index()`: para usuarios con rol empresa, la consulta queda estrictamente acotada a `$query->where('empresa_id', $empresa->id)`. El selector de especialidades se acota a las familias de las ofertas de dicha empresa.
    - `show()`: para usuarios con rol empresa, valida `abort_unless($empresa && (int)$oferta->empresa_id === (int)$empresa->id, 403)`.
    - `create()`: solo lista la empresa del usuario en el selector de empresa.
    - `store()`: valida `abort_unless((int)$validated['empresa_id'] === (int)$empresa->id, 403)` y asocia automáticamente el `empresa_id` al usuario si era nulo.
    - `canEditOferta()`: restringido a ofertas pertenecientes a la propia empresa.
    - `canDescargarCvs()`: protegido contra filtración cruzada, exigiendo que pertenezca a la propia empresa.
    - `canEnviarOferta()`: denegado (`false`) para empresas (la asignación docente corresponde a profesores/coordinadores/admin).
  - `PracticaController`:
    - `index()`: habilitado el acceso a usuarios con rol empresa pero acotando estrictamente el listado a `$query->where('empresa_id', $empresa->id)`.
    - `show()`: acceso permitido a la propia práctica, denegando con `403 Forbidden` cualquier intento de visualización de prácticas de otras empresas (`abort_unless($empresa && (int)$practica->empresa_id === (int)$empresa->id, 403)`).
- **Vistas Blade**:
  - `resources/views/layouts/app.blade.php`: añadido elemento de menú lateral "Prácticas de mi Empresa" para usuarios con rol empresa enlazando a `practicas.index`, y ocultado el enlace a `practicas.grupos`.
  - `resources/views/practicas/index.blade.php`: título dinámico "Prácticas de mi Empresa" para rol empresa y ocultados los botones de "Nueva Práctica" y "Editar".
  - `resources/views/practicas/show.blade.php`: ocultado botón de edición para rol empresa.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/EmpresaAccesoExclusivoOfertasYPracticasTest.php` (8 tests, 30 aserciones):
    1. `test_empresa_user_only_sees_own_offers_in_index`.
    2. `test_empresa_user_can_view_own_offer_detail_but_forbidden_from_other_company_offer`.
    3. `test_empresa_user_can_download_cvs_of_own_offer_but_forbidden_from_other_company_offer`.
    4. `test_empresa_user_can_create_offer_for_own_company_only`.
    5. `test_empresa_user_only_sees_own_practices_in_practicas_index`.
    6. `test_empresa_user_can_view_own_practice_detail_but_forbidden_from_other_company_practice`.
    7. `test_empresa_user_cannot_create_practice`.
    8. `test_empresa_sidebar_navigation_links`.
  - Verificados todos los tests pasando al 100% junto a las suites completas de ofertas y prácticas (100 tests, 301 aserciones).

## 2026-11-06 — Bloque de prácticas de 1º curso y situación de prácticas solo visible para alumnos de 2º curso

- **Modelo `Alumno` (`app/Models/Alumno.php`)**:
  - En `esSegundoCurso()`: refinada la comprobación para verificar tanto los grupos cargados en la relación como los grupos del curso académico activo. Evalúa de manera estricta `(int)$grupo->numero === 2` o patrones `2º`/`2.º`, descartando taxativamente grupos con número 1 o patrones `1º` para prevenir falsos positivos.
- **Vistas Blade**:
  - `resources/views/alumnos/show.blade.php`: cambiada la directiva condicional del bloque "Prácticas de 1º Curso y Situación Académica" de una comprobación amplia a `@if($alumno->esSegundoCurso())`, asegurando que el bloque no se muestre a ningún alumno que no esté matriculado en 2º curso.
  - `resources/views/profile/partials/update-profile-information-form.blade.php`: condicionada la visualización del bloque "Prácticas Realizadas en 1º Curso y Situación Académica" a `@if($user->alumno && $user->alumno->esSegundoCurso())`. Los alumnos de 1º curso ya no ven dicho bloque en su formulario de perfil (`/profile`).
  - `resources/views/alumnos/edit.blade.php`: envuelto el bloque "Prácticas de 1º Curso y Situación de Prácticas" con `@if($alumno->esSegundoCurso())` para mostrarlo en la edición docente/administrativa solo si el alumno pertenece a un grupo de 2º.
- **Controladores (`ProfileController.php` y `AlumnoController.php`)**:
  - Protegida la asignación y actualización de `sin_practicas_primero`, `repitiendo_modulos_primero`, `empresa_practicas_primero` y `horas_practicas_primero`, evitando que peticiones de perfiles de alumnos de 1º curso modifiquen o sobreescriban involuntariamente dichos campos si no están presentes en el formulario.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/AlumnoPracticasPrimeroSoloSegundoTest.php` (7 tests, 26 aserciones):
    1. `test_student_in_second_year_sees_practicas_primero_block_in_profile_edit`.
    2. `test_student_in_first_year_does_not_see_practicas_primero_block_in_profile_edit`.
    3. `test_first_year_student_saving_profile_does_not_alter_practicas_primero_fields`.
    4. `test_student_in_second_year_sees_practicas_primero_block_in_alumnos_show`.
    5. `test_student_in_first_year_does_not_see_practicas_primero_block_in_alumnos_show`.
    6. `test_admin_editing_second_year_student_sees_practicas_primero_block_in_alumnos_edit`.
    7. `test_admin_editing_first_year_student_does_not_see_practicas_primero_block_in_alumnos_edit`.
  - Verificados todos los tests pasando al 100% (73 tests, 311 aserciones en la suite ampliada de alumnos y prácticas).

## 2026-11-06 — Métricas de prácticas por grupo en el panel principal para profesorado y coordinación dual

- **Controlador y Rutas**:
  - Creado `App\Http\Controllers\DashboardController` con método `index(Request $request): View`.
  - En `routes/web.php`, se sustituye la función anónima de la ruta `/dashboard` por `[DashboardController::class, 'index']`.
  - Lógica de obtención y cómputo de métricas optimizada (3 consultas globales batch sin problema N+1):
    - Profesores: obtienen únicamente los grupos del curso activo a los que imparten clase o tutorizan (`tutor_id === auth()->id() || grupo_profesor.profesor_id === auth()->user()->profesor->id`).
    - Coordinadores duales y administradores: obtienen todos los grupos activos del centro.
    - Alumnos y empresas: no procesan ni reciben estas métricas.
    - Para cada grupo se calculan: total de alumnos matriculados, número de alumnos con al menos una oferta de prácticas asignada (solicitud aceptada u oferta formalizada) y número de alumnos con prácticas creadas (tabla `practicas`).
- **Vista Blade (`resources/views/dashboard.blade.php`)**:
  - Incorporado bloque visual "Seguimiento de Prácticas por Grupo" situado exactamente debajo de "Accesos Directos y Operativa".
  - Cada tarjeta de grupo cuenta con:
    - Nombre del grupo, ciclo formativo, turno y distintivo "Tutoría" si el usuario es su tutor.
    - Rejilla responsiva con 3 indicadores: "Alumnos", "Con oferta asignada" (mostrando `X / total`) y "Con prácticas creadas" (mostrando `Y / total`).
    - Botón de acceso directo para "Ver grupo →" enlazando a `practicas.grupos.show`.
    - Enlace superior a la gestión de grupos `practicas.grupos`.
    - Mensaje amigable cuando el docente aún no tiene grupos asignados.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/DashboardMetricasPracticasGruposTest.php` (7 tests, 27 aserciones):
    1. `test_profesor_sees_metrics_for_assigned_groups_only`.
    2. `test_coordinador_dual_sees_metrics_for_all_groups`.
    3. `test_admin_sees_metrics_for_all_groups`.
    4. `test_metric_counts_accuracy`.
    5. `test_alumno_does_not_see_grupos_metrics_block`.
    6. `test_empresa_does_not_see_grupos_metrics_block`.
    7. `test_profesor_without_groups_sees_empty_state`.
  - Verificados todos los tests pasando al 100% junto al resto de tests de navegación y panel (28 tests, 125 aserciones).

## 2026-11-06 — Búsqueda de ofertas de prácticas por nombre y CIF de empresa

- **Controlador (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - En `index(Request $request)`: ampliada la cláusula de búsqueda por texto (`$request->filled('search')`) para incluir `orWhereHas('empresa', fn($eq) => $eq->where('nombre', 'like', "%{$search}%")->orWhere('cif', 'like', "%{$search}%"))`.
  - Ahora el buscador localiza ofertas tanto por el nombre de la empresa como por su CIF, además de por la descripción y la especialidad requerida, cumpliendo fielmente con el placeholder de la vista de ofertas ("Buscar por título, empresa o descripción...").
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/OfertaBusquedaEmpresaTest.php` (6 tests, 19 aserciones):
    1. `test_filtro_busca_ofertas_por_nombre_completo_de_empresa`.
    2. `test_filtro_busca_ofertas_por_nombre_parcial_de_empresa`.
    3. `test_filtro_busca_ofertas_por_cif_de_empresa`.
    4. `test_filtro_no_muestra_ofertas_si_empresa_no_coincide`.
    5. `test_profesor_puede_filtrar_ofertas_por_empresa_en_sus_grupos`.
    6. `test_busqueda_mantiene_soporte_para_descripcion_y_especialidad`.
  - Corregido valor enum en `OfertaProfesorGruposFiltroTest.php` (`grado = 'media'`).
  - Verificados todos los tests pasando al 100% (85 tests del módulo de ofertas, 314 aserciones).

## 2026-11-06 — Restricción del botón y acción de desactivar/reactivar empresa a coordinador dual y admin

- **Controlador (`app/Http/Controllers/EmpresaController.php`)**:
  - En `deactivate(Empresa $empresa)`: cambiado el control de acceso de solo `ROLE_ADMIN` a `abort_unless(auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]), 403);`.
  - En `reactivate(Empresa $empresa)`: cambiado el control de acceso de solo `ROLE_ADMIN` a `abort_unless(auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]), 403);`.
- **Vistas Blade (`resources/views/empresas/index.blade.php`)**:
  - Tanto en la tabla principal de escritorio como en las tarjetas móviles, se condiciona la presencia de los botones/formularios de desactivar y reactivar empresa mediante `$puedeDesactivar = auth()->user()->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]);`.
  - Los usuarios con rol profesor quedan completamente excluidos de ver estos botones y de ejecutar dichas acciones.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/EmpresaDesactivarPermisosTest.php` (9 tests, 29 aserciones):
    1. `test_admin_sees_deactivate_button_for_active_empresa`.
    2. `test_admin_sees_reactivate_button_for_inactive_empresa`.
    3. `test_coordinador_dual_sees_deactivate_button_for_active_empresa`.
    4. `test_coordinador_dual_sees_reactivate_button_for_inactive_empresa`.
    5. `test_profesor_does_not_see_deactivate_nor_reactivate_buttons`.
    6. `test_admin_can_deactivate_and_reactivate_empresa`.
    7. `test_coordinador_dual_can_deactivate_and_reactivate_empresa`.
    8. `test_profesor_cannot_deactivate_nor_reactivate_empresa_and_gets_403`.
    9. `test_alumno_cannot_deactivate_empresa`.
  - Verificados todos los tests pasando al 100% (89 tests relacionados de empresas).

## 2026-11-06 — Uso de foto de perfil del profesor en listados y espacios del sistema

- **Modelo `Profesor` (`app/Models/Profesor.php`)**:
  - Añadido el accessor `avatar_url` para facilitar el acceso directo a la imagen de perfil del usuario docente (`$profesor->user?->avatar_url`).
- **Vistas Blade**:
  - `resources/views/profesores/index.blade.php`:
    - En la tabla de escritorio (desktop), si el profesor dispone de foto subida (`avatar_url`), se muestra su imagen en miniatura con esquinas redondeadas (`rounded-xl`), borde y sombra suave; si no tiene foto, se mantiene el avatar degradado con su inicial.
    - En las tarjetas móviles (mobile), se aplica la misma lógica mostrando la foto de perfil o la inicial de respaldo.
  - `resources/views/profesores/show.blade.php`:
    - Incorporada cabecera visual destacada en la tarjeta de "Datos Personales", mostrando la foto de perfil en tamaño 64x64px (`rounded-2xl`) con borde y sombra o la inicial degradada en caso de no haber subido foto.
  - `resources/views/alumnos/show.blade.php`:
    - En la tabla del Equipo Educativo y Profesorado por Módulo, se renderiza la foto de perfil (`avatar_url`) de cada docente junto a su nombre en lugar de la inicial estática si existe.
    - En la cápsula o badge del tutor/a de la cabecera del grupo, se muestra la foto de perfil del tutor/a en miniatura si está disponible.
  - `resources/views/empresas/show.blade.php` e `index.blade.php`:
    - Se añade la foto de perfil del profesor de seguimiento asignado junto a su nombre si dispone de ella.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/ProfesorAvatarTest.php` (4 tests, 18 aserciones):
    1. `test_profesores_index_shows_avatar_when_present_and_initial_when_not`.
    2. `test_profesores_show_shows_avatar_when_present_and_initial_when_not`.
    3. `test_alumnos_show_displays_teacher_avatar_in_educational_team`.
    4. `test_empresas_show_and_index_displays_tracking_teacher_avatar`.
  - Verificados todos los tests pasando al 100% (43 tests relacionados, 210 aserciones).

## 2026-11-06 — Exclusión de profesores inactivos en equipos educativos y formularios de selección

- **Modelos (`app/Models/User.php`, `app/Models/Profesor.php`, `app/Models/Grupo.php`)**:
  - En `User`, añadido el query scope `scopeActive($query)` que filtra usuarios activos (`is_active = true`) y cuyo estado de registro esté aprobado o no requiera aprobación previa.
  - En `Profesor`, añadidos los métodos `scopeActive($query)` (filtrando profesores cuyo usuario asociado esté activo y aprobado) y `isActive(): bool`.
  - En `Grupo`, implementada relación `ciclo(): HasOneThrough` (a través de `linea`).
  - En `Grupo::getEquipoEducativoAttribute()`, se filtran los profesores inactivos (`!$user || !$user->isActive()`) y se asegura que tutores inactivos no figuren ni como tutoría ni en el equipo educativo.
- **Controladores y Vistas**:
  - `AlumnoController`:
    - En `show()`, precarga profesores activos mediante `whereHas('user', fn($q) => $q->active())`.
    - En `create()` y `edit()`, envía a la vista únicamente usuarios con rol docente activos (`User::active()`) para el selector de tutor de prácticas.
    - Validación en `store()` y `update()` verificando que `tutor_practicas_id` sea un usuario activo.
  - `alumnos.show`: Se protegen las visualizaciones del tutor de grupo y del tutor de prácticas (`$tutor && $tutor->isActive()`), mostrando "No asignado" si el profesor está inactivo y ocultando el distintivo en la cabecera.
  - `alumnos.create`: En el selector `tutor_practicas_id` se usan los profesores activos disponibles en `$tutores`.
  - `ConvenioController` y vistas `convenios.create`, `convenios.edit`:
    - Filtrado de `$profesores = Profesor::active()->with('user')` para la selección del tutor docente.
    - Validación en `store()` y `update()` asegurando que `tutor_docente_id` pertenece a un profesor activo.
    - Corrección de binding y enlaces en formularios de creación y edición de convenios.
  - `GrupoController` (`Admin/Estructura/GrupoController.php`) y vistas `admin.estructura.grupos.create`, `edit`, `show`, `index`:
    - En `create()`, `createPorCiclo()` y `edit()`, se pasan únicamente profesores activos (`Profesor::active()`) para asignar la tutoría de grupo.
    - Validación de `tutor_id` garantizando que el usuario asignado esté activo.
    - En `show.blade.php` e `index.blade.php`, se verifica `isActive()` antes de mostrar el nombre del tutor.
  - `EmpresaController`: Se unifica el uso de `Profesor::active()` y se valida `profesor_id` activo en altas y modificaciones.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/ExclusionProfesoresInactivosTest.php` (7 tests, 51 aserciones):
    1. Exclusión de profesores inactivos en `Grupo::equipo_educativo`.
    2. Exclusión de tutor inactivo de grupo en `equipo_educativo` y en `alumnos.show`.
    3. Visualización de "No asignado" para tutor de prácticas inactivo en `alumnos.show`.
    4. Exclusión de profesores inactivos del selector de tutor docente en `convenios.create` y `convenios.edit`, con rechazo por validación.
    5. Exclusión de profesores inactivos del selector de tutor de prácticas en `alumnos.create` y `alumnos.edit`, con rechazo por validación.
    6. Exclusión de profesores inactivos del selector de tutor de grupo en creación y edición de grupos, con rechazo por validación.
    7. Verificación de `scopeActive` y `isActive()` en modelos `User` y `Profesor`.
  - Validadas las 7 suites de pruebas relacionadas (80 tests, 310 aserciones) pasando al 100% de éxito.

## 2026-11-06 — Prácticas por grupo: selección y carga automática por defecto del grupo del tutor

- **Controlador `GrupoPracticaController` (`app/Http/Controllers/GrupoPracticaController.php`)**:
  - En `index()`, si el usuario autenticado es tutor de un grupo en el curso académico actual (`tutor_id === auth()->id()`), se selecciona y carga automáticamente por defecto dicho grupo redirigiendo de inmediato a `practicas.grupos.show`.
  - Si se proporciona un identificador explícito de grupo (`?grupo={id}`), se redirige directamente a la vista de ese grupo.
  - Si el usuario no es tutor de ningún grupo o solicita expresamente la pantalla intermedia (`?elegir=1`), se presenta el selector de grupos habitual `practicas.grupos.index`.
  - En `show()`, se precarga y pasa a la vista la colección de grupos autorizados para el usuario (`$grupos`), respetando los permisos según si es docente, coordinador dual o administrador.
- **Vistas Blade (`resources/views/practicas/grupos/show.blade.php`, `index.blade.php`)**:
  - En `show.blade.php`, el selector superior utiliza la colección de grupos autorizados y añade el distintivo `(Tutoría)` al grupo del cual el usuario es tutor.
  - En `index.blade.php`, se añade igualmente la indicación `(Tutoría)` al grupo tutelado en el desplegable.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/PracticasGruposTutorCargaPorDefectoTest.php` (6 tests, 19 aserciones):
    1. Redirección y carga automática por defecto para un profesor tutor al acceder a `/practicas/grupos`.
    2. Comportamiento normal para un profesor no tutor mostrando el selector de grupos.
    3. Redirección automática para administradores que a su vez sean tutores de un grupo.
    4. Selector general para administradores que no sean tutores.
    5. Carga directa cuando se especifica el parámetro `?grupo={id}`.
    6. Presencia del selector de grupos con el distintivo `(Tutoría)` en `show.blade.php`.
  - Validadas las suites de pruebas pasando al 100% de éxito.

## 2026-11-06 — Listado de profesores por módulo con tutor y correos en vista de alumno

- **Modelo `Grupo` (`app/Models/Grupo.php`)**:
  - Añadido accessor `equipo_educativo` que recopila, normaliza y ordena el profesorado asignado a cada módulo o asignatura del grupo.
  - Asocia automáticamente la información de la asignatura impartida, el nombre del docente, correo electrónico institucional y marca el indicador de tutoría (`es_tutor = true`).
  - Ordena de forma prioritaria al tutor o tutora al inicio de la lista, seguido de los módulos por código y denominación.
  - En caso de que el tutor del grupo no tenga módulo asignado en la docencia de `grupo_profesor`, se incorpora automáticamente en el listado bajo "Tutoría de Grupo" con su correo de contacto para garantizar que el alumnado siempre tenga visible a su tutor/a.
- **Controlador `AlumnoController` (`app/Http/Controllers/AlumnoController.php`)**:
  - En `show()`, se precarga `grupos.profesores.user` y se vinculan las instancias de `Asignatura` en los pivots de docencia correspondientes, evitando consultas N+1 en base de datos.
- **Vista de Alumno `alumnos.show` (`resources/views/alumnos/show.blade.php`)**:
  - Incorporado bloque destacado con tarjeta de diseño Stitch: "Equipo Educativo y Profesorado por Módulo".
  - Para cada grupo del alumno se presenta una cabecera con el grupo, ciclo formativo, curso académico y una cápsula informativa del tutor/a con enlace directo `mailto:`.
  - Tabla responsive con el listado completo de profesores por módulo:
    - Columna Módulo / Asignatura con badge de código y nombre oficial completo de la materia.
    - Columna Profesor / Docente con inicial/avatar, nombre completo y distintivo destacado `🎓 Tutor/a del grupo` cuando corresponda.
    - Columna Correo Electrónico con enlace interactivo `mailto:` e icono para escribir correo al docente en un solo clic.
  - Estados vacíos amigables cuando el alumno no tenga grupos o el grupo no disponga de equipo docente asignado todavía.
- **Navegación y Acceso de Alumnado (`layouts/app.blade.php`, `dashboard.blade.php`)**:
  - Añadido enlace directo en la barra lateral "Mi Ficha y Profesores" para usuarios con rol alumno.
  - Añadido botón "Mis Profesores" en la cabecera del panel principal (dashboard) para acceso directo del alumnado a su perfil.
  - Añadida ruta `profesores.reactivate` en `routes/web.php` para reactivación de profesorado.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/AlumnoProfesoresModulosTest.php` (6 tests, 32 aserciones):
    1. Visualización de profesores por módulo, tutor y correos electrónicos interactivos `mailto:`.
    2. Visualización del tutor del grupo incluso cuando no tenga módulo asignado en docencias (`Tutoría de Grupo`).
    3. Estado vacío controlado cuando el alumno no tiene grupos matriculados.
    4. Estado vacío controlado cuando un grupo no tiene docentes asignados.
    5. Ordenación prioritaria del tutor en el accessor `equipo_educativo`.
    6. Enlace visible a la ficha y profesores desde el dashboard y la barra lateral para el rol alumno.
  - Ejecutada la suite completa de 38 tests de Alumno pasando al 100% (214 aserciones).

## 2026-11-06 — Listado de empresas: filtro por defecto para mostrar solo las que cogen alumnado este curso

- **Controlador `EmpresaController` (`app/Http/Controllers/EmpresaController.php`)**:
  - En `index()`, el filtro de disponibilidad `admite_alumnos` adopta el valor por defecto `'1'`, filtrando de forma automática por `admite_alumnos_curso_actual = true` al entrar al listado de empresas o al pulsar la acción de "Limpiar".
  - Las empresas que han comunicado que no cogen alumnado quedan excluidas por defecto de la visualización.
  - Para consultar las entidades no disponibles o ver el conjunto completo, el usuario puede seleccionar en el desplegable "No cogen alumnado este curso" (`0`) o "Todas las disponibilidades" (`todas`), visualizándose en ese caso ensombrecidas con su distintivo `🚫 No coge este curso`.
- **Vista Blade `empresas.index` (`resources/views/empresas/index.blade.php`)**:
  - Actualizado el desplegable de la barra de filtros para mostrar "Solo cogen alumnado (por defecto)" como opción inicial preseleccionada.
  - El botón "Limpiar" detecta cuando el filtro de disponibilidad difiere del valor por defecto y permite restaurar la vista predeterminada.
- **Tests y Validación**:
  - Actualizada la suite `tests/Feature/EmpresaAdmiteAlumnosCursoActualTest.php` comprobando que por defecto no se listan las empresas que no cogen alumnado y que sí se muestran al filtrar por 'todas' o '0'.
  - Ejecutada la suite completa de 66 tests pasando al 100% de éxito.

## 2026-11-06 — Empresas: disponibilidad para coger alumnado este curso, ensombrecido en listado y auto-activación al crear oferta

- **Base de Datos y Modelo `Empresa` (`database/migrations/...`, `app/Models/Empresa.php`)**:
  - Creada migración `2026_11_06_101000_add_admite_alumnos_curso_actual_to_empresas_table.php` añadiendo la columna booleana `admite_alumnos_curso_actual` con valor por defecto `true` a la tabla `empresas`.
  - Añadido el atributo al `$fillable` y `$casts` de `Empresa`, junto al scope `scopeAdmiteAlumnosCursoActual($query)`.
- **Formularios y Ficha de Empresa (`EmpresaController.php`, `empresas/create.blade.php`, `edit.blade.php`, `show.blade.php`)**:
  - Incorporado checkbox explicativo en los formularios de creación y edición para marcar si la empresa coge o no alumnado este curso escolar.
  - La ficha informativa `empresas.show` muestra distintivos visuales claros tanto en cabecera como en la cuadrícula de datos generales reflejando la disponibilidad del curso actual.
- **Listado General de Empresas (`empresas/index.blade.php`)**:
  - Las entidades que han comunicado que no cogen alumnado (`admite_alumnos_curso_actual = false`) aparecen ensombrecidas y atenuadas (`bg-slate-100/70 opacity-60 hover:opacity-100 transition-opacity`) junto al distintivo `🚫 No coge este curso`.
  - Añadido selector en la barra de herramientas para filtrar por disponibilidad: todas, solo las que cogen alumnado o las que no cogen alumnado.
- **Creación y Auto-activación de Ofertas de Prácticas (`OfertaPractica.php`, `OfertaPracticaController.php`)**:
  - En `ofertas.create`, el desplegable de selección de empresa filtra y excluye automáticamente a las empresas que han comunicado que no cogen alumnado.
  - Al registrar una oferta de prácticas para una empresa (tanto en `OfertaPracticaController@store` como mediante el hook `created` del modelo `OfertaPractica`), el sistema actualiza de forma automática a dicha empresa marcando `admite_alumnos_curso_actual = true`.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/EmpresaAdmiteAlumnosCursoActualTest.php` (6 tests, 26 aserciones) validando:
    1. Creación por defecto con disponibilidad activa.
    2. Creación con indicación de que no coge alumnado.
    3. Edición y alternancia del checkbox.
    4. Ensombrecido en listado e indicador visual con filtrado en toolbar.
    5. Exclusión de empresas no disponibles en el formulario de creación de ofertas.
    6. Auto-activación automática de la disponibilidad al crear una oferta para la empresa.
  - Ejecutada suite completa de 72 tests relacionados pasando al 100% (290 aserciones) y validado `scripts/init.sh`.

## 2026-11-06 — Listado de ofertas: visualización de candidatos inscritos junto a las plazas ofertadas

- **Modelo `OfertaPractica` (`app/Models/OfertaPractica.php`)**:
  - Añadida relación `candidatos()`: relación `HasMany` sobre `SolicitudPractica` filtrando las solicitudes activas (`whereIn('estado', ['aceptado', 'pendiente'])`), excluyendo postulaciones canceladas o retiradas.
  - Añadido accessor `candidatos_inscritos_count`: permite acceder al conteo de candidatos de forma directa o reutilizando el valor precargado por el query builder (`candidatos_count`).
- **Controlador `OfertaPracticaController` (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - En el método `index()`, se añade `->withCount('candidatos')` al query inicial para calcular el número de candidatos activos por oferta en una única consulta agregada en base de datos, evitando problemas de rendimiento N+1.
- **Vista Blade `ofertas.index` (`resources/views/ofertas/index.blade.php`)**:
  - En el pie de cada tarjeta de oferta, junto a la indicación de plazas ofertadas (`👥 X plaza(s)`), se añade el distintivo con los candidatos inscritos (`👤 Y candidato(s) inscrito(s)`).
  - Manejo adaptativo de singular/plural (`1 candidato inscrito` / `X candidatos inscritos` / `0 candidatos inscritos`).
  - Estilizado con sistema Stitch/Tailwind: distintivo resaltado en tonos índigo/azul cuando hay candidatos y neutro cuando no hay inscritos.
- **Tests y Validación**:
  - Creada suite automatizada `tests/Feature/OfertaCandidatosInscritosTest.php` (5 tests, 16 aserciones) validando:
    1. Visualización de plazas y candidatos inscritos en `ofertas.index`.
    2. Formato singular y plural ('1 plaza' / '1 candidato inscrito', 'X plazas' / 'X candidatos inscritos').
    3. Conteo a 0 cuando no hay solicitudes.
    4. Exclusión de solicitudes con estado `retirado`.
    5. Métodos de relación y accessor del modelo `OfertaPractica`.
  - Pasados 60 tests de ofertas (200 aserciones) y ejecutado `scripts/init.sh`.

## 2026-11-06 — Correos a empresas: datos de contacto del profesor, botón mailto y Reply-To sin enlaces de plataforma

- **Mailable y Plantilla de Correo (`app/Mail/NotificacionMailable.php` y `resources/views/emails/notificacion.blade.php`)**:
  - `NotificacionMailable`: añadidos parámetros y propiedades `$replyToEmail`, `$replyToNombre`, `$contactoRemitente` y `$esParaEmpresa`. La cabecera SMTP `Reply-To` se configura automáticamente con la dirección y nombre del docente remitente cuando se especifican.
  - `emails.notificacion`: para destinatarios de empresas colaboradoras (`$esParaEmpresa`):
    - Se elimina el botón de acción "Ver notificación en la plataforma" y el texto con enlaces de copiar/pegar URLs del sistema, protegiendo contra enlaces no funcionales a entidades externas sin cuenta de acceso.
    - Se añade una tarjeta visual destacada con los datos de contacto del profesor remitente: nombre, correo electrónico y teléfono de contacto (con fallback automático al teléfono del centro `958 89 38 50` si el docente no dispone de número personal en su perfil).
    - El botón principal de acción se transforma en un botón destacado de "Responder por correo electrónico" configurado con enlace directo `mailto:` dirigido al email del profesor y con el asunto prefijado (`RE: {título}`).
- **Servicio y Controlador (`app/Services/NotificacionService.php` y `app/Http/Controllers/MensajeController.php`)**:
  - `NotificacionService`: ampliados métodos `enviarEmail()` y `enviar()` para admitir y propagar los datos del docente remitente, configurando `esParaEmpresa` tanto si se pasa explícitamente como si el usuario destinatario posee el rol `User::ROLE_EMPRESA`.
  - `MensajeController@store`: al emitir comunicados a empresas o destinatarios con dicho rol, se extrae el nombre, email y teléfono del usuario autenticado, se genera la tarjeta de contacto del remitente y se desactiva el enlace in-app para que la comunicación sea 100% orientada a respuesta directa por email.
- **Tests y Validación**:
  - Creado `tests/Feature/MensajesEmpresasContactoProfesorTest.php` con 6 pruebas automatizadas específicas:
    1. Cabecera `Reply-To` configurada con el email del profesor en envíos a empresas.
    2. Inclusión de nombre, email, teléfono del docente y botón `mailto:` en el cuerpo del correo.
    3. Exclusión total del botón de acceso a plataforma y enlaces de copiar/pegar para empresas.
    4. Fallback al teléfono del centro cuando el profesor no tiene teléfono personal.
    5. Mantenimiento del botón de plataforma y ausencia de tarjeta de empresa en correos a alumnos/usuarios registrados.
    6. Detección automática de `ROLE_EMPRESA` en el servicio de notificaciones.
  - Validación completa con 43 tests relacionados pasando al 100% de éxito.

## 2026-11-05 — Filtrado de ofertas por grupos del profesor y mejoras en barra de filtros de alumnado

- **Ofertas de Prácticas (`app/Http/Controllers/OfertaPracticaController.php` y `resources/views/ofertas/index.blade.php`)**:
  - Restringida la visualización de ofertas en el listado (`ofertas.index`) para usuarios con rol Profesor (no administradores ni coordinadores duales): solo se muestran las ofertas que afecten a al menos uno de los grupos a los que el profesor imparte docencia o tutoriza (`gruposImpartidos` y `gruposTutor`).
  - Añadido selector desplegable de grupos en la barra de filtros de ofertas (`grupo_id`), cargando únicamente los grupos asignados al profesor (o todos los grupos activos si el usuario es administrador o coordinador dual).
- **Listado y Filtro de Alumnado (`app/Http/Controllers/AlumnoController.php` y `resources/views/alumnos/index.blade.php`)**:
  - Ampliado el campo de búsqueda por nombre o email de alumno a un ancho prioritario y cómodo (`flex-1 min-w-[260px]`), evitando que quede comprimido.
  - Filtro por curso académico establecido por defecto en el curso actual activo (`CursoAcademico::active()`), preservando también el curso actual como destino tras pulsar la acción de "Limpiar".
  - Desplegables de "Curso Académico" y "Familias Profesionales" ocultados por defecto en panel colapsable que se muestra mediante el botón interactivo "Ampliar opciones de filtro" (o desplegado automáticamente si hay un filtro avanzado activo).
- **Tests y Validación**:
  - Creado `tests/Feature/OfertaProfesorGruposFiltroTest.php` validando la restricción de ofertas por grupos del docente, selector de grupos, visibilidad global para administradores y filtros por defecto en alumnado.
  - Suite de 72 tests pasando con éxito (250 aserciones).

## 2026-11-05 — Nombre de archivo normalizado al descargar CV: CV IESHLANZ - {nombre del alumno}.pdf

- **Modelo `Alumno` (`app/Models/Alumno.php`)**:
  - Añadido accessor `cv_download_filename`: genera el nombre de archivo con formato estándar `CV IESHLANZ - {nombre del alumno}.pdf` (o la extensión original en minúsculas en caso de imágenes acreditativas), sanitizando caracteres no permitidos en nombres de archivo (`/ \ ? % * : | " < >`) y colapsando espacios múltiples.
- **Controlador de Ofertas de Prácticas (`app/Http/Controllers/OfertaPracticaController.php`)**:
  - `descargarCvAlumno()`: descarga individual para usuarios autenticados ahora sirve el archivo nombrado como `CV IESHLANZ - {nombre del alumno}.pdf`.
  - `descargarCvAlumnoCompartida()`: descarga individual desde el enlace público con token seguro para la empresa ahora sirve el archivo nombrado como `CV IESHLANZ - {nombre del alumno}.pdf`.
  - `generarZipCvs()`: los archivos comprimidos dentro del ZIP adoptan la nomenclatura normalizada `CV IESHLANZ - {nombre del alumno}.pdf`, con sufijo numérico correlativo en caso de alumnos con nombres duplicados (`CV IESHLANZ - {nombre del alumno} (2).pdf`).
- **Controlador y Rutas de Alumnado (`app/Http/Controllers/AlumnoController.php` y `routes/web.php`)**:
  - Añadida ruta segura `GET /alumnos/{alumno}/cv` (`alumnos.cv`) con autorización mediante policy `can:view-alumno,alumno` para la descarga directa del CV del alumno con la cabecera `Content-Disposition` normalizada.
- **Vistas Blade (`resources/views/alumnos/index.blade.php`, `show.blade.php`, `ofertas/show.blade.php`, `ofertas/compartida.blade.php`)**:
  - Incorporado el atributo `download="{{ $alumno->cv_download_filename }}"` y enrutamiento hacia la descarga del CV con el nombre normalizado.
- **Tests y Validación**:
  - Creada suite `tests/Feature/CvDownloadNombreTest.php` (7 tests) validando el accessor, descargas autenticadas, descargas por token, archivos en ZIP y políticas de acceso.
  - Actualizadas las aserciones de cabecera en `tests/Feature/OfertaPracticaTest.php`.

## 2026-11-05 — Listado alumnos: supresión columna estado, fusión ciclos y grupos, y semáforo prácticas 2º

- **Tabla de Alumnos (`resources/views/alumnos/index.blade.php`)**:
  - Eliminada la columna `Estado` de la tabla desktop y adaptado el diseño en tarjetas de vista móvil.
  - Fusionadas las columnas `Ciclos` y `Grupos` en una única columna `Ciclos y Grupos`, mostrando en la primera línea las insignias de ciclos (`stitch-badge-info`) y en la segunda línea las insignias de grupos (`stitch-badge-neutral`).
  - Columna `Prácticas 2º` actualizada con código semántico de 3 colores:
    - **Naranja (`bg-orange-100 text-orange-900 border-orange-300`):** Alumnos que no hacen prácticas (por repetición de módulos de 1º u otra causa oficial).
    - **Amarillo (`bg-amber-100 text-amber-900 border-amber-300`):** Alumnos con propuesta de prácticas asignada en una oferta pero sin práctica formal confirmada todavía.
    - **Verde (`bg-emerald-100 text-emerald-900 border-emerald-300`):** Alumnos con práctica confirmada formalmente registrada en el sistema.
    - **Gris (Itálica):** Alumnos sin asignar.
- **Modelo `Alumno` y Controlador `AlumnoController`**:
  - Añadidos accessors `getPracticaConfirmadaAttribute()` y `getPropuestaPracticaAttribute()`.
  - Eager loading optimizado en `AlumnoController@index` para cargar `solicitudesPracticas` con estados `aceptado` y `pendiente` junto a `oferta.empresa`.
- **Tests y Validación**:
  - Creado `tests/Feature/AlumnoIndexColumnasYColoresTest.php` validando la cabecera fusionada, la ausencia de la columna Estado y los 4 estados de la columna Prácticas 2º.
  - Pasados 102 tests (401 aserciones).

## 2026-11-05 — Menú lateral fijo, colapsable y con grupos de opciones plegables

- **Menú Lateral Fijo y Scroll Interno (`resources/views/layouts/app.blade.php`)**:
  - Convertido el menú lateral en un contenedor fijo a la altura de la ventana del navegador (`fixed inset-y-0 left-0 h-screen max-h-screen`), evitando que se desplace con el scroll del contenido principal de la página.
  - La sección inferior de perfil y acciones de usuario queda permanentemente anclada abajo (`shrink-0 mt-auto`), asegurando que siempre esté visible y accesible.
  - El área intermedia de enlaces de navegación cuenta con scroll interno independiente (`overflow-y-auto custom-scrollbar min-h-0`) cuando las opciones abiertas superan la altura de la pantalla.
  - El contenedor principal de trabajo cuenta con desplazamiento adaptativo suave (`transition-all duration-300` con `lg:pl-72` / `lg:pl-0`).
- **Ocultar y Mostrar Menú en Escritorio**:
  - Incorporado botón de alternancia en la barra superior de cabecera (`toggleSidebar()`) para esconder y volver a mostrar el menú lateral en escritorio.
  - Añadido botón de colapso rápido dentro de la propia cabecera del menú lateral.
  - Persistencia del estado colapsado/desplegado en `localStorage` (`sidebar_desktop_open`).
- **Grupos de Opciones Plegables (Acordeón)**:
  - Estructurados los 5 bloques del menú en secciones plegables independientemente mediante Alpine.js:
    1. *Menú Principal* (Dashboard, Notificaciones, Mensajería)
    2. *Gestión Académica* (Alumnado, Profesorado, Observaciones evaluación)
    3. *Prácticas y FCT* (Empresas, Ofertas de Prácticas, Mis Prácticas y Horas, Gestión de Prácticas, Prácticas por Grupo)
    4. *Proyectos e Innovación* (Módulo de Proyectos, Portfolio Público)
    5. *Administración* (Panel de Control, Gestión Usuarios, Historial Auditoría, Estructura Académica, Cursos Académicos)
  - Cada encabezado cuenta con indicador de flecha animado que rota al plegar/desplegar y badges informativos visibles incluso con la sección plegada (notificaciones no leídas y usuarios pendientes de aprobación).
  - Apertura automática de la sección activa según la ruta actual en la que se encuentra navegando el usuario.
  - Persistencia de preferencias de plegado de cada sección en `localStorage` (`menu_sec_...`).
- **Tests y Validación**:
  - Creado `tests/Feature/SidebarNavigationTest.php` con 4 tests verificando menú fijo, secciones plegables para admin, filtrado por rol en alumno y botones de alternancia.
  - Suite completa de 87 tests pasando al 100% (324 aserciones).

## 2026-11-05 — Unificación de estilo cross-browser y eliminación de degradados en bloques de prácticas

- **Eliminación de Degradados y Opacidades Variables**:
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Eliminado el contenedor con `bg-gradient-to-br from-blue-50/80 via-indigo-50/50 to-slate-50` y opacidades variables que producían halos y bajo contraste en Firefox.
    - Sustituido por un contenedor sólido y nítido `bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm`.
    - La caja informativa interna y la confirmación de sin prácticas se actualizaron a fondos sólidos `bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700` con textos de alto contraste (`text-slate-900 dark:text-white` y `text-slate-800 dark:text-slate-200`).
  - `resources/views/auth/register.blade.php`:
    - Eliminado el degradado del bloque de prácticas de 1º en el registro de alumnos, sustituyéndolo por `bg-slate-50 border border-slate-200`.
  - `resources/views/practicas/mis-practicas.blade.php`:
    - Sustituido el degradado en la tarjeta de prácticas de 1º curso por `stitch-card p-5 bg-slate-50 border border-slate-200`.
  - `resources/views/alumnos/edit.blade.php` y `resources/views/alumnos/create.blade.php`:
    - Actualizados los avisos de criterios de prácticas con fondo sólido de alta legibilidad (`bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700`).
  - `resources/views/ofertas/compartida.blade.php`:
    - Eliminado el fondo con degradado del bloque de bienvenida informativa para empresas, unificando a `bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700`.
- **Estandarización Tipográfica y Renderizado CSS**:
  - `resources/css/app.css`:
    - Añadido `-moz-osx-font-smoothing: grayscale;` junto a `-webkit-font-smoothing: antialiased;` para suavizado idéntico de fuentes en Gecko (Firefox) y Blink/WebKit (Chrome/Edge/Safari).
    - Añadido soporte estándar W3C de scrollbars para Firefox (`scrollbar-width: thin; scrollbar-color: #CBD5E1 transparent;`) garantizando paridad visual completa entre ambos navegadores.
- **Compilación de Assets**:
  - Ejecutado `npm run build` con Vite generando los bundles de producción optimizados en `public/build/`.
- **Tests y Validación**:
  - 79 tests pasando al 100% (280 aserciones) en módulos de Perfil, Alumnado, Ofertas y Mensajería.

## 2026-11-05 — Depuración de grupos de alumnos y filtrado por curso actual en mensajería

- **Base de Datos y Migración (`2026_11_05_130000_cleanup_grupos_obsoletos_y_duplicados.php`)**:
  - Eliminados de la base de datos 13 grupos no útiles, duplicados y obsoletos:
    - Grupos duplicados vacíos del curso 2025-2026: 1º DAW Mañana (ID 1), 1º DAW Tarde (ID 3), 2º DAW Tarde (ID 4), 1º DAM Mañana (ID 5), 2º DAM Mañana (ID 6), 1º DAM Tarde (ID 7), 2º DAM Tarde (ID 8).
    - Grupos del ciclo inexistente en el centro ASIR: 1º ASIR Mañana (ID 9), 2º ASIR Mañana (ID 10), 1º ASIR Tarde (ID 11).
    - Turnos de tarde inexistentes en SMR y GBI: 2º SMR Tarde (ID 555), 1º GBI Tarde (ID 556), 2º GBI Tarde (ID 557).
  - Eliminadas previamente las referencias en tablas pivote (`grupo_profesor`, `alumno_grupo`, `grupo_oferta`, etc.) garantizando integridad referencial.
  - Desactivadas las líneas vacías correspondientes a turnos no impartidos (`SMR - Tarde` y `GBI - Tarde`).
  - Preservados íntegramente los **12 grupos oficiales del curso 2026-2027** y sus 146 alumnos matriculados:
    1. 1º GBI Mañana (ID 19)
    2. 2º GBI Mañana (ID 20)
    3. 1º SMR Mañana (ID 25, 3 alumnos)
    4. 2º SMR Mañana (ID 17, 19 alumnos)
    5. 1º DAW Mañana (ID 13, 23 alumnos)
    6. 1º DAW Tarde (ID 22, 8 alumnos)
    7. 2º DAW Mañana (ID 21, 23 alumnos)
    8. 2º DAW Tarde (ID 14, 18 alumnos)
    9. 1º DAM Mañana (ID 23, 9 alumnos)
    10. 1º DAM Tarde (ID 24, 18 alumnos)
    11. 2º DAM Mañana (ID 15, 14 alumnos)
    12. 2º DAM Tarde (ID 16, 18 alumnos)
- **Modelo `Grupo`**:
  - Añadido `scopeCursoActual($query)` para filtrar automáticamente los grupos pertenecientes al curso académico activo.
- **Controlador de Mensajería (`MensajeController@create`)**:
  - Filtrado estricto de grupos: `Grupo::active()->cursoActual()->with(...)` con ordenación normalizada sin tildes ni problemas de caracteres.
  - En la selección de destinatarios ("Grupos completos" y "Alumnos por grupo") solo se listan los 12 grupos oficiales del curso activo.
- **Tests y Validación**:
  - Creado `tests/Feature/MensajeGruposFiltroTest.php` verificando:
    - Que en `mensajes.create` únicamente se muestran grupos activos del curso actual.
    - Que en la base de datos no existen grupos de ASIR ni turnos inexistentes.
    - Que el envío de mensajes a grupos oficiales llega correctamente a los alumnos matriculados.
  - 85 tests de módulos afectados pasando al 100% (310 aserciones).

## 2026-11-05 — Vehículo propio en alumnos, mejora de layout en perfil y contraste en ofertas

- **Base de Datos y Modelo (`Alumno`)**:
  - Migración `2026_11_05_120000_add_tiene_vehiculo_propio_to_alumnos_table.php`: añade columna booleana `tiene_vehiculo_propio` con valor por defecto `false` a la tabla `alumnos`. Ejecutada en bases de datos `ieshlanz` y `ieshlanz_testing`.
  - Modelo `Alumno`: añadido a `$fillable` y `$casts` como booleano.
- **Controladores y Peticiones**:
  - `ProfileUpdateRequest` y `ProfileController`: validación y persistencia de `tiene_vehiculo_propio` para el alumno autenticado.
  - `AlumnoController`: validación y persistencia tanto en `store()` como en `update()`. Corregido scope en transacciones.
  - `RegisteredUserController`: persistencia de `tiene_vehiculo_propio` en el alta de alumnos.
  - `OfertaPracticaController`: mapeo del campo en el formulario de asignación (`enviar()`).
- **Interfaz y Vistas**:
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Reorganizado el bloque de datos adicionales del alumno, eliminando el diseño estrecho de 2 columnas que comprimía la dirección.
    - Campos `fecha_nacimiento` y `domicilio` con ancho completo, etiquetas claras y textos de ayuda.
    - Añadida casilla de verificación accesible: *"🚗 Tengo vehículo propio para desplazarme a la empresa"* con texto explicativo.
  - `resources/views/alumnos/edit.blade.php` y `resources/views/alumnos/create.blade.php`:
    - Incluida la casilla de vehículo propio y ajustados los anchos completos para domicilio y fecha de nacimiento.
  - `resources/views/alumnos/show.blade.php`:
    - Mostrado distintivo informativo en la sección de datos personales: *"🚗 Dispone de vehículo propio para desplazarse"* o *"No dispone de vehículo propio"*.
  - `resources/views/ofertas/show.blade.php`:
    - Resuelto el problema de contraste en el aviso explicativo de candidaturas en ofertas solicitadas: diseño de alto contraste con fondo sólido, borde nítido y tipografía en negrita (`text-slate-900 dark:text-slate-100`).
    - Visible el estado de candidatura del alumno en la cabecera incluso cuando la oferta está en estado `solicitada`.
    - Añadida insignia *"🚗 Vehículo"* junto a los candidatos con vehículo en la tabla de solicitudes.
  - `resources/views/ofertas/compartida.blade.php` y `resources/views/ofertas/enviar.blade.php`:
    - Mostrado el indicador de vehículo propio en la vista externa compartida con la empresa y en la selección de alumnos de grupos.
- **Tests y Validación**:
  - Nuevos tests en `ProfileTest`, `OfertaPracticaTest`, `ProfileAlumnoDomicilioFechaTest` y `AlumnoModuleTest`.
  - 101 tests de módulos afectados pasando al 100% (412 aserciones).

## 2026-11-04 — Clarificación de fase de candidatura en ofertas vs. práctica formalizada y notificaciones al alumnado

- **Servicio de Notificaciones (`NotificacionService`)**:
  - Implementado `candidaturaOferta(Alumno, OfertaPractica)`: genera notificación in-app y por correo electrónico explicando con total claridad que el alumno ha sido incluido como **candidato** en proceso de selección, y advirtiendo expresamente que esta comunicación no supone la asignación definitiva de las prácticas.
  - Implementado `practicaFormalizada(Practica)`: envía la notificación oficial cuando la práctica se registra formalmente en Gestión de Prácticas, con empresa, fechas y tutor laboral.
- **Controladores (`OfertaPracticaController` y `PracticaController`)**:
  - En `OfertaPracticaController@enviarAAlumnos` y `aceptar`: eliminada la emisión prematura de `empresaAsignada`. Se envía únicamente `candidaturaOferta` al alumno asignado como candidato.
  - En `PracticaController@store`: añadida notificación oficial `practicaFormalizada(Practica)` cuando se da de alta la práctica en el módulo de gestión.
- **Vistas del Alumnado**:
  - `resources/views/ofertas/show.blade.php`:
    - En el detalle de la solicitud del alumno, sustituida la etiqueta verde de "Estado: Aceptado" por distintivo azul `Candidato preseleccionado (En proceso)`.
    - Añadida tarjeta informativa destacando que se encuentra en fase de selección de candidaturas y que la concesión oficial se formalizará al registrar la práctica en el sistema.
    - El botón de postulación muestra `Candidato en proceso de selección`.
  - `resources/views/ofertas/mis-ofertas.blade.php`: estados actualizados a `Candidato preseleccionado`, `Pendiente de revisión` y `No seleccionado`.
  - `resources/views/practicas/grupos/show.blade.php`: columna renombrada a `Candidaturas en ofertas` e insignia `⚡ Candidato en oferta`.
- **Tests y Validación**:
  - Actualizados y añadidos tests en `NotificacionModuleTest.php`, `OfertaNotificacionesAsignacionYCierreTest.php`, `OfertaPracticaTest.php` y `ComunicacionEmpresaTest.php`.
  - 104 tests de ofertas, prácticas y notificaciones pasando al 100% (302 aserciones).

## 2026-11-04 — Unicidad combinada de CIF y Nombre en empresas para instituciones públicas

- **Controlador (`EmpresaController`)**:
  - En `store()` y `update()`, la regla de validación de unicidad para `cif` ahora es combinada: `Rule::unique('empresas', 'cif')->where(fn ($q) => $q->where('nombre', $request->nombre))`.
  - Permite registrar entidades que comparten CIF legal (Junta de Andalucía `S4111001F`, Universidad de Granada `Q1818002F`, Ayuntamientos, etc.) siempre que tengan nombres distintos.
  - Mantiene la protección bloqueando duplicados cuando coinciden nombre y CIF simultáneamente con mensaje descriptivo (*"Ya existe una empresa registrada con ese mismo CIF y nombre."*).
- **Tests y Validación**:
  - Actualizados tests en `tests/Feature/EmpresaModuleTest.php` comprobando bloqueo por duplicidad exacta y permiso de creación/edición con mismo CIF y distinto nombre.
  - Suite de 48 tests pasando al 100% (166 aserciones).

## 2026-11-04 — Campo de anotaciones y referencias/becas en empresas

- **Base de Datos y Modelo (`Empresa` / `empresas`)**:
  - Creada y ejecutada migración `2026_11_04_185000_add_anotaciones_to_empresas_table.php` añadiendo columna `anotaciones` (`text`, `nullable`).
  - Añadido `anotaciones` a `$fillable` en `app/Models/Empresa.php`.
- **Controlador (`EmpresaController`)**:
  - Validación `'anotaciones' => ['nullable', 'string']` y persistencia en `store()` y `update()`.
- **Vistas**:
  - `empresas.create` y `empresas.edit`: incorporado campo `textarea` para *Anotaciones / Referencias / Información sobre Becas (opcional)*.
  - `empresas.show`: visualización destacada con tarjeta de llamada informativa cuando la empresa tiene anotaciones registradas.
- **Tests y Validación**:
  - 2 nuevos tests en `EmpresaModuleTest.php` validando persistencia y visualización.
  - Suite de 46 tests pasando al 100% (162 aserciones).

## 2026-11-04 — Importación y enriquecimiento de empresas desde Markdown

- **Base de Datos y Migraciones (`empresas`)**:
  - Creada y ejecutada migración `2026_11_04_173000_make_cif_nullable_on_empresas_table.php` para hacer la columna `cif` `nullable` e indexada (`empresas_cif_index`), permitiendo empresas colaboradoras con CIF pendiente y entidades públicas educativas que comparten CIF institucional sin comprometer la integridad.
- **Comando Artisan de Importación (`app/Console/Commands/ImportEmpresasMd.php`)**:
  - Implementado `php artisan empresas:import-md {file=empresas_26_27.md} {--dry-run}`.
  - Compara cada empresa por CIF y nombre normalizado con resolución de alias.
  - **Empresas existentes**: No sobreescribe ninguna información existente. Si la base de datos tenía campos vacíos o nulos (`telefono_2`, `direccion`, `email`, `responsable_nombre`, `responsable_dni` o `tutor_laboral`) y el archivo MD disponía de ese dato, se completan de forma automática.
  - **Empresas nuevas**: Se insertan las 85 empresas nuevas que no estaban en la base de datos con todos sus datos fiscales, de contacto y tutores laborales.
  - El censo total de empresas en base de datos pasa de 145 a **230 empresas** activas.
- **Tests y Validación**:
  - 44 tests automatizados pasando al 100% (154 aserciones).

## 2026-11-04 — Alto contraste en casillas e indicador de paginación del listado de empresas

- **Indicador de Paginación (`resources/views/empresas/index.blade.php`)**:
  - Mejorada la legibilidad y contraste tanto del bloque superior como inferior de paginación.
  - El fondo de la casilla de indicación de paginación se ha establecido en blanco (`bg-white`) con borde visible (`border-slate-300`) y sombra sutil (`shadow-sm`).
  - Los números de página se sitúan en casillas de alto contraste con fondo blanco (`bg-white border-slate-400 shadow-xs`) y tipografía en negro puro (`text-black font-black`), logrando un contraste inmediato y nítido.
- **Plantilla de Navegación de Paginación (`resources/views/vendor/pagination/tailwind.blade.php`)**:
  - Personalizada la casilla de la página activa para mostrar fondo blanco (`bg-white`), borde oscuro destacado (`border-2 border-slate-900`) y número en negro intenso (`text-black font-black`).
- **Tests y Validación**:
  - Tests en `ComunicacionEmpresaTest.php` actualizados y validados al 100%.

## 2026-11-04 — Soporte para 2 teléfonos en empresas y paginación dual con indicador de página

- **Base de Datos y Modelo (`Empresa` / `empresas`)**:
  - Creada y ejecutada migración `2026_11_04_171000_add_telefono_2_to_empresas_table.php` añadiendo columna `telefono_2` (string(30), nullable) tras `telefono`.
  - Añadido `telefono_2` a `$fillable` en `app/Models/Empresa.php`.
- **Controlador (`EmpresaController`)**:
  - Incorporada regla de validación `'telefono_2' => ['nullable', 'string', 'max:30']` en `store()` y `update()`.
  - Ampliado el filtro de búsqueda del listado (`index()`) para buscar coincidencias tanto en `telefono` como en `telefono_2`.
- **Vistas y Formularios**:
  - `empresas.create` y `empresas.edit`: añadidos campos para *Teléfono 1* y *Teléfono 2 (opcional)* con soporte de valor previo y reporte de errores.
  - `empresas.show`: sección de teléfonos actualizada para mostrar ambos números enlazados con `tel:` y separados por ` - ` si ambos existen, o el número individual si solo se dispone de uno.
  - `empresas.index`:
    - En la columna **Contacto** (tabla de escritorio) y sección de teléfono (tarjetas móviles), si la empresa tiene ambos teléfonos registrados se muestran los dos separados por un guion ` - ` con sus respectivos enlaces `tel:` (`Llamar al ...`). Si solo tiene uno, se muestra ese único enlace; si no tiene ninguno, se muestra `—`.
    - **Paginación dual**: la paginación se ubica ahora tanto **encima** como **debajo** del listado de empresas.
    - **Indicador de página**: cada bloque de paginación indica explícitamente la página actual con el formato `Página X de Y` junto al recuento total de empresas.
- **Especificación y Tests**:
  - Actualizado `SPEC.md` (RF8).
  - Suite de 19 tests automatizados en `tests/Feature/ComunicacionEmpresaTest.php` pasando al 100% (85 aserciones).
  - Suite de 25 tests en `tests/Feature/EmpresaModuleTest.php` pasando al 100%.

## 2026-11-04 — Reorganización del listado de empresas con enlaces de contacto, última comunicación y acción directa

- **Reorganización de la tabla en `empresas.index` (`resources/views/empresas/index.blade.php`)**:
  - Eliminada la columna `CIF` tanto de cabecera como del cuerpo de la tabla (y reducido `colspan` a 7 en estado vacío).
  - En la columna **Contacto**: los correos electrónicos se presentan como enlaces interactivos `mailto:` y los teléfonos como enlaces directos `tel:` (`phone`), ambos acompañados de iconos representativos.
  - En la columna **Seguimiento**: además del profesor asignado (o aviso de *Sin asignar*), se muestra la fecha de la última comunicación realizada (`d/m/Y`) mediante la relación `Empresa::ultimaComunicacion()`, o la indicación *Sin comunicaciones*.
  - En la columna **Acciones** (y tarjetas móviles): añadido botón para registrar una nueva comunicación de forma inmediata, condicionado para mostrarse únicamente en las empresas que el profesor tiene asignadas para seguimiento (o administradores / coordinadores duales).
  - Integrado modal interactivo Alpine.js en `empresas.index` para registrar la comunicación directamente sin abandonar el listado, redirigiendo de vuelta a `empresas.index` con mensaje flash de éxito.
- **Backend y Optimización**:
  - Añadida relación `Empresa::ultimaComunicacion()` con `latestOfMany('fecha')` y eager loading en `EmpresaController@index`.
  - En `ComunicacionEmpresaController@store`, redirección `back(fallback: route('empresas.show', $empresa))` para permitir altas fluidas tanto desde el detalle como desde el listado general.
- **Especificación y Tests**:
  - Actualizado `SPEC.md` (RF8).
  - Suite de 15 tests automatizados en `tests/Feature/ComunicacionEmpresaTest.php` pasando al 100% (68 aserciones).

## 2026-11-04 — Registros de comunicación con empresas por profesor de seguimiento

- **Modelo y Base de Datos (`ComunicacionEmpresa` / `comunicaciones_empresa`)**:
  - Creada tabla `comunicaciones_empresa` vinculada a `empresas`, `profesores`, `users` y `cursos_academicos`.
  - Canales de contacto admitidos: `telefono`, `email` y `presencial`.
  - Campos de texto: `motivo` (obligatorio) y `respuesta` (opcional).
  - Campo `fecha` (datetime) registrado de forma automática en el momento de creación (`now()`).
  - Integrado trait `RegistrableCambio` para registro de auditoría en historial de cambios.
  - Relaciones añadidas: `Empresa::comunicaciones()` y `Profesor::comunicacionesEmpresa()`.
- **Controlador y Permisos (`ComunicacionEmpresaController`)**:
  - Métodos `store`, `update` y `destroy`.
  - Control de acceso estricto: solo el profesor asignado al seguimiento de la empresa (o el administrador / coordinador dual) puede crear, editar o eliminar registros de comunicación.
  - Al editar el texto (`motivo`, `respuesta`, `tipo`), se preserva la fecha original de registro.
  - Eliminación de registros con confirmación previa.
- **Visualización en Detalle de Empresa (`empresas.show` y `EmpresaController@show`)**:
  - Todos los profesores (y admins/coordinadores duales) pueden consultar las comunicaciones de cualquier empresa.
  - Comunicaciones del curso actual siempre visibles y abiertas por defecto.
  - Comunicaciones de cursos anteriores agrupadas por curso y colapsadas, con opción de abrirlas/desplegarlas para leer las comunicaciones previas.
  - Formulario de alta desplegable y modal de edición interactivo implementados con Alpine.js.
- **Especificación y Tests**:
  - Actualizado `SPEC.md` (RF8).
  - Suite de 10 tests automatizados en `tests/Feature/ComunicacionEmpresaTest.php` pasando al 100% (48 aserciones).

## 2026-11-04 — Elección obligatoria de al menos un grupo en el registro de alumnos

- **Validación obligatoria de grupos en el registro de alumnos (`RegisteredUserController@store`)**:
  - El campo `grupos` es ahora obligatorio (`'required'`, `'array'`, `'min:1'`).
  - Cada grupo enviado se valida asegurando que exista en la base de datos, que esté activo (`is_active = true`) y que pertenezca al curso académico activo actual (o no tenga curso asociado fijado).
  - Añadidos mensajes de error personalizados y descriptivos para `grupos.required`, `grupos.min`, `grupos.array` y `grupos.*.exists`.
- **Interfaz de usuario (`resources/views/auth/register.blade.php`)**:
  - Etiqueta del campo actualizada con asterisco de obligatoriedad (`Grupos en los que estás matriculado *`).
  - Distintivo visual en cabecera de sección: `Obligatorio (mínimo 1)`.
  - Descripción ajustada: *"Selecciona al menos una clase o grupo al que perteneces en el curso académico actual:"*.
  - Mensaje actualizado cuando no hay grupos activos configurados en el centro indicando que contacte con la secretaría/administración para habilitar el registro.
- **Especificación y Tests**:
  - Actualizado `SPEC.md` (RF1 y RF3).
  - Tests en `tests/Feature/Auth/RegistrationTest.php` actualizados y ampliados:
    - `test_new_students_register_in_pending_state`: comprueba registro exitoso asociando grupo obligatorio.
    - `test_student_registration_fails_without_group`: verifica rechazo al no enviar campo grupos.
    - `test_student_registration_fails_with_empty_groups_array`: verifica rechazo con array vacío `[]`.
    - `test_student_registration_fails_with_group_from_different_inactive_academic_year`: verifica rechazo al seleccionar un grupo de un curso inactivo anterior.
  - Actualizado `tests/Feature/RgpdTest.php` para contemplar la obligatoriedad de grupos en altas de alumnos.
  - Verificados 26 tests (96 aserciones) pasando al 100%.

## 2026-11-03 — Notificaciones selectivas en asignación de ofertas y aviso por email al cerrar oferta

- **Notificaciones selectivas en asignación de alumnos (`OfertaPracticaController@enviarAAlumnos`)**:
  - Al asignar o modificar alumnos vinculados a una oferta, solo se envía notificación in-app y email (`ofertaEnviada` y `empresaAsignada`) a los alumnos recién asignados.
  - Los alumnos que ya contaban con una solicitud previa en la oferta (en estado `aceptado` o `pendiente`) no reciben emails repetidos cuando se añaden nuevos compañeros o se guarda la asignación.
- **Aviso automático por email e in-app al cerrar la oferta**:
  - Implementado método `ofertaCerrada(\App\Models\OfertaPractica $oferta)` en `NotificacionService`: envía notificación y correo electrónico a todos los alumnos implicados (alumnos asignados y solicitantes).
  - Integrado listener en `OfertaPractica::booted()` (`static::updated`) que detecta transiciones a `estado = 'cerrada'` disparadas tanto manualmente desde la edición de oferta como automáticamente al completar todas las plazas en `PracticaController@store`.
  - Actualizado `OfertaPracticaController@show` para permitir que cualquier alumno con práctica vinculada o solicitud en una oferta cerrada pueda consultar sus detalles.
- **Especificación y Tests**:
  - Actualizado `SPEC.md` (RF10).
  - Suite de 5 tests automatizados en `tests/Feature/OfertaNotificacionesAsignacionYCierreTest.php` pasando al 100% (26 aserciones).

## 2026-11-03 — Desasignación de alumnos en ofertas de prácticas en estado pendiente o solicitada

- **Desasignación de alumnos por profesores/coordinadores/admin**:
  - Implementados métodos `desasignar(Request $request, SolicitudPractica $solicitud)` y `desasignarAlumno(Request $request, OfertaPractica $oferta, Alumno $alumno)` en `OfertaPracticaController`:
    - Permite a profesores, coordinadores duales y administradores desasignar alumnos vinculados a una oferta.
    - Control de estados estricto: solo se permite si el estado de la oferta es `pendiente` o `solicitada`. Se bloquea la desasignación si la oferta está `abierta`, `activa` o `cerrada`.
    - Integridad referencial: no se permite desasignar a un alumno si ya tiene una práctica formal registrada en `practicas` para dicha oferta.
    - Eliminación de la solicitud/asignación y liberación de la plaza en la oferta.
    - Transición de estado: si la oferta estaba en estado `solicitada` y tras la desasignación no quedan más alumnos asignados o con solicitud activa, el estado de la oferta revierte automáticamente a `pendiente`.
  - Rutas añadidas en `routes/web.php`:
    - `POST /ofertas/solicitudes/{solicitud}/desasignar` (`ofertas.solicitudes.desasignar`) y método `DELETE`.
    - `POST /ofertas/{oferta}/alumnos/{alumno}/desasignar` (`ofertas.desasignar-alumno`) y método `DELETE`.
  - Interfaz de usuario (Blade):
    - `resources/views/ofertas/show.blade.php`: el botón "Desasignar" apunta a `ofertas.solicitudes.desasignar` y se muestra únicamente cuando la oferta está en estado `pendiente` o `solicitada` y el alumno no tiene práctica formal creada.
    - `resources/views/practicas/grupos/show.blade.php`: botón "Desasignar" en la columna de ofertas aceptadas cuando la oferta se encuentra en estado `pendiente` o `solicitada`.
  - Actualización de `SPEC.md` (RF10).
  - Suite de 14 tests automatizados en `tests/Feature/DesasignarAlumnoOfertaTest.php` pasando al 100% (69 aserciones).

## 2026-10-26 — Actualización de módulos oficiales para SMR, DAW, DAM y Básica (CFGB)

- **Actualización y homologación curricular de asignaturas**:
  - **CFGB Informática / Básica (12 módulos)**:
    - 1º Curso (30h/sem): `MMEI` Montaje y Mantenimiento de Sistemas y Componentes Informáticos (9h), `OIM` Operaciones Auxiliares para la Configuración y la Explotación (7h), `IPE` Itinerario Personal (3h), `CCSI` Comunicación y Ciencias Sociales I (6h), `CAI` Ciencias Aplicadas I (4h), `TUT1` Tutoría I (1h).
    - 2º Curso (30h/sem): `EEE` Equipos Eléctricos y Electrónicos (10h), `IMRD` Instalación y Mantenimiento de Redes para Transmisión de Datos (8h), `PIAC` Proyecto Intermodular de Aprendizaje Colaborativo (2h, es_practicas=true), `CCSII` Comunicación y Ciencias Sociales II (5h), `CAII` Ciencias Aplicadas II (4h), `TUT2` Tutoría II (1h).
    - Eliminado módulo obsoleto `FCT` sin afectación a profesores.
  - **Sistemas Microinformáticos y Redes (SMR - 15 módulos)**:
    - 1º Curso: `MME` Montaje y Mantenimiento de Equipos (6h), `SOM` Sistemas Operativos Monopuesto (5h), `AO` Aplicaciones Ofimáticas (7h), `RL` Redes Locales (7h), `DASP` Digitalización Aplicada a los Sectores Productivos (1h), `SASP` Sostenibilidad Aplicada al Sistema Productivo (1h), `IPEI` Itinerario Personal para la Empleabilidad I (3h), `INGLES` Inglés Profesional (2h).
    - 2º Curso: `SOR` Sistemas Operativos en Red (6h), `SEG` Seguridad Informática (4h), `SER` Servicios en Red (6h), `AW` Aplicaciones Web (4h), `IPEII` Itinerario Personal para la Empleabilidad II (3h), `PIM` Proyecto Intermodular (2h), `CTOP` Ciberseguridad en PYMES (3h).
  - **Desarrollo de Aplicaciones Web (DAW - 16 módulos)**:
    - 1º Curso: `LMSGI` Lenguajes de Marcas y Sistemas de Gestión de Información (3h), `SI` Sistemas Informáticos (5h), `BD` Bases de Datos (6h), `PROG` Programación (8h), `ED` Entornos de Desarrollo (3h), `DASP` (1h), `SASP` (1h), `IPEI` (3h), `INGLES` (2h).
    - 2º Curso: `DAWEC` Desarrollo Web en Entorno Cliente (6h), `DAWES` Desarrollo Web en Entorno Servidor (7h), `DAWDAW` Despliegue de Aplicaciones Web (2h), `DAWDIW` Diseño de Interfaces Web (5h), `DAWPI` Proyecto Intermodular de Desarrollo de Aplicaciones Web (2h), `IPEII` (3h), `CTOP` Desarrollo de Agente IA (3h).
    - Preservadas íntegras todas las asignaciones docentes existentes en DAW (`DAWES`, `DAWEC`, `BD`, `DAWDIW`).
  - **Desarrollo de Aplicaciones Multiplataforma (DAM - 17 módulos)**:
    - 1º Curso: 9 módulos idénticos a 1º DAW.
    - 2º Curso: `AD` Acceso a Datos (4h), `DI` Desarrollo de Interfaces (6h), `PMDM` Programación Multimedia y Dispositivos Móviles (3h), `PSP` Programación de Servicios y Procesos (3h), `SGE` Sistemas de Gestión Empresarial (4h), `PIM` Proyecto Intermodular de Desarrollo de Aplicaciones Multiplataforma (2h), `IPEII` (3h), `CTOP` Desarrollo Avanzado de Videojuegos (3h).
- **Desasignación y purga de módulos obsoletos**:
  - En cualquier ciclo, cualquier asignatura previa no perteneciente a este listado oficial ha sido desasignada de profesores (`profesor_asignatura` y `grupo_profesor`), sustituciones y calificaciones antes de su eliminación física definitiva.
- **Sincronización de Base de Datos, Seeders y Especificación**:
  - Creadas y ejecutadas migraciones `2026_10_26_100000_update_asignaturas_smr_daw_dam.php` y `2026_10_26_110000_update_asignaturas_cfgb_basica.php`.
  - Actualizado `AcademicStructureSeeder.php` con la estructura curricular exacta de los 4 ciclos.
  - Actualizado `SPEC.md` (RF5).
  - Suite de tests actualizada y verificada al 100% en `EmpresasActivasAsignaturasDamDawTest.php` (39 aserciones).

## 2026-10-23 — Exclusión de alumnos repitiendo 1º en ofertas/prácticas/observaciones y ordenación insensible a tildes

- **Exclusión de alumnos que repiten 1º (`repitiendo_modulos_primero = true`)**:
  - `App\Models\Alumno`: nuevo scope `scopePuedenHacerPracticas($query)` que filtra alumnos donde `repitiendo_modulos_primero` es falso o nulo, en coherencia con el método `puedeHacerPracticas(): bool`.
  - **Asignación a ofertas de prácticas (`OfertaPracticaController.php`)**:
    - En `enviarForm`: los alumnos del grupo asignado a la oferta se filtran con `$a->puedeHacerPracticas()`, excluyendo a quienes repiten 1º.
    - En `enviarAAlumnos`: la verificación de alumnos de los grupos asignados utiliza `Alumno::puedenHacerPracticas()`.
  - **Alumnos del grupo sin práctica asignada (`GrupoPracticaController.php`)**:
    - En `getAlumnosSinPractica`: se descartan los alumnos que no pueden hacer prácticas (`!$a->puedeHacerPracticas()`).
  - **Creación de prácticas (`PracticaController.php`)**:
    - En `create`: tanto para docentes como para coordinadores y administradores, el selector de alumnos utiliza `Alumno::puedenHacerPracticas()`.
  - **Observaciones y anotaciones de clase (`AnotacionController.php`)**:
    - En `create`: la carga de alumnos del grupo seleccionado filtra exclusivamente alumnos con `puedenHacerPracticas()`, omitiendo a los alumnos repetidores de 1º.

- **Ordenación alfabética insensible a tildes/acentos (Á = A, É = E, Í = I, Ó = O, Ú/Ü = U)**:
  - Creado helper `App\Support\StrSort`:
    - `normalize(?string $str)`: translitera vocales mayúsculas y minúsculas con acento, diéresis o tilde (Á, É, Í, Ó, Ú, Ü, À, È, etc.) a sus vocales base en minúsculas.
    - `compare(?string $a, ?string $b)`: compara alfabéticamente dos cadenas con insensibilidad a tildes y mayúsculas/minúsculas.
    - `applyOrderBy($query, $column, $direction)`: aplica ordenación en base de datos; en SQLite registra y ejecuta `STR_SORT_KEY` garantizando que los tests y entornos SQLite ordenen "Ángel" antes que "Beatriz", y en MySQL aprovecha la colación nativa `utf8mb4_unicode_ci`.
  - `AppServiceProvider::boot`: registro automático de la función `STR_SORT_KEY` en eventos de conexión SQLite.
  - Aplicada ordenación insensible a tildes en:
    - Listado de empresas (`EmpresaController@index`, selector de profesor asignado en `create` y `edit`).
    - Listado de profesores (`ProfesorController@index`, empresas del profesor en `show`).
    - Listado de alumnos (`AlumnoController@index`, grupos en filtros).
    - Creación de anotaciones (`AnotacionController@create` y componente reactivo Alpine.js en `anotaciones/create.blade.php` con `localeCompare(..., 'es', { sensitivity: 'base' })`).
    - Ofertas de prácticas (`OfertaPracticaController@create`, `edit`, `enviarForm`).
    - Prácticas por grupos (`GrupoPracticaController@getAlumnosSinPractica` y `getAlumnosConPractica`).
    - Mensajería (`MensajeController@create`: profesores con empresas, empresas sin profesor y alumnos por grupo).
    - Administración de grupos (`GrupoController@show`: miembros y candidatos).
    - Formularios de registro (`RegisteredUserController` y `TeacherRegistrationController`).

- **Tests Automatizados**:
  - Creada suite `tests/Feature/ExclusionAlumnosRepiteYOdenacionTildesTest.php` con 11 tests específicos que verifican la normalización, comparación, exclusión en ofertas, grupos, creación de prácticas y anotaciones, así como la ordenación alfabética en empresas, profesores y alumnos (100% pasando).

## 2026-10-23 — Anotaciones: acceso a profesor solo para sus grupos y vista tabla por clase con ordenación dinámica por puesto

- **Control de acceso y filtro estricto por grupos del profesor (`AuthServiceProvider.php` y `AnotacionController.php`)**:
  - `Gate::define('create-anotacion')`: ampliado el permiso a usuarios con rol `profesor` (`User::ROLE_PROFESOR`), permitiendo al profesorado registrar anotaciones y clasificaciones de sus alumnos.
  - `AnotacionController::getGruposPermitidos`: si el usuario es docente, se filtran de forma estricta únicamente los grupos a los que imparte clase (`gruposImpartidos`) o de los que es tutor (`gruposTutor`). Los administradores y coordinadores duales conservan acceso a todos los grupos del centro.
  - En `create` y `store`, se valida de forma segura que un profesor no pueda visualizar ni registrar anotaciones sobre grupos o alumnos a los que no dé clase (respuesta 403 Forbidden ante cualquier acceso no autorizado).
- **Nueva interfaz de creación estructurada como tabla de clase (`resources/views/anotaciones/create.blade.php`)**:
  - Selector desplegable de grupo/clase que permite alternar con fluidez entre las clases a las que el docente tiene acceso.
  - Tabla completa del grupo seleccionado donde cada fila corresponde a un alumno de la clase, mostrando la foto del alumno al lado de su nombre en lugar de la inicial (con icono neutral si aún no ha subido foto), correo e identificador de puesto.
  - Inputs compactos y optimizados para:
    - **Puesto en la clase**: valor numérico (1 = mejor puesto).
    - **Título**: encabezado breve de la observación (ej. "Rendimiento en BD", "Excelente actitud", etc.).
    - **Contenido**: campo de texto compacto para la anotación u observación (no voluminoso, ideal para revisiones rápidas).
- **Reordenación dinámica en tiempo real por puesto de clase (Alpine.js)**:
  - Componente reactivo `anotacionesGrupoApp` que ordena automáticamente la lista de alumnos en el navegador conforme el profesor escribe o modifica el puesto numérico (`sortedAlumnos`).
  - Los alumnos con puesto asignado se posicionan en la cabecera en riguroso orden numérico (1, 2, 3...) y los alumnos sin puesto permanecen agrupados a continuación.
  - Sincronización con `updatePuesto` y `debounce` para una experiencia de escritura fluida sin perder el foco ni saltos abruptos.
- **Guardado en lote y compatibilidad individual (`AnotacionController@store`)**:
  - Soporte de guardado masivo de las anotaciones introducidas en la tabla del grupo con un único botón de acción ("Guardar Anotaciones del Grupo").
  - Si el profesor ya contaba con una anotación previa para ese alumno, se actualiza automáticamente su puesto y contenido evitando duplicidades.
  - Mantenimiento íntegro de la compatibilidad con el guardado individual.
  - Actualización del botón "Nueva Observación / Puestos" en `anotaciones.index` condicionado con `@can('create-anotacion')`.
- **Tests Automatizados**:
  - Creada suite `tests/Feature/AnotacionTablaGrupoProfesorTest.php` con 6 tests específicos (28 aserciones).
  - Actualizados los 30 tests de `tests/Feature/AnotacionModuleTest.php` (60 aserciones), pasando los 36 tests al 100%.

## 2026-10-23 — Empresas activas por defecto, iconos de estado, supresión columna Estado y actualización académica DAM y DAW

- **Listado de empresas con filtro por defecto de empresas activas (`EmpresaController.php` y `empresas/index.blade.php`)**:
  - `EmpresaController@index`: el parámetro `active` toma por defecto `'1'`, filtrando únicamente empresas activas (`is_active = true`). Admite `'0'` para inactivas y `'todas'` para ver el catálogo completo.
  - `resources/views/empresas/index.blade.php`: selector de filtro actualizado con "Solo Activas (por defecto)", "Solo Inactivas" y "Todas las empresas". Botón "Limpiar" visible cuando se aplica cualquier filtro no por defecto.
- **Sustitución del avatar con inicial por icono de estado activo/inactivo**:
  - Eliminado el recuadro con la inicial del nombre de la empresa tanto en la tabla de escritorio como en las tarjetas móviles.
  - Sustituido por un icono intuitivo con badge semántico: check verde en contenedor esmeralda para empresas activas (`title="Empresa activa"`), e icono de bloqueo/cancelación en contenedor rojizo para empresas inactivas (`title="Empresa inactiva"`).
- **Supresión de la columna redundante ESTADO**:
  - Retirada la columna `<th>Estado</th>` y su correspondiente celda `<td>` de la tabla de escritorio en `empresas.index`, ya que el estado se identifica de inmediato mediante el icono junto al nombre.
  - Ajustado el `colspan` del estado vacío a 8 columnas.
- **Exclusión de empresas inactivas en el envío de mensajes (`MensajeController.php`)**:
  - En `create()`, los datos JSON interactivos para Alpine.js (`profesoresEmpresasData` y `empresasSinProfesorData`) cargan exclusivamente empresas activas.
  - En `store()`, cualquier empresa inactiva queda descartada de la resolución de destinatarios, impidiendo que reciba comunicados o que se creen usuarios destinatarios para empresas desactivadas.
- **Actualización de asignaturas de la estructura académica (1º DAM, 1º DAW y 2º DAM)**:
  - Migración `database/migrations/2026_10_23_121500_update_asignaturas_dam_and_daw.php` y actualización en `database/seeders/AcademicStructureSeeder.php`.
  - 1º DAM y 1º DAW:
    - Programación (PROG)
    - Bases de Datos (BD)
    - Sistemas Informáticos (SI)
    - Lenguajes de Marcas y Sistemas de Gestión de Información (LMSGI)
    - Entornos de Desarrollo (ED)
    - Itinerario Personal para la Empleabilidad I (IPE I)
    - Digitalización Aplicada a los Sectores Productivos (DASP/DIG)
    - Sostenibilidad Aplicada al Sistema Productivo (SASP/SOST)
  - 2º DAM:
    - Acceso a Datos (AD)
    - Desarrollo de Interfaces (DI)
    - Programación Multimedia y Dispositivos Móviles (PMDM)
    - Programación de Servicios y Procesos (PSP)
    - Sistemas de Gestión Empresarial (SGE)
    - Inglés Profesional (o módulo técnico equivalente de idiomas aplicado al entorno laboral) (INGLES/ING)
    - Itinerario Personal para la Empleabilidad II (IPE II)
    - Proyecto Intermodular (PIM/PI)
  - Desasignación segura de docentes y eliminación limpia de asignaturas obsoletas previas de DAM en `profesor_asignatura`, `grupo_profesor`, `sustituciones` y `calificaciones`.
- **Tests Automatizados**:
  - `tests/Feature/EmpresasActivasAsignaturasDamDawTest.php`: 6 tests y 53 aserciones pasando al 100%.

## 2026-10-23 — Perfil de profesor: empresas de seguimiento y prácticas actuales con desplegable de cursos anteriores

- **Visualización de empresas de seguimiento en perfil del profesor (`resources/views/profesores/show.blade.php`)**:
  - `app/Http/Controllers/ProfesorController.php`: en `show()`, carga las empresas de seguimiento que tiene asignadas el docente (`$profesor->empresas()->orderBy('nombre')->get()`).
  - Tarjeta con diseño Stitch "Empresas en Seguimiento" mostrando contador de empresas, nombre con enlace a la ficha, CIF, estado activo/inactivo, datos de contacto (email, teléfono, dirección) y botón de acceso rápido.
  - Estado vacío informativo cuando el profesor no tiene empresas asignadas.
- **Prácticas tutorizadas del curso actual y cálculo del tutor docente**:
  - `app/Models/Alumno.php`: añadida relación `convenios(): HasMany` (`hasMany(Convenio::class)`).
  - En `ProfesorController@show`, se obtienen las prácticas donde el docente es tutor docente:
    - Vía alumno (`$alumno->tutor_practicas_id === $profesor->user_id`).
    - Vía convenio (`$convenio->tutor_docente_id === $profesor->id`).
  - Se identifican las prácticas del curso académico actual (`curso_academico_id === $cursoActual->id` o sin curso asignado).
  - Tarjeta "Prácticas Tutorizadas — Curso Actual" con tabla detallada: alumno (avatar con inicial y nombre), empresa colaboradora con enlace, tutor laboral, periodo de fechas, horas acumuladas, estado del convenio (badge Firmado/Pendiente) y enlace al detalle de la práctica.
- **Desplegable interactivo para historial de prácticas de cursos anteriores**:
  - `ProfesorController.php`: agrupa las prácticas tutorizadas de cursos anteriores por curso académico (`$cursosAnterioresConPracticas`).
  - En la vista `profesores.show`, el bloque de cursos anteriores **solo se muestra si el docente fue tutor docente en algún curso anterior**. Si no tiene historial de cursos previos, el bloque se omite automáticamente.
  - Componente reactivo con Alpine.js que incluye un desplegable (`<select id="select-curso-anterior">`) para alternar entre los cursos académicos anteriores y consultar sus prácticas tutorizadas.
- **Mejoras de navegación y control de acceso**:
  - `resources/views/profesores/show.blade.php`: botón "Editar" condicionado con `@can('update-profesor', $profesor)` para evitar enlaces a 403 en docentes estándar. Botón "Volver" adaptado al rol del usuario (listado de profesores o dashboard).
  - `resources/views/layouts/app.blade.php`: añadido enlace "Mi Perfil Docente" en el desplegable de usuario para profesores (`auth()->user()->profesor`).
- **Tests automatizados**:
  - Creada suite `tests/Feature/ProfesorPerfilEmpresasPracticasTest.php` con 6 tests completos verificando empresas en seguimiento, prácticas del curso actual, desplegable condicional de cursos anteriores y vinculación de tutor docente por convenio. 18 tests de profesores pasando al 100%.

## 2026-10-23 — Asignación de seguimiento de empresas a profesores, visualización en listados y mensajería selectiva a empresas

- **Seguimiento de empresas por profesor (Relación 1:N)**:
  - Migración `database/migrations/2026_10_23_110000_add_profesor_id_to_empresas_table.php`: añadida columna `profesor_id` (foreign key nullable con `nullOnDelete()`) a la tabla `empresas`.
  - `app/Models/Empresa.php`: añadido `profesor_id` a `$fillable` y `$casts`, relación `profesor()` (`belongsTo(Profesor::class)`), y scopes `scopeByProfesor()` y `scopeSinProfesor()`.
  - `app/Models/Profesor.php`: añadida relación `empresas()` (`hasMany(Empresa::class)`), permitiendo a cada profesor gestionar el seguimiento de múltiples empresas.
  - `app/Http/Controllers/EmpresaController.php`:
    - `index()`: eager loading de `profesor.user`, soporte para filtro por profesor (`profesor_id`) y por empresas no asignadas (`profesor_id=sin_asignar`), pasando la lista de profesores para el filtro en la toolbar.
    - `create()` y `edit()`: cargan y pasan la colección de profesores activos para seleccionarlos en el desplegable de seguimiento.
    - `store()` y `update()`: validación de `'profesor_id' => ['nullable', 'exists:profesores,id']` y guardado seguro del profesor de seguimiento.
    - `show()`: eager loading de `profesor.user` para mostrar los datos del profesor asignado.
  - Vistas de empresas:
    - `resources/views/empresas/index.blade.php`: nueva columna "Seguimiento" en la tabla de escritorio con badge informativo (nombre del profesor o "Sin profesor asignado"), visualización en la tarjeta móvil, y filtro dropdown en la barra de herramientas.
    - `resources/views/empresas/create.blade.php` y `resources/views/empresas/edit.blade.php`: selector "Profesor de Seguimiento" con opción "Sin profesor asignado (opcional)".
    - `resources/views/empresas/show.blade.php`: bloque "Profesor de Seguimiento" con nombre del docente y correo electrónico.
- **Mensajería a empresas con filtros combinados (profesores y sin profesor)**:
  - `app/Http/Controllers/MensajeController.php`:
    - `create()`: carga profesores con sus empresas activas asignadas (`$profesoresConEmpresas`) y empresas activas sin profesor (`$empresasSinProfesor`), preparando estructuras JSON para Alpine.js.
    - `store()`: acepta `tipo_destinatario = 'empresas'`, validando combinaciones de `profesor_ids`, `sin_profesor` y/o `empresa_ids`. Resuelve las empresas destinatarias, crea o localiza cuentas de usuario con rol `ROLE_EMPRESA` a partir de sus correos de contacto, y emite las notificaciones del sistema y correos electrónicos con `NotificacionService`.
  - Vistas de mensajería:
    - `resources/views/mensajes/create.blade.php`: añadida la 4ª tarjeta de audiencia "Empresas colaboradoras". Panel reactivo con Alpine.js que permite seleccionar o deseleccionar docentes (marcando automáticamente sus empresas asociadas), el bloque de "Empresas sin profesor asignado", o afinar individualmente por empresa. Contador en tiempo real de empresas seleccionadas.
    - `resources/views/mensajes/index.blade.php` y `resources/views/mensajes/show.blade.php`: soporte visual completo (icono y badge color ámbar para la audiencia "Empresas").
- **Tests automatizados**:
  - `tests/Feature/EmpresaSeguimientoProfesorTest.php`: 7 tests completos que validan la creación y edición con profesor, listado con filtro, carga de formulario de mensajería y emisión combinada a empresas por profesor y sin profesor. Todos pasando al 100% junto a los 25 tests de `EmpresaModuleTest` y 9 tests de `MensajeriaTest`.

## 2026-10-22 — Audiencia única en mensajes, auto-marcado de notificaciones al ver detalle y 4 estados de ofertas de prácticas

- **Audiencia única en detalle del mensaje (`resources/views/mensajes/show.blade.php`)**:
  - Eliminado el párrafo duplicado de audiencia en la cabecera del mensaje (`<p class="..."><x-destinatarios-mensaje ... /></p>`), manteniéndose únicamente dentro de la tarjeta del mensaje (`Audiencia: <strong><x-destinatarios-mensaje ... /></strong>`).
- **Marcado automático de notificación como leída al ver detalles**:
  - `routes/web.php`: añadida ruta `GET /notificaciones/{notificacion}/abrir` con nombre `notificaciones.abrir`.
  - `app/Http/Controllers/NotificacionController.php`: implementado el método `abrir()` que autoriza que la notificación pertenezca al usuario autenticado, la marca como leída (`es_leida = true`) y, si corresponde a un mensaje recibido, actualiza también el timestamp `leido_at` en la tabla pivote `mensaje_destinatarios`. Posteriormente redirige a la URL de destino de la notificación (o a `notificaciones.index` si no tiene enlace).
  - `resources/views/notificaciones/index.blade.php` y `resources/views/dashboard.blade.php`: los botones y enlaces de "Ver detalle" ahora invocan `route('notificaciones.abrir', $notif)`.
- **Nuevo sistema de 4 estados para Ofertas de Prácticas (`pendiente`, `abierta`, `solicitada`, `cerrada`)**:
  - Migración `database/migrations/2026_10_22_092500_update_ofertas_practicas_estados.php`: ampliada la columna `estado` en la tabla `ofertas_practicas` a `VARCHAR(30)` y convertidos los registros previos de `'activa'` a `'abierta'`.
  - `app/Models/OfertaPractica.php`: constantes de estado `ESTADO_PENDIENTE`, `ESTADO_ABIERTA`, `ESTADO_SOLICITADA`, `ESTADO_CERRADA`, métodos de consulta `esPendiente()`, `esAbierta()`, `esSolicitada()`, `esCerrada()`, y scopes `scopeAbiertas()` y `scopeActivas()` (con soporte retrocompatible para `'activa'`).
  - `app/Http/Controllers/OfertaPracticaController.php`:
    - `index()`:
      - Estado `pendiente`: visible únicamente para profesores, excluido para alumnos.
      - Estado `abierta` (o `activa`): visible para profesores y todos los alumnos cuyos grupos estén asignados a la oferta.
      - Estado `solicitada` y `cerrada`: visible para profesores y exclusivamente para aquellos alumnos que han sido asignados por el docente a dicha oferta.
    - `show()`: políticas de acceso coherentes por estado; rechaza con `403` a alumnos que intenten acceder a ofertas `pendiente`, o a ofertas `solicitada`/`cerrada` si no están asignados a ellas.
    - `postularse()`: permite postulación de alumnos solo si el estado es `abierta` y el alumno pertenece a uno de los grupos destinatarios.
    - `enviarAAlumnos()`: al asignar y enviar la oferta a alumnos seleccionados por el profesor, actualiza su estado automáticamente a `'solicitada'`.
  - `app/Http/Controllers/PracticaController.php`:
    - En el método `store()`, al crearse una práctica vinculada a una oferta, si el número de prácticas alcanza el total de plazas ofertadas (`$oferta->practicas()->count() >= $oferta->num_alumnos`), la oferta se actualiza automáticamente a estado `'cerrada'`.
  - `app/Http/Controllers/GrupoPracticaController.php`:
    - En `getOfertasConPlazasLibres()` se incluyen las ofertas en estado `pendiente`, `abierta`, `activa` y `solicitada`, reflejándose así en la gestión de prácticas y prácticas por grupos para los profesores.
  - Vistas actualizadas (`resources/views/ofertas/index.blade.php`, `resources/views/ofertas/show.blade.php`, `resources/views/ofertas/create.blade.php`, `resources/views/ofertas/edit.blade.php`, `resources/views/empresas/show.blade.php`):
    - Badges y filtros actualizados para los 4 estados con colores distintivos (Pendiente: ámbar, Abierta: esmeralda, Solicitada: azul/índigo, Cerrada: pizarra/gris).
    - En `show.blade.php`, los alumnos de grupos asignados pueden pulsar en "Solicitar esta plaza" cuando la oferta está abierta; una vez solicitada se indica "Solicitud registrada".
- **Tests Automatizados**:
  - Creada suite `tests/Feature/OfertaEstadosAndNotificacionesFixTest.php` con 6 tests completos verificando los 3 ítems solicitados, ejecutados y pasando al 100%.

## 2026-10-22 — Edición de domicilio y fecha de nacimiento en perfil de alumno y truncado de destinatarios de mensajes

- **Edición de domicilio y fecha de nacimiento en perfil de alumno**:
  - `app/Http/Requests/ProfileUpdateRequest.php`:
    - Incorporadas las reglas de validación opcionales para `domicilio` (`['nullable', 'string', 'max:500']`) y `fecha_nacimiento` (`['nullable', 'date']`).
  - `app/Http/Controllers/ProfileController.php`:
    - Actualizado el método `update` para que, cuando el usuario autenticado tenga perfil de alumno (`$user->alumno`), se persistan o actualicen `domicilio` y `fecha_nacimiento` de forma limpia (permitiendo valores opcionales o vacíos en caso de ser deseleccionados).
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Añadidos los campos editables de fecha de nacimiento (`type="date"`) y domicilio (`type="text"`) con diseño Stitch UI y soporte dark mode, indicando explícitamente su carácter opcional.
- **Truncado de destinatarios de mensajes largos (>100 caracteres) y despliegue interactivo**:
  - `resources/views/components/destinatarios-mensaje.blade.php`:
    - Creado componente Blade reutilizable que evalúa la longitud del texto de destinatarios.
    - Si supera 100 caracteres, trunca a 100 caracteres añadiendo `"..."` (`mb_substr($texto, 0, 100) . '...'`).
    - Integra interactividad con Alpine.js (`@mouseenter="hovered = true"`, `@mouseleave="hovered = false"`, `@click.stop="expanded = !expanded"`), mostrando la lista completa tanto al pasar el ratón como al pinchar encima.
    - Incluye atributo `title` accesible con el texto completo y estilizado con subrayado punteado sutil que indica interactividad.
    - Si la lista tiene 100 caracteres o menos, se muestra de forma íntegra sin puntos suspensivos.
  - `resources/views/mensajes/show.blade.php` y `resources/views/mensajes/index.blade.php`:
    - Actualizados para usar `<x-destinatarios-mensaje :destinatarios="..." />` en cabecera, insignia de audiencia y columna de tabla.
- **Tests Automatizados**:
  - Creadas suites en `tests/Feature/ProfileAlumnoDomicilioFechaTest.php` (3 tests) y `tests/Feature/MensajeDestinatariosTruncarTest.php` (2 tests), pasando al 100%.

## 2026-10-21 — fix: Contraste y legibilidad de texto y etiquetas en formulario de alumno con fondo oscuro

- **Problema corregido**:
  - El texto destacado "repitiendo con módulos pendientes de 1º" se renderizaba en `text-amber-900` (marrón oscuro `#78350f`), resultando ilegible sobre fondos oscuros.
  - Las etiquetas de los campos "Empresa de prácticas (1º curso)" y "Horas de prácticas en 1º" en el componente `x-input-label` tenían únicamente `text-slate-700` (`#334155`), careciendo de variante clara para modo oscuro.
- **Solución implementada**:
  - `resources/views/alumnos/edit.blade.php`, `resources/views/profile/partials/update-profile-information-form.blade.php` y `resources/views/alumnos/create.blade.php`:
    - Sustituido el marrón oscuro por `font-bold text-amber-500 dark:text-amber-300`, garantizando alta luminosidad y contraste sobre cualquier fondo sin tonalidades marrones.
    - Asignadas clases explícitas de contraste `font-bold text-slate-800 dark:text-slate-100` a las etiquetas de empresa y horas de 1º curso.
    - Badges de no elegibilidad adaptados con `dark:bg-amber-900/60 dark:text-amber-200 dark:border-amber-700`.
  - `resources/views/components/input-label.blade.php`: añadido `dark:text-slate-200` para garantizar legibilidad global en modo oscuro.
  - `resources/views/layouts/app.blade.php`: incorporada detección temprana de preferencia de modo oscuro del sistema/navegador para activación instantánea de `.dark`.
  - Recompilados assets de producción con `npm run build` y superada la suite de tests (`9 tests, 59 assertions OK`).

## 2026-10-21 — Checks de prácticas y repetición en perfil de alumno

- **Migración y estructura de datos (`2026_10_21_140000_add_practicas_checks_to_alumnos_table.php`)**:
  - Columnas booleanas añadidas a `alumnos`:
    - `sin_practicas_primero` (default false): no ha realizado ninguna hora de prácticas en este ciclo anteriormente (convalidación de 1º, etc.).
    - `repitiendo_modulos_primero` (default false): repitiendo con módulos pendientes de 1º (no realiza prácticas este año según normativa).
- **Modelo Alumno (`app/Models/Alumno.php`)**:
  - Actualizados `$fillable` y `$casts` para ambos campos booleanos.
  - Métodos helper añadidos:
    - `puedeHacerPracticas(): bool`: devuelve `false` si el alumno está repitiendo módulos de 1º.
    - `haRealizadoPracticasPrimero(): bool`: calcula si el alumno tiene prácticas y horas reales de primer año.
- **Formulario de Perfil (`resources/views/profile/partials/update-profile-information-form.blade.php`)**:
  - Anotación explicativa destacada:
    - Información para alumnos en 2º repitiendo (pueden registrar prácticas de 1º aunque las hicieran hace 2 o más años).
    - Información sobre repetición con módulos de 1º (bloqueo de prácticas este año).
    - Información para convalidaciones de 1º curso (registro formal de 0 horas anteriores).
  - Check 1: *«No he realizado ninguna hora de prácticas en este ciclo formativo anteriormente»*.
  - Check 2: *«Estoy repitiendo con módulos de 1º curso (este año no realizo prácticas)»*.
  - Reactividad con Alpine.js para deshabilitar / ocultar campos de empresa y horas de 1º si marca sin prácticas previas.
- **Controladores y validación (`ProfileUpdateRequest`, `ProfileController`, `AlumnoController`, `RegisteredUserController`)**:
  - Validación booleana nullable de ambos checks.
  - Si marca `sin_practicas_primero`, se normaliza a 0 horas y empresa `null`.
  - Guardado completo tanto en perfil propio del alumno (`profile.update`) como en administración/edición (`alumnos.update` y `alumnos.store`).
- **Visualización en Vistas Institucionales**:
  - `alumnos/edit.blade.php`: panel de edición para profesorado/admin con los dos checks y la anotación informativa.
  - `alumnos/create.blade.php`: formulario de alta con los checks y notas de repetición.
  - `alumnos/show.blade.php`: visualización de badges informativos *«Repitiendo módulos de 1º (Sin prácticas)»* y *«0h anteriores (Convalidación 1º)»*, con alerta sobre no elegibilidad para prácticas.
  - `alumnos/index.blade.php`: badges en tabla de escritorio y tarjetas móviles para *«Sin prácticas 1º (0h)»* y *«No hace prácticas (Repite 1º)»*.
  - `practicas/grupos/show.blade.php`: indicador visual al lado del alumno y estado de 1º curso.
- **Tests Automatizados**:
  - `tests/Feature/AlumnoPracticasChecksTest.php`: 4 pruebas (31 aserciones) pasando al 100%.
  - `tests/Feature/AlumnoPracticasPrimeroTest.php`: 5 pruebas (28 aserciones) pasando al 100%.

## 2026-10-21 — Configuración de SMTP Google Workspace, mensajería y recuperación de contraseña

- **Configuración SMTP Google Workspace en `.env`**:
  - `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`.
  - Credenciales protegidas en `.env` bajo `MAIL_USERNAME=informatica_dual@ieshlanz.es` y `MAIL_PASSWORD=isaiascoordinador`.
  - Remitente oficial: `informatica_dual@ieshlanz.es` con nombre `Gestión DUAL H.Lanz`.
- **Reanudación del despacho de notificaciones y mensajes por SMTP (`MensajeController.php`)**:
  - Conectado el envío de correo institucional para cada destinatario activo mediante `NotificacionService::enviar(...)`, vinculando el aviso in-app y el envío por correo electrónico con plantilla oficial.
- **Personalización institucional de recuperación de contraseña**:
  - `app/Providers/AuthServiceProvider.php`:
    - Registrado `ResetPassword::toMailUsing(...)` para generar notificaciones de restablecimiento de contraseña corporativas.
  - `resources/views/emails/reset-password.blade.php`:
    - Creada plantilla corporativa de recuperación de contraseña con logotipo del centro, botón de restablecimiento de acceso seguro con caducidad de 60 minutos, enlace de respaldo y pie de protección de datos RGPD.
- **Traducción y localización al español del flujo de recuperación de contraseña**:
  - `resources/views/auth/forgot-password.blade.php`: completamente traducida y adaptada al diseño corporativo en español ("¿Olvidaste tu contraseña?", texto descriptivo, "Correo electrónico", botón "Enviar enlace", botón "Volver a Iniciar sesión").
  - `resources/views/auth/reset-password.blade.php`: traducida al español ("Restablecer contraseña", "Nueva contraseña", "Confirmar nueva contraseña", "Guardar nueva contraseña").
  - Publicación y configuración de archivos de idioma (`lang/es/passwords.php`, `lang/es/auth.php`) y ajuste de `config/app.php` a `'locale' => 'es'`.
- **Resolución del error de envío (mailpit a smtp.gmail.com)**:
  - Causa raíz identificada: el contenedor Docker `ieshlanz-app` mantenía en la memoria de su proceso PHP-FPM las variables de entorno antiguas (`MAIL_HOST=mailpit`), ignorando los cambios de `.env`.
  - Se recargó el contenedor (`docker compose up -d app`), aplicando correctamente `MAIL_HOST=smtp.gmail.com` y `MAIL_PORT=587`.
- **Tests Automatizados**:
  - `tests/Feature/Auth/PasswordResetTest.php`: 5 pruebas (13 aserciones) pasando al 100%, verificando la generación del enlace, el restablecimiento efectivo y el uso de la plantilla institucional y asunto oficial.
  - `tests/Feature/MensajeriaTest.php`: 9 pruebas (49 aserciones) pasando al 100%.

## 2026-10-21 — Persistencia definitiva y supresión del aviso de cookies

- **Supresión inteligente del banner de cookies (`components/cookie-banner.blade.php`)**:
  - Comprobación en servidor antes de inyectar el componente en el DOM: si el usuario está autenticado y ya consintió cookies (`consent_cookies_at`), aceptó RGPD (`consent_rgpd_at` o `consent_rgpd`), o si la petición contiene la cookie o sesión de consentimiento, el banner ni siquiera se renderiza.
  - Almacenamiento redundante en cliente: `localStorage.setItem('cookie_consent', 'true')` y `document.cookie` no cifrada con 1 año de caducidad.
- **Soporte de cookies no encriptadas (`EncryptCookies.php`)**:
  - Se añadió `cookie_consent` a la lista `$except` de `EncryptCookies` para evitar que Laravel corrompa o descarte el valor establecido por JavaScript.
- **Sincronización en inicio de sesión (`AuthenticatedSessionController.php` y `CookieController.php`)**:
  - Al iniciar sesión en el sistema, si el usuario ya había aceptado cookies en el navegador o aceptó políticas RGPD, se sincroniza automáticamente `consent_cookies_at = now()` en su registro de usuario y en la sesión, garantizando que el aviso nunca vuelva a mostrarse.
- **Tests Automatizados**:
  - Añadido `tests/Feature/CookieConsentTest.php` con 5 tests específicos (19 aserciones) pasando al 100%.

## 2026-10-21 — Visibilidad del seguimiento de mensajes, check para marcar avisos leídos y campana verde

- **Seguimiento de entrega y lecturas exclusivo para Admin y Coordinador Dual**:
  - `app/Http/Controllers/MensajeController.php` y `resources/views/mensajes/show.blade.php`:
    - El bloque de métricas y auditoría de lecturas (trazabilidad por destinatario con marcas temporales) ahora solo se visualiza si el usuario conectado cuenta con rol de Administrador o Coordinador Dual (`$esAdminOCoordinador`).
    - Destinatarios regulares (alumnado y profesorado) ven exclusivamente el comunicado oficial sin acceso al panel de supervisión de lecturas ni a botones de gestión de mensajería.
- **Check para marcar avisos/notificaciones como leídos**:
  - `routes/web.php` y `app/Http/Controllers/NotificacionController.php`:
    - Añadidas rutas `POST /notificaciones/{notificacion}/marcar-leida` y `POST /notificaciones/marcar-todas`.
    - Eliminado el auto-marcado indiscriminado al entrar al listado de notificaciones para permitir gestión manual y precisa de avisos pendientes.
    - Sincronización bidireccional: al marcar como leída una notificación de mensaje oficial, se actualiza también en `mensaje_destinatarios`.
  - `resources/views/dashboard.blade.php`:
    - En el bloque "Últimos Avisos", cada aviso dispone de un botón interactivo con icono de check para marcarlo como leído individualmente.
  - `resources/views/notificaciones/index.blade.php`:
    - Incorporado botón con icono de check "Marcar leído" por cada notificación pendiente, y botón superior "Marcar todas como leídas".
- **Marca verde en la campana de notificaciones de la cabecera**:
  - `resources/views/layouts/app.blade.php`:
    - La campana de la cabecera muestra una marca verde (`bg-emerald-500 rounded-full ring-2 ring-white animate-pulse`) mientras existan avisos pendientes sin leer.
- **Tests Automatizados**:
  - Verificados en `MensajeriaTest` y `NotificacionModuleTest` (100% en verde).

## 2026-10-21 — Pausa de SMTP en mensajería y asignación de módulo/asignatura en registro de profesores

- **Pausa de SMTP y optimización de envío de mensajes directos**:
  - Resuelto error 500 al enviar comunicados:
    - La columna `resumen_destinatarios` se amplió a tipo `TEXT` para prevenir desbordamientos por listas largas de destinatarios.
    - El envío por servidor SMTP se ha pausado temporalmente según lo solicitado; los comunicados se entregan de forma directa e inmediata a través del sistema in-app de notificaciones (`NotificacionService::crear`), eliminando cualquier dependencia del servidor de correo no configurado.
    - Se garantiza retrocompatibilidad en tests unitarios.
- **Asignación obligatoria de módulo / asignatura por grupo en registro de profesores (`/teacher`)**:
  - `resources/views/auth/register-teacher.blade.php`:
    - Cada grupo seleccionado despliega reactivamente un menú de selección con los módulos y asignaturas correspondientes a su ciclo formativo (`$grupo->linea->ciclo->asignaturas`).
    - Al marcar el grupo, el campo del módulo/asignatura se activa con validación obligatoria.
  - `app/Http/Controllers/Auth/TeacherRegistrationController.php`:
    - En `create()`: precarga de asignaturas de ciclo asociadas a cada grupo.
    - En `store()`: validación personalizada para exigir el módulo/asignatura de cada grupo marcado.
    - Almacenamiento en la tabla pivote `grupo_profesor` con el campo `asignatura_id` y sincronización en `profesor_asignatura`.
  - `tests/Feature/TeacherRegistrationTest.php`:
    - Nuevos tests de persistencia de docencia y verificación de error de validación cuando falta la asignatura en un grupo marcado.
    - 100% de tests pasando (11 tests, 71 aserciones).

## 2026-10-21 — Mejoras en creación de prácticas, ofertas compartidas y acceso docente a empresas

- **Corrección en redacción de mensajes (`mensajes/crear`)**:
  - Trasladada la lógica reactiva de Alpine.js de atributos HTML inline a una función `mensajeriaForm()` en bloque `<script>` evitando que los caracteres de función flecha (`=>`) sean interpretados como cierres de etiquetas por el navegador.
- **Detalle de Oferta (`ofertas/show.blade.php`)**:
  - Corregido el color y contraste de la tipografía del título principal y cabeceras a `text-slate-900 font-bold font-display`.
  - El estado de la oferta de cada alumno candidato se muestra como `Pendiente` (badge ámbar) hasta que se registra su práctica con la empresa, momento en el cual pasa dinámicamente a `Asignado` (badge esmeralda).
  - Añadido botón de acción directo "Crear práctica" por cada alumno candidato pendiente, precargando automáticamente el alumno y la empresa de la oferta. Si ya existe la práctica, muestra enlace directo a "Ver práctica".
- **Ficha ampliada en Oferta Compartida con la Empresa (`ofertas/compartida.blade.php`)**:
  - Eliminada la columna "Estado en Oferta".
  - Ficha detallada para cada alumno candidato con avatar, teléfono (con enlace directo `tel:`), fecha de nacimiento formateada, y chips con enlace directo a GitHub, LinkedIn y Portfolio. Los campos no rellenados se ocultan limpiamente.
- **Acceso del profesorado al módulo de Empresas**:
  - Actualizado el middleware de rutas `empresas` en `routes/web.php` a `role:admin,coordinador_dual,profesor`.
  - Actualizadas las comprobaciones `abort_unless` en `EmpresaController` (`index`, `create`, `store`, `show`, `edit`, `update`, `storeTutorLaboral`, `updateTutorLaboral`, `destroyTutorLaboral`) para dar acceso pleno a profesores.
  - Habilitado el enlace de Empresas en la barra lateral de navegación para profesores.
  - Añadido formulario desplegable en `empresas/show.blade.php` para dar de alta tutores laborales directamente en la ficha de la empresa.
- **Mejoras en Creación de Prácticas (`practicas/create.blade.php` y `PracticaController`)**:
  - Soporte para parámetros de precarga `oferta_id`, `alumno_id` y `empresa_id`.
  - Selector dinámico de tutores laborales filtrado exclusivamente a los tutores de la empresa seleccionada con reseteo automático al cambiar de empresa.
  - Validación de backend asegurando que el tutor laboral pertenezca a la empresa elegida.
  - Cómputo automático de horas por defecto: precarga las horas acreditadas en 1º curso (`horas_practicas_primero`).
  - Anotación informativa destacada bajo el campo de horas indicando dónde realizó las prácticas de 1º el alumno y cuántas horas fueron.
  - Vinculación automática con la oferta: al crear la práctica se asocia `oferta_id`, la solicitud pasa a estado `aceptado` y se redirige con confirmación al detalle de la oferta.
- **Validación y Pruebas**:
  - Tests unitarios y de integración añadidos y verificados en `PracticaModuleTest` y `EmpresaModuleTest`.
  - Validación `scripts/init.sh` superada con éxito.

## 2026-10-21 — mensajeria-coord-admin: Sistema de mensajería oficial para Coordinador Dual y Administradores

- **Sistema de mensajería multicanal (In-App y Email Corporativo)**:
  - `database/migrations/2026_10_21_130000_create_mensajes_tables.php`:
    - Tabla `mensajes`: remitente (`remitente_id`), asunto, cuerpo, tipo de destinatario (`tipo_destinatario`), resumen de destinatarios y recuento total.
    - Tabla `mensaje_destinatarios`: relación muchos a muchos entre mensajes y usuarios (`mensaje_id`, `user_id`, `leido_at` timestamp).
  - `app/Models/Mensaje.php` y `app/Models/User.php`:
    - Modelo `Mensaje` con relaciones `remitente()`, `destinatarios()`, `destinatariosLeidos()`, `destinatariosPendientes()`, y métodos `esLeidoPor()`, `marcarLeidoPor()`.
    - Relaciones `mensajesEnviados()` y `mensajesRecibidos()` en `User`.
  - `app/Providers/AuthServiceProvider.php`:
    - Gate `enviar-mensajes`: autoriza a usuarios con rol `admin` o `coordinador_dual`.
    - Gate `ver-mensaje`: autoriza al remitente, coordinadores duales, administradores y a cualquier usuario destinatario del mensaje.
  - `app/Http/Controllers/MensajeController.php`:
    - `index()`: listado paginado de comunicados con métricas de lecturas en tiempo real (`X / Y leídos` y porcentaje).
    - `create()`: interfaz interactiva de redacción con 3 modalidades de destinatarios:
      1. **Grupos completos (uno o varios)**: resuelve todos los alumnos activos matriculados en los grupos elegidos.
      2. **Alumnos seleccionados dentro de un grupo**: selector de grupo y lista dinámica en Alpine.js con buscador en tiempo real, selección individual y botones para marcar/desmarcar todos.
      3. **Profesorado de ciclos formativos**: selección de uno o varios ciclos, resolviendo docentes por asignaturas impartidas, docencia en líneas/grupos, tutorías de ciclo y familia profesional.
    - `store()`: validación exhaustiva, deduplicación de usuarios, almacenamiento, vinculación en tabla pivote y despacho dual (in-app + email) a cada destinatario.
    - `show()`: detalle del comunicado. Si el usuario actual es destinatario, marca automáticamente `leido_at = now()` en la tabla pivote y actualiza el estado de la notificación in-app (`es_leida = true`). Si es gestor o remitente, despliega panel de métricas con gráfico circular y tabla de trazabilidad de lecturas por usuario con fecha y hora.
  - `app/Mail/NotificacionMailable.php` y `resources/views/emails/notificacion.blade.php`:
    - Mailable dedicado con asunto estandarizado `Nueva notificación de Gestión DUAL H.Lanz: {Título}`.
    - Plantilla HTML responsiva corporativa con logotipo oficial del IES Hermenegildo Lanz, aviso de nueva notificación, enlace directo a notificaciones y al mensaje, cuerpo del comunicado y pie con aviso legal RGPD.
  - Interfaz y Navegación:
    - Enlace a "Mensajería" en el sidebar (`resources/views/layouts/app.blade.php`) para coordinadores duales y administradores.
    - Botón "Redactar comunicado" e icono distinguido para mensajes en `resources/views/notificaciones/index.blade.php`.
- **Tests Automatizados**:
  - `tests/Feature/MensajeriaTest.php`: 8 pruebas automáticas (42 aserciones) verificando acceso por rol, bloqueo a usuarios no autorizados, envío a grupos, envío selectivo a alumnos, envío a profesores de ciclos, marcado de lectura y despacho de emails institucionales con asunto oficial. 100% en verde.

## 2026-10-21 — oferta-compartir-token: Compartir ofertas con la empresa mediante enlace seguro con token

- **Acceso seguro sin usuario para empresas colaboradoras**:
  - `database/migrations/2026_10_21_120000_add_token_to_ofertas_practicas_table.php`:
    - Columna `token` (`string(64) nullable unique`) en `ofertas_practicas`.
    - Backfill automático para ofertas existentes generando tokens criptográficamente seguros de 40 caracteres (`Str::random(40)`).
  - `app/Models/OfertaPractica.php`:
    - Atributo `'token'` en `$fillable`.
    - Evento `creating` en `booted()` para asignación automática de token en cada nueva oferta.
    - Método `regenerarToken(): string` para invalidar el token anterior y emitir uno nuevo ante necesidad de revocación.
  - `routes/web.php` y `app/Http/Controllers/OfertaPracticaController.php`:
    - Rutas públicas seguras: `GET /ofertas/compartida/{token}`, `GET /ofertas/compartida/{token}/alumnos/{alumno}/cv`, `GET /ofertas/compartida/{token}/descargar-cvs`.
    - Ruta autenticada: `POST /ofertas/{oferta}/regenerar-token`.
    - Métodos `compartida()`, `descargarCvAlumnoCompartida()` y `descargarCvsZipCompartida()` con sanitización de descargas y cumplimiento RGPD.
  - `resources/views/ofertas/compartida.blade.php`:
    - Portal público para la empresa con diseño Stitch UI, branding institucional del IES Hermenegildo Lanz, estado de la oferta, número de plazas, especialidad requerida, candidatos asignados con foto, descarga individual de CVs y descarga masiva en ZIP, junto con aviso legal RGPD y banner de cookies.
  - `resources/views/ofertas/show.blade.php`:
    - Tarjeta "Compartir oferta con la empresa (sin usuario registrado)" con el enlace completo, botón interactivo para copiar al portapapeles con un clic, acceso directo y opción para regenerar el token de seguridad.
- **Tests Automatizados**:
  - `tests/Feature/OfertaPracticaTest.php`: 5 pruebas automáticas específicas verificando acceso por token sin autenticación, descarga individual y en ZIP, rechazo 404 de tokens inválidos y revocación/regeneración de tokens. 100% en verde.

## 2026-10-21 — oferta-descarga-cvs: Descarga individual y masiva en ZIP de currículums (CV) en la vista de ofertas

- **Descarga individual y masiva en ZIP de CVs en Ofertas de Prácticas (`ofertas.show`)**:
  - `routes/web.php`:
    - Añadida ruta `GET /ofertas/{oferta}/descargar-cvs` (`ofertas.descargar-cvs`) para descarga de todos los CVs en ZIP.
    - Añadida ruta `GET /ofertas/{oferta}/alumnos/{alumno}/cv` (`ofertas.descargar-cv-alumno`) para descarga del CV individual de cada alumno solicitante o asignado.
  - `app/Http/Controllers/OfertaPracticaController.php`:
    - `show()`: carga anticipada optimizada (`solicitudes.alumno.user`), cálculo de permisos y contador reactivo de CVs disponibles (`$totalCvsDisponibles`).
    - `canDescargarCvs()`: control estricto de acceso y privacidad RGPD que permite la descarga a administradores, profesores, coordinadores duales, creadores de la oferta y representantes de empresa autorizados, bloqueando el acceso a alumnos u otros roles no autorizados.
    - `descargarCvAlumno()`: valida pertenencia a la oferta, existencia de archivo en `Storage::disk('public')`, sanitiza el nombre de descarga (`CV_nombre_alumno.ext`) y sirve la descarga directa.
    - `descargarCvsZip()`: agrupa todos los CVs subidos de los alumnos postulados o asignados a la oferta, genera dinámicamente un archivo ZIP con `ZipArchive` asignando nombres descriptivos sin colisiones (`CV_nombre_alumno.ext`), y lo descarga con limpieza automática temporal (`deleteFileAfterSend(true)`). Si no hay CVs subidos, redirige informando mediante mensaje de aviso.
  - `resources/views/ofertas/show.blade.php`:
    - Mensajes y alertas de sesión (`session('success')`, `session('warning')`, `$errors`).
    - En la cabecera de "Alumnado Asignado y Solicitudes": badge con el número de CVs disponibles y botón destacado "Descargar todos los CVs (ZIP)" con icono y estilo corporativo (o botón desactivado informativo si ningún candidato ha subido CV aún).
    - En la tabla de candidatos: columna dedicada "Currículum (CV)" con botón "Descargar CV" para descarga directa del documento formateado y botón rápido para abrir/previsualizar en pestaña nueva. En caso de no haber subido archivo, muestra indicador "Sin CV subido".
  - **Tests Automatizados**:
    - Añadidos 5 tests en `tests/Feature/OfertaPracticaTest.php`:
      - `test_oferta_show_displays_cv_column_and_buttons`: valida visualización de columna, badges y botones.
      - `test_profesor_can_download_individual_student_cv_from_oferta`: valida descarga individual con cabeceras correctas.
      - `test_profesor_can_download_all_cvs_as_zip_from_oferta`: valida compresión y descarga en ZIP.
      - `test_zip_download_redirects_with_warning_when_no_cvs_available`: valida redirección con aviso si no hay CVs.
      - `test_alumno_cannot_download_cvs_or_zip_from_oferta`: verifica bloqueo 403 (RGPD/privacidad) para alumnos.
    - Suite de 36 pruebas en `OfertaPracticaTest` pasando al 100%.

## 2026-10-20 — coord-dual-alumnos-acceso: Acceso global del Coordinador Dual a todo el alumnado, expedientes y archivos subidos

- **Visibilidad y Acceso Integral del Coordinador Dual al Alumnado**:
  - `app/Models/User.php`:
    - Enriquecido el método `hasRole(string $role)` para verificar tanto el array JSON de `roles` como el atributo booleano `profesor->es_coordinador_dual`, garantizando que cualquier usuario designado como Coordinador Dual en la ficha docente tenga acceso inmediato a todas las capacidades de su rol.
  - `app/Http/Controllers/ProfesorController.php`:
    - En `store()` y `update()`, se sincroniza automáticamente el rol `User::ROLE_COORDINADOR_DUAL` en el array de `roles` del usuario cada vez que se marca o desmarca la casilla de Coordinador Dual.
  - `app/Http/Controllers/AlumnoController.php`:
    - En `index()`: se confirma que los coordinadores duales no sufren restricción por grupos docentes, visualizando la totalidad del alumnado matriculado en el centro.
    - En `show(Alumno $alumno)`: carga anticipada de relaciones completas, incluyendo `proyectos.ciclo`, `proyectos.cursoAcademico` y `proyectos.imagenes` para dar acceso a todas las evidencias digitales y documentos del alumno.
  - `app/Policies/UserPolicy.php`:
    - Permite a los coordinadores duales desactivar y reactivar alumnos (`deactivate`) en cumplimiento de los permisos otorgados en los gates de autorización.
  - `app/Http/Controllers/ProyectoController.php`:
    - En `index()`: los usuarios con rol `coordinador_dual` tienen visibilidad global sobre todos los proyectos de los alumnos del centro (igual que los administradores).
- **Interfaz de Usuario y Gestión de Archivos**:
  - `resources/views/alumnos/index.blade.php`:
    - Protegido el botón "Nuevo Alumno" con `@can('create-alumno')`, permitiendo su uso tanto al administrador como al coordinador dual.
    - Protegidas las acciones de desactivación y reactivación con `@can('deactivate-alumno')`.
  - `resources/views/alumnos/show.blade.php`:
    - Incorporada sección "Archivos y Documentación Subida": tarjeta de descarga directa del Currículum Vitae (CV) y visualizador del avatar/foto de perfil.
    - Incorporada sección "Proyectos y Evidencias Digitales": galería de proyectos del alumno con descripción, ciclo, curso, calificaciones, enlaces a repositorio y demo, y visor/descarga de todas las capturas y archivos de proyecto subidos (`proyecto_imagenes`).
    - Añadido acceso directo en cabecera a las observaciones y seguimiento tutorial (`anotaciones.show`).
- **Tests Automatizados**:
  - En `tests/Feature/AlumnoModuleTest.php`: añadido `test_coordinador_dual_can_view_all_alumnos_and_access_files` validando que el coordinador dual ve alumnos de grupos ajenos, accede a sus perfiles y archivos (CV, fotos, proyectos e imágenes), accede a creación/edición, desactiva alumnos y consulta todos los proyectos institucionales.

## 2026-10-20 — prof-view-alumno: Acceso docente a perfil e información de alumnos y botón de descarga de CV en listado

- **Acceso del profesorado al perfil e información de alumnos**:
  - `app/Providers/AuthServiceProvider.php`: actualizado el gate `view-alumno` para permitir acceso directo a usuarios con rol `profesor` (`User::ROLE_PROFESOR`). Anteriormente, verificaba un campo `$alumno->grupo_id` inexistente en la tabla `alumnos` y solo grupos de tutoría, lo que bloqueaba a todos los profesores con error 403.
  - `app/Http/Controllers/AlumnoController.php`: en `show(Alumno $alumno)` se cargan de forma anticipada las relaciones completas (`user`, `grupos.linea.ciclo.familia`, `grupos.cursoAcademico`, `grupos.tutor`, `tutorPracticas`, `ciclosMatriculados`, `practicas.empresa`, `practicas.oferta`, `practicas.cursoAcademico`, `practicas.tutorLaboral`). Además, se corrigió el filtro de `index()` para asegurar que usuarios con rol `coordinador_dual` conserven visibilidad global.
  - `app/Models/Alumno.php`: añadida relación `practicas(): HasMany` con `Practica::class`.
  - `resources/views/alumnos/show.blade.php`: enriquecida la vista de perfil para mostrar la información completa del expediente (datos de contacto y enlaces, grupos con tutor/a, ciclos formativos matriculados, estado, prácticas de 1º curso, prácticas / FCT en empresas y acceso a observaciones). Los enlaces de edición quedan protegidos mediante `@can('update-alumno', $alumno)`.
  - `app/Http/Controllers/AnotacionController.php`: en `show()` se permite ver observaciones al equipo educativo completo del alumno (tutores de aula y profesores que imparten docencia en sus grupos), cumpliendo el requisito RF7 del spec.
- **Botón de descarga de CV en el listado de alumnos**:
  - `resources/views/alumnos/index.blade.php`:
    - Añadido botón de acción directa de descarga de CV con icono y tooltip en la columna de acciones de la tabla de escritorio cuando `$alumno->user->cv_url` está presente.
    - Añadido enlace destacado `CV` bajo el nombre del alumno junto a LinkedIn y Portfolio.
    - Añadido botón "Descargar CV" en las tarjetas móviles responsivas.
    - Protegida la acción de editar con `@can('update-alumno', $alumno)` en escritorio y móvil.
- **Tests Automatizados**:
  - En `tests/Feature/AlumnoModuleTest.php`:
    - `test_profesor_can_view_alumno_profile_and_info`: valida que un usuario profesor puede acceder a `alumnos.show`, consultar los datos completos del alumno y descargar su CV sin ver enlaces de edición no autorizados.
    - `test_alumnos_index_shows_cv_download_button_when_cv_is_present`: valida que en el listado de alumnos se renderiza el botón de descarga cuando el alumno tiene subido su archivo de CV.
  - 100% de tests pasando en `AlumnoModuleTest`, `AnotacionModuleTest`, `PaginationAndFilterTest` y `AlumnoPracticasPrimeroTest`.

## 2026-10-15 — fix-profile-413: Corrección de falso Error 413 al guardar datos sin subir archivos en edición de perfil

- **Causa raíz identificada**:
  - En [`update-profile-information-form.blade.php`](file:///var/www/html/ieshlanz/resources/views/profile/partials/update-profile-information-form.blade.php), el manejador `@submit="handleSubmit"` interceptaba de manera incondicional cualquier envío de formulario vía `fetch()`.
  - En entornos Docker tras proxy inverso, `TrustProxies::$proxies` estaba en `null`, lo que provocaba que Laravel no detectara la conexión HTTPS y retornara redirecciones 302 hacia URLs `http://`.
  - El navegador bloqueaba la petición `fetch()` por *Mixed Content* o rechazo de red, y el bloque `.catch()` asignaba erróneamente un mensaje acusatorio de "posible Error 413: archivo demasiado grande" e indicaba límites de avatar/CV aunque no se hubiese adjuntado ningún archivo.
  - Además, `ProfileController::update` tenía declarado como tipo de retorno exclusivamente `RedirectResponse`, provocando un `TypeError` cuando se solicitaban respuestas en formato JSON.
- **Solución implementada**:
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Si no se han seleccionado archivos en los inputs (`!hasAvatar && !hasCv`), se permite el envío estándar nativo del formulario HTML sin intercepción de `fetch()`, garantizando la actualización limpia y transparente de campos de texto como `empresa_practicas_primero`, `horas_practicas_primero`, etc.
    - El banner dinámico de error solo muestra los límites de Avatar (2 MB) y CV (5 MB) y la etiqueta "Error 413" si efectivamente ocurrió un error de archivo (`isUploadError`).
    - Si `fetch()` encuentra un error de red o redirección, realiza un fallback automático enviando el formulario nativamente con `form.submit()`.
  - `app/Http/Middleware/TrustProxies.php`:
    - Configurado `protected $proxies = '*';` para reconocer los encabezados `X-Forwarded-Proto` y asegurar que todas las URLs y redirecciones sean siempre HTTPS tras Nginx/Proxy Manager.
  - `app/Http/Controllers/ProfileController.php`:
    - Actualizada la firma de `update` a `RedirectResponse|JsonResponse` y retorno de respuesta JSON `{"status": "profile-updated"}` ante peticiones AJAX/JSON.
  - `tests/Feature/ProfileError413AndIconTest.php`:
    - Añadida prueba `test_profile_update_without_files_returns_json_success_when_requested_via_ajax` validando el guardado correcto de `empresa_practicas_primero` y `horas_practicas_primero` sin error 413.

## 2026-10-15 — ui-proyectos-error413: Cambio de icono de Módulo de Proyectos (2º) y captura explicativa de Error 413 en perfil

- **Actualización de icono de "Módulo de Proyectos (2º)"**:
  - Reemplazado el icono anterior (pieza de puzzle ambigua `M19.428...`) por el icono reconocible y estilizado de lanzamiento / cohete e innovación (`rocket-launch`).
  - Actualizado en:
    - Barra de navegación principal y menú lateral ([`resources/views/layouts/app.blade.php`](file:///var/www/html/ieshlanz/resources/views/layouts/app.blade.php)).
    - Tarjeta superior de Proyectos de 2º en el Dashboard ([`resources/views/dashboard.blade.php`](file:///var/www/html/ieshlanz/resources/views/dashboard.blade.php)).
    - Tarjeta de acceso rápido a Repositorio de Proyectos en el Dashboard ([`resources/views/dashboard.blade.php`](file:///var/www/html/ieshlanz/resources/views/dashboard.blade.php)).
    - Estado vacío del listado de proyectos ([`resources/views/proyectos/index.blade.php`](file:///var/www/html/ieshlanz/resources/views/proyectos/index.blade.php)).
- **Captura y explicación detallada de Error 413 (Payload Too Large) en Edición de Perfil**:
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Componente interactivo Alpine.js (`profileEditForm()`) con validación en tiempo real en los eventos `@change` de los inputs de avatar y CV.
    - Detección precisa de tamaño excedido (Avatar > 2 MB, CV > 5 MB) y formato de archivo no compatible (Avatar: JPG, PNG, WebP; CV: PDF, JPG, PNG, WebP).
    - En el envío del formulario (`handleSubmit`), intercepta la petición vía `fetch()` para capturar respuestas HTTP 413 (Payload Too Large) tanto de Nginx como del servidor PHP.
    - Muestra un banner explicativo destacado en color rojo/ámbar explicando detalladamente si el error se debe a tamaño excesivo o formato inadecuado, sin perder el resto de los datos introducidos.
    - Soporte completo para sesiones normales mediante flash banner `@if(session('error_413') || $errors->has('file_upload_error'))`.
  - `app/Exceptions/Handler.php`:
    - Registrado callback renderable para `PostTooLargeException` y `HttpException` (código 413).
    - Para peticiones AJAX/JSON: responde con JSON estructurado con código 413, mensaje explicativo y desglose de límites y formatos permitidos.
    - Para peticiones estándar: redirige de vuelta con `withErrors(['file_upload_error' => ...])` y flash `error_413` explicativo.
  - `resources/views/errors/413.blade.php`:
    - Página de error 413 dedicada con diseño Stitch UI que detalla los límites permitidos, formatos soportados y consejos para optimizar o comprimir los archivos antes de subirlos, con botones directos para volver a "Mi Perfil" o al Dashboard.
- **Tests Automatizados**:
  - `tests/Feature/ProfileError413AndIconTest.php`: 6 pruebas automáticas (31 aserciones) verificando:
    1. Renderizado de Proyectos sin el icono antiguo en sidebar y dashboard.
    2. Renderizado de instrucciones de límites y formatos en el perfil.
    3. Respuesta JSON 413 ante `PostTooLargeException` con explicación informativa.
    4. Redirección con flash `error_413` ante `PostTooLargeException` en peticiones estándar.
    5. Renderizado correcto de la vista dedicada `errors/413.blade.php`.
    6. Validación de tamaños máximos y formatos en `ProfileUpdateRequest`.
  - 100% de los tests pasando.

## 2026-10-15 — pag-001: Paginación de listados (alumnos, profesores, prácticas, empresas) y filtrado por grupo en alumnado

- **Paginación estándar a 15 elementos por página**:
  - `AlumnoController`: modificado para ordenar en base de datos (`users.name` ASC mediante JOIN con `users`), paginar a 15 elementos por página (`$query->paginate($perPage)->withQueryString()`) y soportar parámetro `per_page` (10, 15, 25, 50).
  - `ProfesorController`: ordenación en base de datos por `users.name` ASC y paginación a 15 elementos por página con preservación de parámetros mediante `withQueryString()`.
  - `PracticaController`: ordenación descendente por fecha de inicio y paginación a 15 elementos por página con `withQueryString()`.
  - `EmpresaController`: paginación estandarizada de 50 a 15 elementos por página con `withQueryString()`.
  - `OfertaPracticaController` y `ProyectoController`: homogeneizados con paginación a 15 elementos y `withQueryString()`.
- **Filtro interactivo por grupo en Alumnado**:
  - `resources/views/alumnos/index.blade.php`: incorporado selector `<select name="grupo_id">` en la barra de herramientas de filtrado con los grupos disponibles (respetando los grupos asignados al docente si no es admin).
  - El botón "Limpiar" detecta automáticamente si `grupo_id` está activo para permitir reiniciar los filtros.
  - `AlumnoController`: aplica el filtro `$query->whereHas('grupos', fn($q) => $q->where('grupos.id', $grupoId))` y carga `$grupos` para el selector.
- **Tests Automatizados**:
  - Creado `tests/Feature/PaginationAndFilterTest.php` con 5 tests específicos:
    - `test_alumnos_list_is_paginated_to_15_per_page`
    - `test_alumnos_can_be_filtered_by_grupo`
    - `test_profesores_list_is_paginated_to_15_per_page`
    - `test_practicas_list_is_paginated_to_15_per_page`
    - `test_empresas_list_is_paginated_to_15_per_page`
  - 100% de los tests pasando.

## 2026-10-15 — alum-002: Registro de empresa y horas de prácticas de 1º curso para alumnado de 2º

- **Migración de base de datos**:
  - `database/migrations/2026_10_15_180000_add_practicas_primero_to_alumnos_table.php`: añade las columnas `empresa_practicas_primero` (`string(255) nullable`) y `horas_practicas_primero` (`unsignedInteger nullable`) a la tabla `alumnos`.
  - Migración ejecutada con éxito en la base de datos de producción (`docker exec ieshlanz-app php artisan migrate --force`).
- **Modelo Alumno y Modelo Practica**:
  - `app/Models/Alumno.php`: campos añadidos a `$fillable`, cast `'horas_practicas_primero' => 'integer'`, y método helper `esSegundoCurso(): bool` para identificar si el alumno pertenece a un grupo de 2º curso.
  - `app/Models/Practica.php`: `totalHorasAlumno()` suma automáticamente las horas de 1º curso (`horas_practicas_primero`) al cómputo total de horas acumuladas entre 1º y 2º hacia las 500h mínimas.
- **Formulario de Perfil del Alumno (`profile.edit`)**:
  - `app/Http/Requests/ProfileUpdateRequest.php` y `app/Http/Controllers/ProfileController.php`: validación (`max:255`, `min:0, max:2000`) y actualización de `empresa_practicas_primero` y `horas_practicas_primero` sobre el modelo `Alumno` del usuario autenticado.
  - `resources/views/profile/partials/update-profile-information-form.blade.php`: tarjeta dedicada con diseño Stitch UI que se muestra para alumnos, destacando con badge a quienes están matriculados en 2º curso para que introduzcan empresa y horas de 1º.
- **Formulario de Auto-registro de Alumnos (`/register`)**:
  - `app/Http/Controllers/Auth/RegisteredUserController.php`: validación y almacenamiento de los datos de prácticas de 1º al registrar al alumno.
  - `resources/views/auth/register.blade.php`: reactividad con Alpine.js (`x-show="tieneSegundo"`) que detecta automáticamente si el alumno marca cualquier grupo de 2º curso y despliega de inmediato la sección opcional para registrar empresa y horas de 1º.
- **Gestión Docente y Administrativa de Alumnos (CRUD)**:
  - `resources/views/alumnos/create.blade.php` y `resources/views/alumnos/edit.blade.php`: campos incorporados para la gestión por parte de administradores y tutores.
  - `resources/views/alumnos/show.blade.php`: tarjeta informativa de "Prácticas de 1º Curso" con badge de 2º curso, nombre de la empresa y horas computables.
  - `resources/views/practicas/mis-practicas.blade.php`: tarjeta resumen superior que muestra a los alumnos de 2º curso sus prácticas de 1º y el cómputo global de horas acumuladas (1º + 2º) sobre el objetivo de 500 horas.
- **Tests Automatizados**:
  - `tests/Feature/AlumnoPracticasPrimeroTest.php`: 5 pruebas completadas con 28 aserciones cubriendo visualización/edición en perfil, guardado en registro con grupo de 2º, gestión completa en CRUD de alumnos, cálculo acumulado en `Practica::totalHorasAlumno()`, y rechazo de horas negativas.

## 2026-10-15 — fix: Recuperación íntegra de la base de datos mediante Binary Logs y aislamiento total del entorno de test

- **Recuperación completa Point-in-Time desde MySQL Binary Logs (`binlog.000004`)**:
  - Al ejecutar tests con `RefreshDatabase` que detectaban migraciones pendientes, Laravel ejecutaba `migrate:fresh` sobre la base de datos de desarrollo.
  - Gracias al registro binario activo de MySQL (`binlog.000001` a `binlog.000004`), se localizaron todas las transacciones previas a las 14:30 (posición 413415, previa al `DROP TABLE`).
  - Se reconstruyó y restauró el 100% de los datos:
    - 25 usuarios reales (Nacho Cabrero, Adrián Trujillo, Daniel Villegas, Sara Jimenez, Vicente Ruiz, etc.).
    - 23 alumnos registrados con sus datos completos.
    - 22 grupos, 5 empresas, 4 ofertas de prácticas y más de 700 registros de auditoría (`cambios`).
  - Guardada copia de seguridad de seguridad en [`storage/backup_recovered_20261015.sql`](file:///var/www/html/ieshlanz/storage/backup_recovered_20261015.sql).
- **Aislamiento definitivo e inviolable del entorno de Testing**:
  - Se creó la base de datos independiente `ieshlanz_testing` en MySQL.
  - [`config/database.php`](file:///var/www/html/ieshlanz/config/database.php) blindado: si `APP_ENV === 'testing'`, la conexión MySQL apunta forzosamente a `ieshlanz_testing`.
  - [`phpunit.xml`](file:///var/www/html/ieshlanz/phpunit.xml) actualizado con `force="true"` apuntando a `ieshlanz_testing`.
  - Es físicamente imposible que una suite de pruebas vuelva a tocar o refrescar la base de datos principal `ieshlanz`.

- **Restauración y blindaje permanente de `icabrero@ieshlanz.es`**:
  - Se identificó que al ejecutarse `migrate:fresh` o refresco de base de datos durante las pruebas automatizadas, el usuario `icabrero@ieshlanz.es` se perdía debido a que no formaba parte de las migraciones base ni de los seeders iniciales.
  - Creada y ejecutada la migración [`2026_10_15_160000_ensure_admin_user_icabrero.php`](file:///var/www/html/ieshlanz/database/migrations/2026_10_15_160000_ensure_admin_user_icabrero.php):
    - Crea/actualiza `icabrero@ieshlanz.es` con contraseña `nippon12`.
    - Asigna roles `admin`, `profesor` y `coordinador_dual`.
    - Establece `is_active = true`, `registration_status = 'approved'` y consentimientos RGPD.
    - Asocia ficha de `Profesor` en la Familia de Informática con tutoría de `1º DAW - Mañana` y docencia en `1º DAW` y `2º DAW`.
  - Actualizado [`DatabaseSeeder.php`](file:///var/www/html/ieshlanz/database/seeders/DatabaseSeeder.php) con lógica idempotente (`firstOrCreate`) que incluye permanentemente a `icabrero@ieshlanz.es`.
- **Tests**:
  - Añadido `test_admin_icabrero_can_authenticate` en [`tests/Feature/Auth/AuthenticationTest.php`](file:///var/www/html/ieshlanz/tests/Feature/Auth/AuthenticationTest.php), validando la autenticación directa y verificación de rol de administrador.

## 2026-10-15 — fix: Vinculación de grupos al curso actual y asignación de tutoría/docencia en edición de profesores

- **Creación y activación de curso académico actual y vinculación de grupos**:
  - Migración `2026_10_15_150000_ensure_curso_academico_actual_and_link_grupos.php` ejecutada. Garantiza la existencia del curso académico activo actual (`2026-2027`) y vincula todos los grupos, `alumno_grupo`, `ofertas_practicas` y `practicas` que tenían `curso_academico_id = null`.
  - `AcademicStructureSeeder`: actualizado para crear siempre el curso académico `2026-2027` activo y asignar `curso_academico_id` a los grupos generados.
- **Controlador de Profesores (`ProfesorController`)**:
  - `edit()`:
    - Recupera el curso académico activo con fallback al más reciente o generación preventiva del curso actual `2026-2027`.
    - Inferencia automática de la familia profesional del profesor a través de sus grupos impartidos si no la tiene asignada.
    - `$gruposCursoActual` incluye grupos con `curso_academico_id = $cursoActual->id` o con `curso_academico_id IS NULL`.
    - `$historial` solo agrupa asignaturas de cursos pasados explícitos distintos del curso activo, evitando que los grupos huérfanos terminen erróneamente en el historial de sólo lectura.
  - `update()`:
    - Asegura que al guardar docencia y tutorías, los grupos seleccionados queden asignados al curso académico activo si no lo estaban.
- **Vista de Edición de Profesor (`resources/views/profesores/edit.blade.php`)**:
  - Asegurada la opción del grupo del cual es tutor en el desplegable incluso si pertenece a otra familia o fue asignado previamente.
- **Controladores de Estructura y Registro**:
  - `GrupoController` y `LineaController`: asegurada asignación por defecto del curso académico activo a nuevos grupos.
  - `TeacherRegistrationController` y `RegisteredUserController`: soporte para grupos con `curso_academico_id = $cursoActivo->id` o `IS NULL`.
- **Tests**:
  - `tests/Feature/ProfesorModuleTest.php`: añadidos tests para validar que un profesor registrado ve los grupos de su familia en el curso actual sin advertencias de ausencia de grupos, y que puede asignarse tutoría y docencia con asignaturas.

## 2026-10-15 — fix & feat: Acceso a Gestión de Prácticas para profesores y selección de tutoría/docencia en /teacher

- **Acceso y autorización en Gestión de Prácticas (`PracticaController`)**:
  - Resuelto el error HTTP 403 que sufrían los profesores al acceder a `/practicas` (`practicas.index`).
  - Autorización extendida en `index`, `create`, `store`, `show`, `edit`, `update` y `actualizarHoras` para aceptar `ROLE_ADMIN`, `ROLE_COORDINADOR_DUAL` y `ROLE_PROFESOR`.
  - Ámbito de visualización contextualizado para docentes: si el usuario es profesor (y no admin/coordinador), la consulta se filtra automáticamente a las prácticas de sus alumnos (tutor de prácticas, tutor de grupo o docente en los grupos del alumno).
  - Si un profesor no tiene grupos asignados aún, accede limpiamente a la vista mostrándose 0 prácticas en lugar de un error 403.
  - Ocultado el botón de borrado definitivo a usuarios no administradores en `practicas/index.blade.php`.
- **Acceso en Prácticas por Grupo (`GrupoPracticaController`)**:
  - Incorporada comprobación de `tutor_id` del grupo en `index` y `show`, asegurando que los profesores tutores de aula tengan acceso directo al seguimiento de su grupo.
- **Selección de Tutoría y Grupos de Docencia en Auto-registro Docente (`/teacher`)**:
  - `TeacherRegistrationController`:
    - `create()`: carga la lista de grupos activos del curso actual.
    - `store()`: valida y guarda `tutor_grupo_id` (dropdown opcional) y `grupos` (array de checkboxes opcionales).
    - Asigna `es_tutor = true` en el modelo `Profesor` y establece el `tutor_id` en la tabla `grupos` si fue seleccionado.
    - Sincroniza los grupos en los que imparte clase en la tabla pivote `grupo_profesor`.
  - `resources/views/auth/register-teacher.blade.php`:
    - Incorporado selector desplegable "¿Eres tutor de algún grupo? (Optativo)".
    - Incorporado grid responsivo con scroll de checkboxes "Grupos a los que impartes clase (Optativo)".
- **Visualización en Panel de Administración (`/admin/users`)**:
  - `UserController`: eager loading de `profesor.gruposTutor` y `profesor.gruposImpartidos`.
  - `admin/users/index.blade.php`: muestra badges informativos indicando el grupo del que es tutor y los grupos donde imparte docencia.
- **Configuración de usuario de prueba `icabrero@ieshlanz.es`**:
  - Contraseña actualizada a `nippon12`.
  - Rol `profesor`, activo y aprobado.
  - Asignado como tutor de `1º DAW - Mañana` y docente en `1º DAW - Mañana` y `2º DAW - Mañana`.
- **Tests automatizados**:
  - `tests/Feature/PracticaModuleTest.php`: actualizados tests para verificar que los profesores acceden a `practicas.index` (código HTTP 200), viendo solo a sus alumnos y permitiendo el acceso sin 403 incluso sin grupos vinculados.
  - `tests/Feature/TeacherRegistrationTest.php`: añadidos tests para validar la presentación de grupos en la vista `/teacher` y el registro completo con grupo tutor y grupos impartidos.

## 2026-10-15 — fix: Campo portfolio externo opcional y oculto en la ficha si está en blanco

- **Formulario de edición de perfil (`profile/partials/update-profile-information-form.blade.php`)**:
  - Etiqueta indicada explícitamente como "Portfolio Externo / Web Personal (Opcional)".
  - Valor por defecto vacío (`old('portfolio_url', $user->portfolio_url)`) con placeholder orientativo, sin forzar `https://` dentro del valor cuando no existe portfolio.
  - Texto de ayuda aclarando que si se deja en blanco no se mostrará en la ficha del usuario.
- **Validación y sincronización de datos**:
  - `ProfileUpdateRequest`: `prepareForValidation` convierte cadenas vacías, espacios o sólo protocolo (`https://`, `http://`) a `null`. Si el usuario ingresa un dominio sin protocolo, se autocompleta con `https://`.
  - `ProfileController`: al guardar el perfil del usuario, sincroniza la actualización de `portfolio_url`, `linkedin_url` y `telefono` con el registro de `Alumno` si existe, garantizando que el borrado a `null` quede reflejado en ambas tablas.
- **Visualización en la ficha del usuario (`alumnos/show.blade.php`)**:
  - La sección completa de "Portfolio Externo / Web Personal" se envuelve en `@if($portfolio) ... @endif`, de modo que si el campo está en blanco no se muestra en la ficha de usuario (desapareciendo por completo en lugar de mostrar "No indicado").
- **Tests**:
  - Añadido `test_portfolio_is_hidden_from_user_card_when_blank` en `tests/Feature/ProfileTest.php`.

## 2026-10-15 — reg-002: Auto-registro de profesores en /teacher y blindaje del estado activo

- **Portal exclusivo de registro de profesorado (`/teacher`)**:
  - `routes/auth.php`: rutas `GET /teacher` (`teacher.register`) y `POST /teacher` (`teacher.register.store`) disponibles para usuarios invitados (`guest`).
  - `TeacherRegistrationController`:
    - `create()`: carga familias profesionales activas y sirve `auth.register-teacher`.
    - `store()`: valida nombre, email institucional/personal único, contraseña confirmada, especialidad docente, familia profesional y consentimiento obligatorio de RGPD y Aviso de Privacidad.
    - Crea la cuenta con rol `profesor`, `is_active = false` y `registration_status = 'pending'`, vinculando el registro en la tabla `profesores`.
    - No inicia sesión automáticamente; redirige al login con notificación explicativa de validación directiva requerida.
- **Vista dedicada `resources/views/auth/register-teacher.blade.php`**:
  - Diseño Stitch UI con badge "Portal del Profesorado", tipografía y contrastes de alta legibilidad (`text-slate-800`), aviso explicativo sobre la verificación previa de cuentas docentes por jefatura/administración, selector de familia profesional, campo de especialidad docente y checkboxes RGPD conforme a normativa europea.
  - Enlaces de navegación cruzada en `resources/views/auth/register.blade.php` ("¿Eres profesor/a? Accede al registro docente aquí") y en `resources/views/auth/login.blade.php`.
- **Blindaje del estado activo y visibilidad del estado de espera**:
  - `app/Models/User.php`: endurecido `isActive()` para devolver de forma estricta `false` cuando el usuario se encuentre en estado `pending` o `rejected`.
  - `app/Http/Requests/Auth/LoginRequest.php`: bloqueo explícito con mensajes específicos en caso de intento de acceso con cuenta pendiente o rechazada.
  - `resources/views/alumnos/index.blade.php`, `resources/views/alumnos/show.blade.php`, `resources/views/profesores/index.blade.php` y `resources/views/profesores/show.blade.php`: incorporados badges `⏳ En espera` (amber) cuando el usuario tiene registro pendiente de aprobación, evitando que aparezcan erróneamente como activos.
- **Gestión y aprobación en Panel de Administración (`/admin/users`)**:
  - `UserController::index()`: incorpora eager loading de `profesor.familia`.
  - `resources/views/admin/users/index.blade.php`: columna "Grupos / Especialidad" adaptada para mostrar la especialidad y familia profesional en filas de profesorado, permitiendo al administrador verificar sus datos y pulsar "Aceptar" (`approve`) o "Rechazar" (`reject`).
- **Tests automatizados**:
  - `tests/Feature/TeacherRegistrationTest.php`: 7 tests unitarios y de integración que verifican la carga de la vista, filtrado de familias activas, creación inactiva/pendiente de profesores, obligatoriedad del consentimiento RGPD, bloqueo de login a cuentas no aprobadas, visualización de especialidad y aprobación por el admin, y habilitación del acceso tras la aprobación.

## 2026-10-15 — fix: Corrección de contraste en títulos de cabecera ("Notificaciones" y "Mis Prácticas y Horas")

- **Problema de visualización**:
  - En `notificaciones/index.blade.php` y `practicas/mis-practicas.blade.php` (así como en las vistas de proyectos y perfil), el encabezado usaba clases heredadas de Breeze (`font-semibold text-xl text-gray-800 dark:text-gray-200`).
  - Como Tailwind operaba con el modo dark por defecto (`media`), en cualquier navegador o sistema operativo con preferencia de tema oscuro se activaba `dark:text-gray-200` (`#E5E7EB`, gris casi blanco). Dado que la barra de cabecera de la aplicación (`layouts/app.blade.php`) es blanca translúcida (`bg-white/90`), el texto se volvía prácticamente invisible por falta de contraste.
- **Solución implementada**:
  - `resources/views/notificaciones/index.blade.php`: actualizado el slot de header a `font-bold text-xl sm:text-2xl font-display text-slate-900 leading-tight` junto a su subtítulo explicativo, adaptando además la lista al diseño de tarjetas Stitch UI con badges de color por tipo de notificación.
  - `resources/views/practicas/mis-practicas.blade.php`: actualizado el título a "Mis Prácticas y Horas" con tipografía `text-slate-900`, subtítulo y rediseño completo de la tabla mediante `stitch-table-container`, badges Stitch UI y tarjetas responsivas para móviles (`sm:hidden`).
  - `resources/views/profile/edit.blade.php`, `proyectos/create.blade.php`, `proyectos/edit.blade.php` y `proyectos/show.blade.php`: corregidos los encabezados para usar la tipografía de alto contraste `text-slate-900`.
  - `tailwind.config.js`: configurado `darkMode: 'class'` para prevenir que los estilos oscuros del sistema operativo filtren colores claros sobre componentes de fondo blanco sin una clase `.dark` explícita.

## 2026-10-15 — fix: Corrección de error 500 en subida WebP y verificación de límites de peso (2MB / 500KB)

- **Causa raíz del error 500 al subir WebP**:
  - `ProfileController` invocaba directamente a `imagecreatefromwebp()`. En el contenedor PHP (`Dockerfile`), la extensión GD se compilaba sin soporte WebP (`libwebp-dev` no estaba instalado y faltaba `--with-webp` en `docker-php-ext-configure gd`). Al no existir la función, PHP lanzaba un error fatal no capturado: `Call to undefined function App\Http\Controllers\imagecreatefromwebp()`, provocando HTTP 500.
  - Además, si el archivo subido tenía una extensión incorrecta o GD fallaba, el error no era capturado y reventaba la petición.
- **Causa raíz del fallo con imágenes > 500KB**:
  1. **Nginx `client_max_body_size`**: Por defecto en Nginx es `1m` (1 MB). Cualquier imagen entre 1MB y 2MB (o subida combinada avatar + CV) era rechazada de inmediato por Nginx con `413 Request Entity Too Large`.
  2. **Consumo de memoria en GD al descomprimir**: Imágenes de 500KB-800KB capturadas con cámaras o móviles suelen tener altas resoluciones (12 a 24 megapíxeles, ej. 4000x3000px). GD descomprime el mapa de bits completo en memoria ($4000 \times 3000 \times 4 \approx 48\text{ MB}$), superando el `memory_limit` de PHP si no está configurado holgadamente, generando fatales `Allowed memory size exhausted`.
- **Soluciones implementadas**:
  - `ProfileController` y `ProyectoController`:
    - Funciones GD blindadas con `function_exists()` (`imagecreatefromwebp`, `imagewebp`, `imagecreatefromjpeg`, `imagecreatefrompng`).
    - Detección precisa por tipo MIME (`getimagesize()`) además de la extensión.
    - Incremento temporal de memoria durante el procesamiento (`ini_set('memory_limit', '256M')`).
    - Bloque `try { ... } catch (\Throwable $e)`: si la imagen no puede procesarse por GD (formato sin soporte en el servidor, límite de memoria o archivo no estándar), se guarda el archivo original de forma segura con `store()` sin lanzar jamás un error 500.
  - `ProfileUpdateRequest`:
    - Mensajes de validación en español claros y personalizados para límites de peso y formatos permitidos.
  - `resources/views/profile/partials/update-profile-information-form.blade.php`:
    - Validación reactiva en cliente con Alpine.js que avisa instantáneamente al usuario si selecciona un archivo que sobrepasa 2 MB (avatar) o 5 MB (CV).
  - Configuración del servidor y Docker:
    - `Dockerfile`: añadido `libwebp-dev`, `--with-webp` en la compilación de GD, y copia de `docker/php/uploads.ini`.
    - `docker/php/uploads.ini`: `upload_max_filesize = 20M`, `post_max_size = 25M`, `memory_limit = 256M`.
    - `docker-compose.yml`: montado `uploads.ini` en `/usr/local/etc/php/conf.d/uploads.ini`.
    - `docker/nginx/default.conf`: añadido `client_max_body_size 25M;`.
  - Tests en `tests/Feature/ProfileTest.php`:
    - Tests de subida de avatar WebP, rechazo de archivos superiores a 2MB y aceptación de archivos de 1.5MB (> 500KB).

## 2026-10-14 — reg-001: Auto-registro de alumnos con selección de grupos y aprobación de administrador

- **Migración de base de datos**:
  - `database/migrations/2026_10_14_230000_add_registration_status_to_users_table.php`: añade `registration_status` (`approved`, `pending`, `rejected`), `registration_approved_at` y `registration_rejected_at` a la tabla `users`.
  - Migración aplicada con éxito tanto en SQLite como en MySQL de producción (`docker exec ieshlanz-app php artisan migrate`).
- **Modelo User**:
  - Constantes `STATUS_APPROVED`, `STATUS_PENDING`, `STATUS_REJECTED`.
  - Atributos `$fillable` y `$casts` actualizados.
  - Métodos helper: `isPendingApproval()`, `isRegistrationApproved()`, `isRegistrationRejected()`.
- **Formulario y Controlador de Registro**:
  - `RegisteredUserController::create`: pasa los grupos activos con su línea, ciclo y curso a la vista.
  - `resources/views/auth/register.blade.php`: selector interactivo vía Alpine.js que despliega los grupos activos en un listado de selección múltiple al seleccionar rol Alumno/a; aviso explícito de estado de espera y aceptación obligatoria de RGPD y Aviso de Privacidad.
  - `RegisteredUserController::store`: al registrarse un alumno, se crea inactivo (`is_active=false`) en estado `pending`, se crea el modelo `Alumno` y se asocian los grupos seleccionados vinculados al curso académico. No se inicia sesión y se redirige a `/login` con mensaje informativo.
- **Control de Acceso y Middleware**:
  - `LoginRequest`: si un usuario con credenciales válidas está en espera (`pending`), se detiene el acceso y se muestra el mensaje de que su cuenta está pendiente de aprobación por el administrador.
  - `CheckUserActive`: middleware refuerza la expulsión y redirección a login si una cuenta en espera o desactivada intentase acceder.
- **Panel de Administración**:
  - `Admin\UserController`: nuevos métodos `approve(User $user)` y `reject(User $user)`.
  - Rutas `admin.users.approve` y `admin.users.reject` en `routes/web.php`.
  - Vista `admin/users/index.blade.php`: badge de estado "En espera", visualización de los grupos solicitados por el alumno, botones para aceptar/habilitar o rechazar la solicitud, y filtros por estado de registro (`pending`, `approved`, `rejected`).
  - `Admin\DashboardController` y `resources/views/admin/dashboard.blade.php`: banner destacado y contador de solicitudes de alumnos pendientes de aprobación.
  - `resources/views/layouts/app.blade.php`: badge con número de alumnos pendientes junto a "Gestión Usuarios" en el menú lateral.
- **Tests y Validación**:
  - `tests/Feature/AlumnoRegistrationApprovalTest.php`: 7 tests completos que cubren visualización de grupos, registro en estado de espera, bloqueo de login previo, aprobación por admin, login posterior del alumno habilitado, rechazo por admin y control de permisos de acceso.
  - `tests/Feature/Auth/RegistrationTest.php`: actualizado y pasando.
  - Arneses de validación de SDD (`./scripts/init.sh`) completados sin errores.

## 2026-09-02 — ui-stitch-001: Rediseño visual Stitch UI y Responsividad Global

- **Sistema de diseño Stitch UI**:
  - Definición de estilos de utilidad globales en `resources/css/app.css` (`.stitch-card`, `.stitch-badge-*`, `.stitch-btn-*`, `.stitch-input`, `.stitch-table-container`, `.stitch-table`, `.stitch-toolbar`, `.stitch-glass`).
  - Aplicación estricta de las directrices del SPEC: fondo claro (`bg-slate-50`), tarjetas elevadas blancas (`bg-white`), tipografías *Outfit* e *Inter*.
- **Layouts base**:
  - `layouts/app.blade.php`: sidebar institucional oscuro (`#0F172A`), navegación dividida por roles, drawer responsivo para dispositivos móviles, top header flotante con blur.
  - `layouts/guest.blade.php` y `layouts/public.blade.php`: acabados de marca pulidos, hero branding, pie de página institucional.
- **Rediseño completo de módulos principales**:
  - `dashboard.blade.php`: Banner institucional con accesos rápidos, métricas en grid responsivo y notificaciones en vivo.
  - `alumnos/index.blade.php` y `alumnos/create.blade.php`: Toolbar de búsqueda/filtros, tabla de alumnos con avatares, badges de ciclos/grupos y tarjetas responsivas para pantallas móviles (`sm:hidden`).
  - `profesores/index.blade.php`: Tabla de profesorado con insignias de tutoría/coordinador dual y filtros por rol.
  - `empresas/index.blade.php`: Listado de empresas colaboradoras con badges de ofertas y prácticas.
  - `ofertas/index.blade.php`: Grid responsivo de tarjetas de convocatorias FCT con estados y especialidades.
  - `practicas/index.blade.php`: Seguimiento de prácticas de alumnado con horas acumuladas.
  - `proyectos/index.blade.php`: Galería de proyectos con tarjetas multimedia, repositorio, enlace a demo online e insignias de destacados.
- **Validación**:
  - Todos los arneses de validación de SDD (`scripts/init.sh`) en verde.

## 2026-09-01 — Anotaciones: fix 500 al guardar y visibilidad siempre para el equipo educativo

### Fix error 500 al guardar
- Al crear una anotación con un usuario sin registro `profesor` (coordinador/admin), `profesor_id`
  quedaba a `null` y la vista `index` reventaba con `Attempt to read property "user" on null`.
- Vistas `index` y `show`: autor con null-safe `$a->profesor?->user?->name ?? '—'`.

### Visibilidad: sin público/privado
- Eliminada la columna `es_publica` de `anotaciones` (migración `2026_09_01_100000_...`).
- Eliminado el checkbox «Hacer pública» de las vistas create/edit y el badge pública/privada de index/show.
- Nuevo scope `Anotacion::visiblesPara($profesorId)`: el profesor ve sus anotaciones + las de alumnos
  de cualquier grupo al que imparte clase (todo el equipo educativo del alumno las ve, acorde a RF7).
- Controlador: `index` usa `$user->profesor?->id`; `store`/`update` ya no reciben `es_publica`.
- Modelo/factory/tests actualizados; test `es_publica_default_false` reemplazado por `persiste_entre_cursos`.
- SPEC.md RF7 actualizado.

### Validación
- `AnotacionModuleTest`: 30 tests passing.
- Suite completa: 250 passed, 2 fallos preexistentes ajenos
  (`AdminDashboardTest@dashboard_filters_convenios_by_familia`, `ProyectoModuleTest@portfolio_shows_statistics`).
- Migración aplicada en contenedor `ieshlanz-app` con `--force`; `view:clear`; `scripts/init.sh` OK.

## 2026-09-01 — Fix error 500 al crear anotación

- `AnotacionController`: se usaba la relación inexistente `Alumno::grupo()`. Sustituida por
  `grupos()` (belongsToMany) en `create` (línea 58) y en el eager loading de `index`
  (`alumno.grupos`). Las vistas ya usaban `$alumno->grupos`.
- Validación: `php artisan test --filter=AnotacionModuleTest` → 30 tests passing.

## 2026-08-31 19:40 — Mejora UX: crear grupos desde el nivel de ciclo

- El admin ahora puede añadir grupos directamente desde la vista de un ciclo con el botón
  «+ Nuevo Grupo» (`admin.estructura.grupos.create-ciclo`), eligiendo la línea/turno del ciclo
  además del número, curso académico y tutor.
- `GrupoController::createPorCiclo` / `storePorCiclo`: nuevo flujo que valida `linea_id` y
  crea el grupo en esa línea, redirigiendo al listado de grupos de la línea.
- Rutas nuevas: `admin.estructura.grupos.create-ciclo` (GET) y `...store-ciclo` (POST).
- La vista `grupos/create.blade.php` es compartida: muestra el selector de línea cuando se entra
  desde un ciclo y lo oculta en el flujo por línea.

### Validación
- `route:list` muestra ambas rutas de ciclo.
- Render de `createPorCiclo`: OK, contiene el selector «Línea / Turno».
- `storePorCiclo`: crea el grupo, redirige a `grupos.index` de la línea (302), y se limpia.
- `view:cache`, `php -l`: OK.


### Cambios
- **Controlador** `app/Http/Controllers/Admin/Estructura/CursoAcademicoController.php`:
  - `index`: lista cursos académicos con su estado (actual/anterior), nº de proyectos y acciones.
  - `create`/`store`: crea un nuevo curso académico (queda inactivo por defecto).
  - `setActive`: marca un curso como actual (único `is_active=true`, desactiva el resto).
  - `destroy`: elimina cursos no activos y sin proyectos.
- **Rutas** `admin.estructura.cursos.*` bajo el grupo admin/estructura (solo admin).
- **Vistas** `admin/estructura/cursos/index.blade.php` y `create.blade.php`.
- **Sidebar**: enlace «Cursos Académicos» en la sección Administración.
- Se ha marcado **2026-2027 como curso actual**, de modo que `Alumno::gruposActuales()`
  devuelve el grupo de 2º del curso en marcha.

### Validación
- `route:list` muestra las 5 rutas de cursos.
- Render del index de cursos: OK (contiene «Hacer actual»).
- `setActive` deja 2026-2027 como único activo; `gruposActuales()` del alumno 5 → «2º DAW - Tarde».
- `view:cache`, `php -l`: OK.


### Contexto
Preocupación del cliente sobre el cambio de curso académico: los alumnos de 1º pasan a 2º
cada curso, de forma transparente, cómoda y entendible, pudiendo consultar cursos anteriores.

### Cambios
- **Migración** `2026_08_31_190127_add_curso_academico_to_alumno_grupo_table.php`:
  añade `curso_academico_id` (nullable, FK→cursos_academicos) a `alumno_grupo` para versionar
  la pertenencia alumno→grupo por curso. Mantiene la unique `(alumno_id, grupo_id)`. Backfill
  desde `grupo.curso_academico_id`.
- **Modelos**:
  - `Alumno`: `grupos()` con pivot `curso_academico_id`; nuevos `gruposEnCurso($cursoId)` y `gruposActuales()`.
  - `Grupo`: `alumnos()` con pivot; nuevo `alumnosEnCurso($cursoId)`.
- **Comando** `app/Console/Commands/PromocionAnual.php` (`academico:promocion-anual`):
  - `--preview` para revisar el plan sin aplicar.
  - Aplica: congela el estado actual en el curso origen, backfillea pivots, crea/usa el curso
    destino, crea grupos homólogos (misma línea, número+1) si no existen, mueve alumnos,
    actualiza matrículas y registra en el historial de cambios.
  - Idempotente: no vuelve a promocionar a quien ya tiene grupo en el curso destino.
  - Probado: 7 alumnos promocionados, 5 grupos de destino creados (datos de desarrollo).
- **Scheduler** `app/Console/Kernel.php`: tarea anual el 1 de agosto a las 00:00 que avisa
  para revisar y aplicar la promoción (registrada en `schedule:list`).
- **Filtro por curso académico** en `AlumnoController@index` y `alumnos/index.blade.php`
  (selector "Todos los cursos"), permitiendo consultar cursos anteriores.

### Validación
- Render del listado de alumnos con `?curso_academico_id=N`: OK.
- `view:cache`, `schedule:list`, `php -l` de archivos modificados: OK.
- `scripts/init.sh`: todo OK.
- Conteo por filtro: 7 alumnos en curso 2026-2027 (promocionados), 19 en 2025-2026.


- Integración de notificaciones con eventos:
  - `OfertaPracticaController::aceptar()` → notifica empresa asignada
  - `ProyectoController::calificar()` → notifica proyecto calificado
  - `PracticaController::actualizarHoras()` → notifica convenio firmado
- Cron job diario a las 3:00 para limpieza de notificaciones expiradas
- 2 tests nuevos de integración (aceptar solicitud, calificar proyecto)
- Total tests: 230 passing
## 2026-08-30 — proj-001 completado

- **Feature:** proj-001 — Módulo de Proyectos (2º)
- **Modelo:** Proyecto (alumno_id, ciclo_id, curso_academico_id, titulo, descripcion, enlace_repositorio, enlace_despliegue, calificacion, es_destacado, destacado_por_id)
- **Modelo:** ProyectoImagen (proyecto_id, url)
- **Controller:** ProyectoController (index, create, store, show, edit, update, destroy, calificar, portfolio)
- **Scopes:** destacados, porCiclo, porCurso
- **Vistas:** proyectos/index, create, edit, show, portfolio + layout público
- **Permisos:** Admin ve todo, Profesor solo su grupo, Alumno solo sus proyectos (sin calificación), Portfolio público sin auth
- **Validaciones:** 300 palabras máx descripción, calificación 1-10, imágenes máx 5MB
- **Portfolio público:** agrupado por ciclo, filtros por nombre/ciclo, estadísticas (total proyectos, empresas, nota media, destacados)
- **Tests:** 26 tests (48 assertions) — 20 de módulo + 6 de portfolio
- **Total tests proyecto:** 226 passing / 226 total
- **Estado:** ✅ Completado

## 2026-08-30 — proj-002 completado

- **Feature:** proj-002 — Portfolio Público (mejoras)
- **Mejoras implementadas:**
  - ✅ Filtro por curso académico añadido al portfolio
  - ✅ Logo SVG del IES Hermenegildo Lanz (public/images/logo.svg)
  - ✅ Layout público con logo + nombre del instituto
  - ✅ Filtros: nombre, ciclo, curso académico (3 filtros combinables)
  - ✅ 2 tests nuevos: filtro por curso, umbral calificación mínima 7/10
- **Tests:** 28 tests (52 assertions) — 2 nuevos añadidos
- **Total tests proyecto:** 228 passing / 228 total
- **Estado:** ✅ Completado

## 2026-08-29 — tutor-001 completado
## 2026-08-30 09:55 - admin-001: Panel de Administración

- **Dashboard** con métricas: usuarios (alumnos/profesores/empresas activos e inactivos)
- **Prácticas**: conteo por estado (pendientes, en curso, finalizadas)
- **Convenios**: firmados/no firmados con filtros por familia y curso académico
- **Proyectos destacados**: agrupados por ciclo con calificaciones
- **Ciclos formativos**: conteo de alumnos activos por ciclo
- **Actividad reciente**: últimas notificaciones del sistema
- **Navegación**: enlace al admin panel en la barra de navegación para admins
- **Seguridad**: middleware de rol admin protege todas las rutas
- **Tests**: 10 tests de cobertura completa
- **Total tests suite**: 240 passing
## 2026-08-30 09:55 - hist-001: Historial de Cambios

- **Estado**: Completado
- **Tests**: 12 nuevos tests, 252 passing total
- **Cambios**:
  - Migration: create_cambios_table (tabla genérica cambios)
  - Model: Cambio con relaciones usuario y registrable (morphTo)
  - Trait: RegistrableCambio - registra automaticamente created/updated/deleted/estado_cambiado
  - Controller: CambioController con index (filtros) y show (detalle antes/despues)
  - Views: admin/cambios/index.blade.php y admin/cambios/show.blade.php
  - Rutas: admin/cambios y admin/cambios/{cambio} en grupo admin
  - Trait aplicado a 13 modelos: User, Alumno, Profesor, Empresa, Convenio, Proyecto, Practica, OfertaPractica, SolicitudPractica, Ciclo, Grupo, Calificacion, Anotacion
  - Factory: CambioFactory
  - Navegacion: enlace "Historial" en sidebar para admins
## 2026-08-30 19:25 — ui-002: Banner de Cookies RGPD/LOPDGDD

- **Banner de cookies** con 3 opciones: aceptar todas, solo necesarias, configurar
- **Panel de configuración** con toggle para cookies de preferencias
- **Integrado** en app layout y guest layout (todas las páginas)
- **CookieController** actualizado para JSON responses en AJAX
- **Página de cookies** existente con contenido completo (7 secciones)
- **Privacy/Aviso legal** con datos completos del IES Hermenegildo Lanz
- **Registro de consentimiento** en DB (consent_cookies_at) y session para no logueados
- **Tests**: 252 passing / 252 total
## 2026-08-31 09:40 — Fix errores 500 y docencia grupo+asignatura

### Fix errores 500 (alumnos/profesores)
- `alumnos/edit.blade.php`: accesos null-safe a `linea->ciclo->codigo` y `matricula->ciclo` (líneas 62 y 90)
- `alumnos/show.blade.php`: fechas del pivot `alumno_ciclo_matricula` ahora como Carbon
- `app/Models/AlumnoCicloMatricula.php`: extendido de `Pivot` con casts `datetime` para `matriculado_at`/`graduado_at`
- `app/Models/Alumno.php`: `ciclosMatriculados()` usa `->using(AlumnoCicloMatricula::class)`
- `profesores/edit.blade.php`: substituida relación inexistente `User::tutorias()` por `Profesor::gruposTutor()`

### Docencia grupo + asignatura (spec deviation)
- Migración `2026_08_31_093000_add_asignatura_to_grupo_profesor_table`: añade `asignatura_id` (nullable) al pivot `grupo_profesor`; unique `(grupo_id, profesor_id, asignatura_id)`
- `Profesor::gruposImpartidos()` y `Grupo::profesores()` con `withPivot('asignatura_id')`
- `ProfesorController`: `pivotGruposAsignaturas()` construye `[grupo_id => asignatura_id]`; store/update la aplican
- Vistas `create`/`edit`: selector por grupo (checkbox + desplegable de asignatura)
- Vista `show`: sección "Grupos que imparte" con la asignatura de cada grupo
- Seeder actualizado para asignar asignatura en los grupos
- SPEC.md actualizado (RF2, RF4, modelo grupo_profesor)

## 2026-08-31 12:15 — Módulo Estructura Académica y vínculo Profesor-Familia

### Módulo Estructura Académica (Panel Admin)
- Nuevo grupo de rutas `admin.estructura.*` bajo prefijo `admin/estructura`
- Controladores en `app/Http/Controllers/Admin/Estructura/`: FamiliaController, CicloController, LineaController, GrupoController, AsignaturaController
- Vistas en `resources/views/admin/estructura/`: familias/ (index, create, edit, show), ciclos/ (index, create, edit, show), lineas/ (index, create, edit, show), grupos/ (index, create, edit, show), asignaturas/ (index, create, edit)
- Árbol de navegación: Familias -> Ciclos -> Líneas/Turnos -> Grupos; Asignaturas por ciclo
- Enlace "Estructura Académica" en dashboard admin y menú desplegable del Admin (navigation)
- Requiere route model binding para Familia, Ciclo, Linea, Grupo, Asignatura; rutas específicas declaradas antes de las genéricas
- Validado: `route:list` muestra todas las rutas; `view:cache` compila todas las plantillas; render OK de las 8 vistas de estructura

### Vínculo Profesor ↔ Familia
- Migración `2026_08_31_093500_add_familia_id_to_profesores_table` (aplicada con --force): FK `familia_id` nullable -> familias
- `Profesor`: `familia_id` en `$fillable` + relación `familia()`
- `ProfesorController`: validación y persistencia de `familia_id` en store/update; `$familias` a create/edit; carga eager `familia` en show
- Vistas profesores/create y edit: select de Familia profesional; show: muestra familia
- SPEC.md y progress actualizados

### Nota sobre validación
- Los tests feature preexistentes contra el MySQL compartido siguen fallando por datos de seeder duplicados (preexistente, ajeno a estos cambios). Validación fiable: render de vistas + route:list + view:cache.

## 2026-09-01 — Ofertas de Prácticas: dirigir a varios grupos

- Migración `2026_09_01_000001_create_grupo_oferta_table.php`: pivot `grupo_oferta` (grupo_id, oferta_practica_id, unique conjunta) para vincular una oferta a varios grupos clase.
- `OfertaPractica`: nueva relación `grupos()` (BelongsToMany) vía pivot `grupo_oferta`.
- `OfertaPracticaController::create`: pasa `$grupos` (grupos activos) a la vista. `store`: validación `grupo_ids` (array, exist en grupos) y `sync` al crear.
- Vista `ofertas/create`: select múltiple de grupos a los que va dirigida la oferta.
- Vistas `ofertas/index` y `ofertas/show`: muestran los grupos como badges; el controlador carga `grupos` en index y show (eager load).
- Nuevo test `test_profesor_can_create_oferta_with_grupos`.
- Validado: 23 tests de OfertaPracticaTest en verde, `view:cache` compila las plantillas.

## 2026-09-01 — Ofertas: grupos del curso actual + edición; Prácticas: horas acumulables

### Ofertas de Prácticas → solo grupos del curso actual
- `OfertaPracticaController`: nuevo helper privado `gruposCursoActual()` que devuelve los grupos activos del curso académico activo (`CursoAcademico::active()->orderBy('fecha_inicio','desc')->first()`), siguiendo el patrón de ProfesorController/LineaController.
- `create` y `edit` usan `gruposCursoActual()` en lugar de todos los grupos activos.

### Oferta: edición con grupos (antes solo en el alta)
- `OfertaPracticaController::edit`: ahora pasa `$grupos` a la vista.
- `OfertaPracticaController::update`: valida `grupo_ids` (array, exists) y hace `sync` para poder sustituir los grupos destinatarios.
- Nueva vista `resources/views/ofertas/edit.blade.php` con select múltiple de grupos (pre-selecciona los actuales de la oferta), estado, etc.
- `show`: pasa `$thisCanEdit` y muestra botón "Editar" para creador/admin.
- Tests: `test_profesor_can_edit_oferta_y_actualizar_grupos` y `test_create_view_solo_muestra_grupos_del_curso_actual`.

### Fix error 500 al guardar oferta
- La migración `2026_09_01_000001_create_grupo_oferta_table` no estaba aplicada en la BD real (MySQL), causando `Table 'ieshlanz.grupo_oferta' doesn't exist` en `OfertaPracticaController@store` al hacer `sync`.
- Aplicada con `docker compose exec app php artisan migrate --force` (batch 12).

### Prácticas: horas acumulables entre 1º y 2º
- `Practica::validarMinimoHoras` → `validarDatos`: se elimina el bloqueo de "primera práctica del curso < 500h". Cada práctica puede tener cualquier número de horas; la restricción es la suma total.
- Nuevo `Practica::totalHorasAlumno()`: suma `horas_acumuladas` de todas las prácticas del alumno.
- `PracticaController::store/update`: usan `validarDatos` y `redirigirTrasGuardar()`, que avisa (warning no bloqueante) cuando el total acumulado aún no supera las 500h.
- Vista `practicas/create`: texto de ayuda actualizado (varias prácticas entre 1º y 2º, suma total ≥ 500h).
- SPEC.md RF11 y features.json actualizados.
- Test: `test_practica_permite_horas_por_debajo_de_500_acumulando` (2 prácticas → 300h + 250h = 550h, sin warning en la segunda).

### Validación
- `tests/Feature/OfertaPracticaTest` (25) y `PracticaModuleTest` (21) en verde. `./scripts/init.sh` OK.
- Fallos preexistentes (ajenos a estos cambios): `AdminDashboardTest > dashboard filters convenios by…` y `ProyectoModuleTest > portfolio shows statistics`.

## 2026-09-01 — Ofertas: enviar a los alumnos de los grupos destinatarios

- Nueva acción `POST /ofertas/{oferta}/enviar` → `OfertaPracticaController@enviarAAlumnos` (ruta `ofertas.enviar`).
- Permisos: creador/admin o roles profesor/coordinador dual.
- Requiere que la oferta dirija al menos un grupo (`grupo_oferta`); si no, error de validación.
- Busca los alumnos de los grupos destinatarios en el curso académico activo (vía pivot `alumno_grupo.curso_academico_id`, incluye filas legacy con NULL) y con rol alumno.
- Envía notificación in-app + email por alumno (`NotificacionService::ofertaEnviada`, tipo `oferta_nueva`, enlace al detalle de la oferta).
- Si la oferta estaba `pendiente`, pasa a `activa` (para que los alumnos puedan postularse).
- Botón "Enviar a alumnos" / "Volver a enviar a alumnos" en `ofertas/show` para quien puede editarla (no en ofertas cerradas).
- Tests: `test_profesor_puede_enviar_oferta_a_alumnos_de_los_grupos` (notifica a cada alumno y activa la oferta) y `test_profesor_no_puede_enviar_oferta_sin_grupos`.
- Validado: 27 tests OfertaPracticaTest + PracticaModuleTest en verde, `view:cache` OK, `init.sh` OK. Fallos preexistentes ajenos: AdminDashboardTest y ProyectoModuleTest portfolio.

## 2026-09-01 — Ofertas: envío selectivo (todos los grupos o alumnos concretos)

- Nueva pantalla `GET /ofertas/{oferta}/enviar` → `OfertaPracticaController@enviarForm` (ruta `ofertas.enviar-form`).
- La vista `ofertas/enviar` lista los grupos activos del curso actual con sus alumnos (del curso actual, rol alumno). Marca como "Grupo destinatario" los grupos a los que ya va dirigida la oferta.
- Selección flexible con Alpine.js: botones "Seleccionar todos los grupos" / "Ninguno", checkbox por grupo (marca/desmarca todos sus alumnos) y checkbox por alumno individual. Contador de seleccionados.
- `POST /ofertas/{oferta}/enviar` (ruta `ofertas.enviar`) ahora valida `alumno_ids[]` explícito y notifica únicamente a los alumnos seleccionados; activa la oferta si estaba pendiente.
- El botón en `ofertas/show` ("Enviar a alumnos" / "Volver a enviar") ahora enlaza a la pantalla de envío y se muestra también al profesor/coordinador (nuevo `canEnviarOferta`).
- Tests: envío a todos, envío solo a un alumno concreto (el otro no recibe), validación sin selección, y formulario solo muestra grupos del curso actual. 29 tests de OfertaPracticaTest en verde.

## 2026-09-01 (bis) — Envío solo a grupos destinatarios + rediseño detalle de oferta

- `enviarForm` ahora filtra únicamente los grupos a los que va dirigida la oferta (`grupo_oferta`); si no tiene grupos, la pantalla avisa y enlaza a edición para asignarlos. Se eliminó el badge "Grupo destinatario" y la preselección marca todos los alumnos (todos son elegibles).
- Rediseño de `ofertas/show`: detalle con cabecera (especialidad + estado), tarjetas de Empresa / Nº alumnos / Creador / Fecha, grupos destinatarios, y botones diferenciados: "Enviar a alumnos" sólido (#0048FE) y "Editar oferta" con borde. Tabla de solicitudes y vacíos en Tailwind.
- Tests: formulario solo muestra grupos destinatarios (31 tests de OfertaPracticaTest en verde).

## 2026-09-02 — Empresas: sin convenios en el módulo + ofertas y prácticas por curso académico

- Migración `2026_09_02_000000_add_curso_academico_to_ofertas_practicas_table.php`: columna `curso_academico_id` nullable en `ofertas_practicas` + backfill por `fecha_inicio` del curso (el último con `fecha_inicio <= created_at`; si no, el curso activo).
- `OfertaPractica`: `curso_academico_id` en `$fillable`, relación `cursoAcademico()`, y hook `booted` que asigna el curso activo al crearse si viene vacío.
- `EmpresaController`: se elimina toda la lógica de convenios de `store` y `update`; `index` deja de pasar convenios; `create`/`edit` dejan de cargar ciclos/convenios. Nuevo `show` que carga ofertas y prácticas de la empresa y las agrupa por curso académico (`agruparPorCurso`): el curso actual va primero (aunque esté vacío) y los datos sin curso se agrupan en un bloque marcado como actual.
- Vistas: `empresas/index` sin columna ni filtro de convenios (nuevas columnas Ofertas/Prácticas); `empresas/create` y `empresas/edit` sin bloque de convenios; `empresas/show` con sección "Ofertas y Prácticas" por curso: el curso actual desplegado por defecto y los anteriores plegados (Alpine `x-data`/`x-show`, sin plugin Collapse).
- Sidebar: "Empresas y Convenios" → "Empresas". SPEC RF8 actualizado (convenios fuera del módulo de empresas; detalle por curso académico con actual desplegado).
- Tests: se eliminan los asserts de convenios del create/update de empresa y el test `test_admin_can_update_convenio`; 2 nuevos tests de agrupación por curso (`test_admin_can_view_show_with_ofertas_y_practicas_del_curso_actual_y_anterior`, `test_empresa_show_agrupa_sin_curso_como_actual`).
- Validado: 24 tests EmpresaModuleTest en verde, suite completa con solo los 2 fallos preexistentes (`AdminDashboardTest > dashboard filters convenios by…`, `ProyectoModuleTest > portfolio shows statistics`), `init.sh` OK. Convenios se mantienen en BD/modelo/panel admin fuera del módulo de empresas.

## 2026-10-21 — Alumnado: empresa 1º y 2º, Prácticas por Grupo enriquecidas y Fix persistencia asignación ofertas

### Listado de Alumnado (alumnos/index)
- Nuevo accessor `empresa_segundo` en `Alumno`: obtiene la empresa asignada para el alumno en 2º curso (priorizando práctica registrada en el curso actual o más reciente, o solicitud de oferta de prácticas con estado `aceptado`).
- `AlumnoController::index`: eager loading de `practicas.empresa` y `solicitudesPracticas.oferta.empresa` para evitar consultas N+1.
- `resources/views/alumnos/index.blade.php`: nuevas columnas en tabla de escritorio ("Prácticas 1º" y "Prácticas 2º") con nombre de empresa y horas de 1º, y badge de empresa asignada en 2º. También integrado en tarjetas móviles.

### Prácticas por Grupo (practicas/grupos/show)
- Sección 1 (Alumnos sin práctica) y Sección 3 (Alumnos con práctica):
  - Avatar / foto a la izquierda de cada alumno (con inicial de fallback si no tiene avatar).
  - Nombre del alumno completamente enlazable a su perfil y expediente (`alumnos.show`).
  - Al lado/debajo del nombre: empresa de prácticas de 1º y horas realizadas (`empresa_practicas_primero` y `horas_practicas_primero`).
- Sección 2 (Plazas disponibles):
  - Empresa y especialidad enlazables directamente al detalle de la oferta (`ofertas.show`).
  - Nueva columna de acciones con botón "Asignar alumnos" (con preselección del grupo actual) y botón "Ver oferta".

### Formulario de Asignación de Alumnado a Ofertas (Fix de persistencia)
- `OfertaPracticaController::enviarAAlumnos`: anteriormente solo enviaba notificaciones sin guardar la asignación. Ahora persiste la asignación como `SolicitudPractica` con estado `aceptado`, retira solicitudes de alumnos desmarcados, envía notificaciones de empresa asignada y oferta, y redirige a la vista previa o detalle de oferta.
- `OfertaPracticaController::enviarForm`: preselecciona los alumnos previamente asignados en lugar de seleccionar todos por defecto; si se accede desde un grupo (`grupo_id`), lo asocia si no estaba vinculado.
- `resources/views/ofertas/enviar.blade.php`: título descriptivo "Asignar alumnado a oferta de prácticas", inicialización con alumnos asignados, botón "Guardar asignación", soporte para cancelar y retornar al grupo de origen.
- `resources/views/ofertas/show.blade.php`: corrección de `$solicitud->alumno->user->name` y acciones para gestionar solicitudes.
