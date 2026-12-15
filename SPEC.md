# SPEC.md — Gestión Académica IES Hermenegildo Lanz

## Visión General

Aplicación web para la gestión académica del **IES Hermenegildo Lanz (Granada)**, empezando por el departamento de Informática. Escalable a 2000-3000 alumnos.

La aplicación gestiona:
- Datos de alumnado y profesorado
- Asignaturas, grupos y calificaciones
- Tutorías y anotaciones
- Prácticas con empresas (ofertas, solicitudes, asignaciones)
- Módulo de proyectos de 2º (repositorio, despliegue, portfolio público)
- Notificaciones (email + in-app)
- Panel de administración con estadísticas
- Historial de cambios (antes/después)

---

## Stack Técnico

- **Backend:** Laravel 10 (PHP 8.1+)
- **Frontend:** Blade templates + Alpine.js + Tailwind CSS
- **Base de datos:** MySQL (producción), SQLite (desarrollo)
- **Autenticación:** Laravel Breeze/Jetstream (email + contraseña)
- **Notificaciones email:** Laravel Mailables (SMTP)
- **Notificaciones in-app:** Tabla `notifications` + Laravel Notifications
- **Almacenamiento imágenes:** Laravel Storage (local/public o S3)
- **Deploy:** Docker en Oracle free tier

---

## Requisitos Funcionales

### RF1 — Autenticación y Roles
- Login con email + contraseña
- Roles: Alumno, Profesor, Coordinador Dual, Empresa, Admin
- Un usuario puede tener múltiples roles
- Profesores usan email @ieshlanz.es, alumnos email personal, empresas email propio
- Admin puede desactivar/reactivar usuarios (con registro en historial)
- Auto-registro de alumnos: formulario de registro con selección obligatoria de al menos un grupo matriculado del curso actual (required, array, min:1). La cuenta queda en estado de espera (is_active=false, registration_status='pending') hasta que un administrador la apruebe y la habilite completamente.
  - **Selector de Grupos:** El contenedor de selección de grupos incluye pistas visuales claras de desplazamiento (scroll) cuando la cantidad de grupos excede el espacio visible: barra de scroll estilizada con carril y control visible de alto contraste, contador de grupos disponibles, indicador dinámico inferior que alerta sobre la existencia de más opciones hacia abajo con desplazamiento guiado, y degradado sutil de desbordamiento.
- Auto-registro de profesores en /teacher: formulario exclusivo para profesorado con nombre, email, contraseña, especialidad docente, familia profesional y consentimiento RGPD. La cuenta queda en estado de espera (is_active=false, registration_status='pending') hasta validación y aprobación por el administrador.
- Aprobación de registros por Administrador: listado de solicitudes pendientes con detalle de grupos solicitados (alumnos) o especialidad y familia profesional (profesores), acciones de aceptar (habilita y activa usuario) y rechazar.

### RF2 — Estructura Académica
- Familias (estándar Ministerio) → Ciclos (DAW, DAM, SMR, Informática Básica...) → Líneas (mañana/tarde) → Grupos (1ºA, 1ºB...)
- Grados: Básica, Media, Superior, Especialización, Acreditación
- Un alumno puede estar en varios grupos (puede pertenecer a más de un grupo)
- Un alumno puede estar en varios ciclos a la vez (matrícula por ciclo)
- Todo organizado por curso académico (26/27, 27/28...)
- Turnos solo a nivel agrupación de alumnos
- Cada grupo tiene un tutor asignado (profesor)
- Los grupos se organizan por línea (mañana/tarde) y ciclo
- Las asignaturas se imparten por profesor en cada grupo (docencia grupo+asignatura)
- Los profesores pueden impartir a varios grupos (equipos educativos), eligiendo qué asignatura dan en cada grupo

### RF3 — Alumnado
- Datos personales: nombre, email, teléfono, dirección/domicilio habitual, fecha de nacimiento...
- Vehículo propio: campo booleano (`tiene_vehiculo_propio`) con casilla de verificación (*"Tengo vehículo propio para desplazarme a la empresa"*) para indicar disponibilidad de transporte propio hacia el centro de trabajo, editable por el alumno y por el profesorado/admin, y visible en fichas y listados de candidaturas.
- Formulario de perfil del alumno: bloques de dirección, fecha de nacimiento y vehículo propio diseñados con alto contraste, tipografía nítida y espaciado adaptativo.
- Enlace a LinkedIn
- Puede pertenecer a varios grupos (relación muchos a muchos)
- Puede estar matriculado en varios ciclos a la vez
- Tutor del grupo asignado
- Tutor de prácticas asignado
- Estado: activo/inactivo (incluye estado de espera para nuevas altas pendientes de aprobación por admin)
- Registro autónomo de alumnos con elección obligatoria de al menos un grupo matriculado y aprobación requerida de administrador
- Alumnos de 2º curso: registro de empresa de prácticas realizada en 1º curso y horas acumuladas realizadas en 1º curso (`empresa_practicas_primero`, `horas_practicas_primero`, `sin_practicas_primero`, `repitiendo_modulos_primero`). El bloque informativo y de configuración de prácticas de 1º curso y situación académica de prácticas se muestra exclusivamente para alumnos que pertenecen a un grupo de 2º curso (`esSegundoCurso()`), tanto en su vista de detalle (`alumnos.show`) como en la edición de su perfil (`profile.edit`) y en la edición administrativa (`alumnos.edit`). No debe aparecer en el perfil ni en los formularios de alumnos matriculados únicamente en grupos de 1º curso.
- **Check «Este año no hace prácticas» (`no_hace_practicas_este_ano`):**
  - Casilla de verificación booleana gestionada por el profesorado (así como administradores y coordinadores duales) para señalar que un alumno no puede realizar prácticas durante el curso escolar actual.
  - Se detallan los motivos y casos más comunes: *"Tiene menos de 16 años en el momento de comenzar las prácticas"* y *"No ha superado la Formación en Riesgos Laborales (PRL)"*.
  - Los alumnos con esta casilla marcada quedan automáticamente excluidos de la condición de elegibilidad (`puedeHacerPracticas() = false` y `scopePuedenHacerPracticas()`):
    - No aparecen en el listado de candidatos elegibles para asignación a ofertas de prácticas (`ofertas.enviarForm` / `ofertas.enviarAAlumnos`).
    - No pueden postularse a ofertas abiertas de prácticas.
    - No aparecen en el bloque de alumnos sin práctica de la vista de prácticas por grupo (`practicas.grupos.show`).
    - No pueden ser seleccionados en la creación manual de prácticas (`practicas.create`), impidiendo además el guardado en el servidor si se intentara registrar una práctica (`practicas.store`).
  - Se puede gestionar tanto desde el perfil del alumno (`alumnos.show`) mediante un panel interactivo dedicado para el profesorado como en los formularios de edición de alumno (`alumnos.edit`).
  - El propio alumno no tiene permisos para marcar ni modificar esta casilla desde su perfil.
  - En el listado general de alumnado (`alumnos.index`), la columna del curso actual muestra la insignia naranja *"No hace prácticas"*.
- **Check «Tengo número de la seguridad social» (`tiene_numero_seguridad_social`):**
- **Elegibilidad de alumnos en 1º y 2º de un mismo ciclo formativo:**
  - Los alumnos que están matriculados simultáneamente en 1º y en 2º curso de un mismo ciclo formativo son elegibles para prácticas **exclusivamente como si estuvieran en 2º curso**.
  - En consecuencia, estos alumnos **no deben salir elegibles en las prácticas u ofertas que van dirigidas exclusivamente a alumnado de 1º curso**:
    - En el formulario de asignación de ofertas (`/ofertas/{oferta}/enviar`), si la oferta va dirigida sólo a grupos de 1º, los alumnos en 1º y 2º de ese ciclo no figuran en la lista de candidatos elegibles. Si la oferta va dirigida a grupos de 1º y de 2º, figuran únicamente bajo su grupo de 2º curso.
    - En el listado y detalle de ofertas del portal del alumno (`ofertas.index`, `ofertas.show`, `ofertas.postularse`), estos alumnos no ven ni pueden postularse a ofertas dirigidas únicamente a 1º curso de su ciclo.
    - En la vista de gestión de prácticas por grupo (`practicas.grupos.show`) al consultar un grupo de 1º curso, estos alumnos no aparecen en la sección de «Alumnos sin práctica asignada», gestionándose su proceso de prácticas exclusivamente en su grupo de 2º curso.
  - Campo booleano de confirmación para todo el alumnado.
  - Aclaración obligatoria mientras esté pendiente: *"Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo"*.
  - Para todo alumno que aún no lo haya marcado, aparece de forma destacada y llamativa (borde, fondo y aviso de alta visibilidad) tanto en su edición de perfil (`profile.edit`) como en el panel principal (`dashboard`) y en la vista de detalle (`alumnos.show`).
  - Una vez marcado por el alumno, pasa a mostrarse únicamente como informativo, sin texto de aclaración y sin resaltar.
  - Alumnos de 2º curso que ya hayan realizado prácticas en 1º curso tienen este check marcado automáticamente en la base de datos.
  - Administradores y profesores pueden consultar y gestionar este campo en las vistas administrativas del alumnado (`alumnos.create`, `alumnos.edit`, `alumnos.show`).
- **Listado de alumnado (`alumnos.index`):**
  - Columna Estado eliminada de la tabla.
  - Columna **"Grupos"**: Muestra de forma limpia las insignias de los grupos en los que está matriculado el alumno. Se omite el ciclo formativo ya que el nombre del grupo identifica inequívocamente el ciclo correspondiente.
  - Columnas de prácticas renombradas por curso académico (tanto en tabla de escritorio como en tarjetas de vista móvil):
    - **"Prácticas 2025-2026"** (anteriormente "Prácticas 1º"): registra la empresa y horas realizadas en el curso anterior. Para los alumnos matriculados exclusivamente en grupos de 1º curso (`soloEnGruposPrimero()`), esta columna permanece completamente vacía (sin texto, empresa ni indicativo "Sin empresa"). Para alumnos en 2º curso (o en 1º y 2º simultáneamente), se muestran los datos correspondientes de su primer curso.
    - **"Prácticas 2026-2027"** (anteriormente "Prácticas 2º", siendo 2026-2027 el curso académico actual): muestra el estado de prácticas del curso actual con el semáforo/código de colores tricolor:
      - **Naranja:** No hacen prácticas (por ejemplo, repitiendo módulos de 1º curso).
      - **Amarillo:** Con propuesta de prácticas asignada (candidato en oferta pero sin práctica formal confirmada todavía).
      - **Verde:** Confirmados (con práctica formal creada y registrada en el sistema).
      - **Gris / Itálica:** Sin asignar (alumnos elegibles sin propuesta ni práctica creada).
  - **Barra de herramientas y filtrado:**
    - Campo de búsqueda por texto (nombre/email) con mayor amplitud y espacio prioritario (`flex-1`).
    - Filtro por defecto en el curso académico actual (`CursoAcademico::active()`), restaurándose también a dicho curso actual al pulsar "Limpiar".
    - Los selectores de "Curso Académico" y "Familias" permanecen ocultos por defecto para optimizar el espacio visual y se despliegan al accionar el botón "Ampliar opciones de filtro" (o cuando tengan un valor activo no predeterminado).
- **Vista de Alumno (`alumnos.show`):**
  - Muestra un bloque o tarjeta con el equipo educativo y profesorado por módulo para cada uno de los grupos a los que pertenece el alumno.
  - Para cada módulo o asignatura se visualiza el código (badge identificativo), el nombre completo de la materia, el profesor asignado y su correo electrónico institucional.
  - Se indica con claridad quién es el tutor o tutora del grupo mediante una insignia destacada ("🎓 Tutor / Tutora").
  - Si el tutor del grupo no imparte una materia específica en la docencia del grupo, figura igualmente incorporado en el bloque con su función tutorial y su correo de contacto.
  - Los correos electrónicos disponen de enlaces interactivos directos `mailto:` para facilitar la comunicación del alumno y docentes.
  - Acceso directo para que el alumno pueda consultar su propia ficha desde la barra lateral de navegación y/o el panel principal (dashboard).

### RF4 — Profesorado
- Datos personales: nombre, email @ieshlanz.es, teléfono...
- Especialidad
- Equipos educativos (a qué grupos da clase, con la asignatura que imparte en cada uno)
- Asignaturas que imparte
- Puede ser tutor de un grupo (tutor de aula)
- Puede ser coordinador dual
- Sustitutos: definir quién sustituye y periodo (abierto)
- Roles: profesor, coordinador dual, admin
- Admin puede crear nuevos profesores
- Auto-registro autónomo de profesores a través de /teacher con estado de espera y aprobación administrativa requerida
- Perfil del profesor: visualización de empresas de las que lleva el seguimiento (con enlaces a su ficha) y prácticas de las que es tutor docente en el curso actual
- **Edición de perfil docente y docencia por el profesor (`profesores.edit` y `profesores.show`):**
  - Los profesores pueden acceder a editar su propio perfil docente (`profesores.show` -> `profesores.edit`), pudiendo modificar sus datos de contacto, especialidad, familia profesional y, de forma destacada, los **grupos a los que dan clase** y **definir qué módulo o asignatura imparten en cada grupo** durante el curso académico actual.
  - Para cada grupo seleccionado, el formulario permite elegir el módulo impartido entre el catálogo de asignaturas del ciclo formativo al que pertenece el grupo.
  - En la vista de perfil docente (`profesores.show`), el profesor dispone del botón de edición en la cabecera y de una acción directa "Editar grupos y módulos" en el bloque de "Grupos que imparte" (mostrando un estado amigable e invitación a asignar grupos si aún no tiene ninguno vinculado).
  - **Control de acceso y seguridad estricta:** Un docente únicamente puede editar su propio perfil (`profesor.user_id === auth()->id()`). No puede acceder ni modificar perfiles de otros profesores (error 403). La autoasignación del rol Coordinador Dual (`es_coordinador_dual`) y la asignación de tutorías oficiales de grupo (`tutor_grupo_id`) quedan restringidas exclusivamente a administradores y coordinadores duales; si un profesor edita su perfil, dichos campos no son modificables por él ni se alteran en la base de datos.
- Historial desplegable de cursos anteriores: selector de cursos previos en los que el profesor fue tutor docente de prácticas (si existen), mostrando sus correspondientes prácticas tuteladas
- **Profesores inactivos (`users.is_active = false`):**
  - Los profesores inactivos no deben salir en ningún sitio público ni formativo de la aplicación.
  - Se excluyen rigurosamente de los equipos educativos de los grupos (`Grupo::equipo_educativo` y vista de alumnos `alumnos.show`).
  - Si un profesor inactivo estuviera asignado como tutor de un grupo, no se muestra como tutor activo en la cabecera del grupo ni en las tablas de equipos educativos.
  - No aparecen en los selectores/desplegables de selección en formularios:
    - Selector de tutor docente en creación y edición de convenios (`convenios.create`, `convenios.edit`).
    - Selector de tutor de prácticas en creación y edición de alumnos (`alumnos.create`, `alumnos.edit`).
    - Selector de tutor de grupo en creación y edición de grupos (`admin.estructura.grupos.create`, `admin.estructura.grupos.edit`).
    - Selector de profesor asignado para seguimiento de empresas (`empresas.create`, `empresas.edit`).
- **Foto de perfil / Avatar (`users.avatar_url`):**
  - En el listado general de profesorado (`profesores.index`), tanto en la tabla de escritorio como en las tarjetas móviles, se visualiza la foto de perfil subida por el profesor si existe (`avatar_url`), en lugar del avatar genérico con la inicial. Si no existe foto, se mantiene el fallback con la inicial.
  - En la ficha o perfil del profesor (`profesores.show`), se visualiza la foto de perfil en la cabecera de datos personales o la inicial como fallback.
  - En la vista del alumno (`alumnos.show`), dentro del bloque de Equipo Educativo y Profesorado por Módulo, se muestra la foto de perfil de cada docente asignado si existe, o su inicial si no tiene foto subida.
  - En los espacios donde se visualiza el profesor de seguimiento (por ejemplo, en la ficha de empresa `empresas.show` o listado `empresas.index`), se acompaña de su foto si está disponible.

### RF5 — Asignaturas y Grupos
- Asignaturas por ciclo:
  - 1º DAM y 1º DAW (9 módulos): Lenguajes de Marcas y Sistemas de Gestión de Información (3h), Sistemas Informáticos (5h), Bases de Datos (6h), Programación (8h), Entornos de Desarrollo (3h), Digitalización Aplicada a los Sectores Productivos (1h), Sostenibilidad Aplicada al Sistema Productivo (1h), Itinerario Personal para la Empleabilidad I (IPE I) (3h), Inglés Profesional (2h).
  - 2º DAM (8 módulos): Acceso a Datos (4h), Desarrollo de Interfaces (6h), Programación Multimedia y Dispositivos Móviles (3h), Programación de Servicios y Procesos (3h), Sistemas de Gestión Empresarial (4h), Proyecto Intermodular de Desarrollo de Aplicaciones Multiplataforma (2h), Itinerario Personal para la Empleabilidad II (IPE II) (3h), Desarrollo Avanzado de Videojuegos (3h).
  - 2º DAW (7 módulos): Desarrollo Web en Entorno Cliente (6h), Desarrollo Web en Entorno Servidor (7h), Despliegue de Aplicaciones Web (2h), Diseño de Interfaces Web (5h), Proyecto Intermodular de Desarrollo de Aplicaciones Web (2h), Itinerario Personal para la Empleabilidad II (IPE II) (3h), Desarrollo de Agente IA (3h).
  - SMR (15 módulos):
    - 1º Curso (8 módulos): Montaje y Mantenimiento de Equipos (6h), Sistemas Operativos Monopuesto (5h), Aplicaciones Ofimáticas (7h), Redes Locales (7h), Digitalización Aplicada a los Sectores Productivos (1h), Sostenibilidad Aplicada al Sistema Productivo (1h), Itinerario Personal para la Empleabilidad I (IPE I) (3h), Inglés Profesional (2h).
    - 2º Curso (7 módulos): Sistemas Operativos en Red (6h), Seguridad Informática (4h), Servicios en Red (6h), Aplicaciones Web (4h), Itinerario Personal para la Empleabilidad II (IPE II) (3h), Proyecto Intermodular (2h), Ciberseguridad en PYMES (3h).
  - CFGB Informática / Básica (12 módulos):
    - 1º Curso (6 módulos): Montaje y Mantenimiento de Sistemas y Componentes Informáticos (9h), Operaciones Auxiliares para la Configuración y la Explotación (7h), Itinerario Personal (3h), Comunicación y Ciencias Sociales I (6h), Ciencias Aplicadas I (4h), Tutoría I (1h).
    - 2º Curso (6 módulos): Equipos Eléctricos y Electrónicos (10h), Instalación y Mantenimiento de Redes para Transmisión de Datos (8h), Proyecto Intermodular de Aprendizaje Colaborativo (2h), Comunicación y Ciencias Sociales II (5h), Ciencias Aplicadas II (4h), Tutoría II (1h).
  - Desasignación de profesores y supresión de asignaturas obsoletas previas no pertenecientes al currículo oficial.
- Líneas (mañana/tarde) por ciclo
- Grupos oficiales activos del centro (12 grupos en curso actual 2026-2027):
  - 1º GBI mañana y 2º GBI mañana (Ciclo Informática de Oficina / Básica)
  - 1º SMR mañana y 2º SMR mañana (Ciclo Sistemas Microinformáticos y Redes)
  - 1º DAW mañana, 1º DAW tarde, 2º DAW mañana y 2º DAW tarde (Ciclo Desarrollo de Aplicaciones Web)
  - 1º DAM mañana, 1º DAM tarde, 2º DAM mañana y 2º DAM tarde (Ciclo Desarrollo de Aplicaciones Multiplataforma)
  - Depuración y eliminación de grupos obsoletos, grupos duplicados sin alumnado o grupos de ciclos inexistentes en el centro (como ASIR o turnos de tarde inexistentes en SMR y GBI).
  - En la redacción de mensajes / comunicados y selectores de grupos, se filtran estrictamente los grupos activos del curso académico actual.
- Cada grupo tiene un tutor asignado (profesor)
- Los profesores se asignan a grupos (equipos educativos)
- Las asignaturas se asignan a profesores
- Horarios de clase (pendiente)

### RF6 — Calificaciones
- Por evaluación (1ª, 2ª, 3ª) y/o módulo
- Calificación numérica
- Los alumnos NO ven sus calificaciones
- Cada profesor solo ve calificaciones de sus grupos

### RF7 — Tutorías y Anotaciones
- Anotaciones por alumno (ej. "Juan es bueno en BD", puesto en clase, etc.)
- Pueden crear: profesores que dan clase a los alumnos (equipos educativos y tutores), coordinador Dual y Admin.
- Al acceder a la creación de anotaciones:
  - Al profesor le aparecen disponibles únicamente los alumnos de los grupos a los que da clase (imparte o tutoriza).
  - Administradores y coordinadores duales pueden seleccionar cualquiera de los grupos existentes.
  - La vista de creación se organiza como una tabla de un grupo concreto:
    - Selector desplegable para alternar entre los grupos a los que el docente tiene acceso.
    - Cada fila de la tabla representa a un alumno de la clase y cuenta con campos para:
      - Puesto en la clase (posición numérica en el aula).
      - Título de la anotación.
      - Contenido de la anotación (campo de texto compacto para observaciones).
    - Conforme se introduce o modifica el número de puesto de los alumnos, la tabla se reordena dinámicamente en tiempo real según el orden numérico asignado.
    - Guardado ágil de las anotaciones del grupo completo.
  - Alumnos que no hacen prácticas (repitiendo 1º): se excluyen del listado de observaciones/anotaciones de clase.
- Se mantienen entre cursos
- El tutor puede ver anotaciones de cualquier clase a la que dé
- Las anotaciones son visibles siempre para todo el equipo educativo del alumno:
  todos los profesores que imparten clase en alguno de los grupos del alumno pueden verlas (no existe publicar/privado)
- **Visibilidad para Coordinadores Duales:** Los coordinadores duales pueden consultar todas las observaciones de evaluación y notas registradas por los profesores para cada grupo de alumnos, tanto desde el listado general de observaciones con filtro por grupo como desde el módulo de prácticas por grupo y asignación de ofertas.
- Editables con registro en historial

### RF8 — Empresas
- Datos fiscales: nombre, CIF, dirección, teléfonos (teléfono principal y teléfono secundario), email
- Responsable: nombre + DNI
- Campo de anotaciones (opcional): texto libre para incluir referencias internas, convenios especiales o información sobre becas.
- Disponibilidad de alumnado este curso académico (`admite_alumnos_curso_actual`):
  - Checkbox para indicar si la empresa coge o no alumnado en el curso escolar actual (por defecto `true`).
  - Las empresas que han indicado que no cogen alumnado (`admite_alumnos_curso_actual = false`) aparecen ensombrecidas y atenuadas en el listado general (`empresas.index`) con un distintivo visual aclaratorio.
  - En la creación de ofertas de prácticas (`ofertas.create`), el selector de empresas excluye automáticamente aquellas que han indicado que no cogen alumnado este curso.
  - Al crear una oferta de prácticas para una empresa, el sistema actualiza automáticamente su estado marcándole que sí coge alumnado en el curso actual (`admite_alumnos_curso_actual = true`).
- Unicidad de CIF combinada con Nombre: se permite compartir CIF entre distintas instituciones públicas o dependencias (ej. centros educativos con CIF de la Junta de Andalucía o facultades con CIF de la Universidad) siempre que tengan nombres diferentes, evitando duplicidades de mismo CIF y mismo nombre.
- Tutores laborales: uno o varios (fijos por empresa, siempre de la empresa)
- Seguimiento de empresa asignado a un profesor: cada empresa puede tener asignado un profesor responsable de su seguimiento (o ninguno/sin asignar). Un profesor puede llevar el seguimiento de múltiples empresas (relación 1:N).
- Listado de empresas:
  - Por defecto se muestran únicamente las empresas activas y que cogen alumnado en el curso escolar actual (`admite_alumnos_curso_actual = true`), con opciones en filtro para visualizar empresas inactivas, todas, o aquellas que no cogen alumnado.
  - **Comportamiento del buscador de empresas:** Cuando un usuario escribe en el buscador de empresas (`search`), los filtros de estado (`active`) y disponibilidad (`admite_alumnos`) cambian automáticamente por defecto a "todas", de manera que la búsqueda incluya cualquier tipo de empresa y muestre también las empresas ocultas (inactivas o que no cogen alumnado este curso). Si el usuario selecciona manualmente un valor concreto en los desplegables de filtro, se respeta su selección explícita.
  - El avatar de inicial del nombre se sustituye por un icono distintivo que representa de forma visual e intuitiva si la empresa está activa o inactiva, eliminando la columna redundante de Estado en la tabla.
  - La columna CIF se retira de la tabla principal para simplificar y optimizar el espacio.
  - Columna Contacto: el correo electrónico cuenta con enlace mailto: y los teléfonos con enlace tel: (phone). Si la empresa dispone de dos teléfonos, aparecen ambos separados por un guion "-".
  - Columna Seguimiento: muestra el profesor asignado y la fecha de la última comunicación registrada con la empresa (o indicación si no hay comunicaciones registradas).
  - Acción de registro rápido de comunicación: botón en la columna de acciones (y en tarjetas móviles) para añadir un registro de comunicación, accesible únicamente para las empresas de las que el profesor tiene asignado el seguimiento (o administrador/coordinador dual).
  - Paginación del listado: indica la página en la que nos encontramos ("Página X de Y") y se ubica de forma dual, tanto encima como debajo del listado de empresas, con casilla de alto contraste en fondo blanco y números en negro.
- Mensajería a empresas: las empresas inactivas quedan excluidas y no se les tiene en cuenta como destinatarias.
- Desactivación y reactivación de empresas:
  - El botón de desactivar / reactivar empresa solo se muestra y solo puede ser pulsado por usuarios con rol de Administrador o Coordinador Dual (`admin`, `coordinador_dual`).
  - En el listado de empresas (`empresas.index`), los profesores no ven los botones de desactivación ni reactivación (ni en la tabla de escritorio ni en las tarjetas móviles).
  - Los métodos del controlador `EmpresaController@deactivate` y `EmpresaController@reactivate` autorizan únicamente a usuarios con rol `admin` o `coordinador_dual`, devolviendo un error 403 Forbidden a profesores regulares u otros roles no autorizados.
- Convenios: por alumno, grupo, tutor laboral, tutor docente, horas, fechas. No forman parte del módulo de empresas: se gestionan desde el panel de administración y a nivel de las prácticas (`convenio_firmado`)
- Filtrable por familia, especialidad, curso
- Detalle de empresa: muestra las ofertas de prácticas y las prácticas de la empresa agrupadas por curso académico
- Curso académico actual: visible (desplegado) por defecto
- Cursos académicos anteriores: plegados, se despliegan a petición del usuario
- Registros de comunicación con empresas:
  - El profesor responsable del seguimiento de una empresa (así como administradores y coordinadores duales) puede crear registros de comunicaciones realizadas con la empresa.
  - Canales / tipos de comunicación: teléfono, email o visita presencial.
  - Campos: tipo de contacto, motivo de la comunicación (texto), respuesta obtenida (texto).
  - Fecha y hora: se registra automáticamente en el momento de crear el registro (now()).
  - Edición y eliminación: el profesor responsable de seguimiento (o admin / coordinador dual) puede modificar el texto posteriormente o eliminar el registro.
  - Visibilidad: todos los profesores (además de admin y coordinador dual) pueden ver los registros de comunicación.
  - Visualización en la ficha de la empresa (empresas.show): los registros del curso académico actual se muestran siempre visibles. Si existen registros de cursos pasados, aparecen colapsados con opción de abrirse para consultar las comunicaciones previas.

### RF9 — Ofertas de Prácticas
- Creadas por profesor o empresa
- Especifica: especialidad requerida, nº de alumnos necesarios
- El profesor dirige la oferta a alumnos concretos (filtra por especialidad)
- La oferta puede dirigirse a uno o varios grupos clase (relación muchos a muchos vía `grupo_oferta`)
- El profesor/creador puede enviar la oferta a los alumnos: solo se muestran los alumnos de los grupos a los que está dirigida la oferta (si no tiene grupos, se le pide que los asigne antes), pudiendo enviarla a todos ellos o solo a los que seleccione. El envío activa la oferta y notifica (in-app + email) a los alumnos seleccionados
- Los alumnos que han marcado que están repitiendo 1º (`repitiendo_modulos_primero = true`) no realizan prácticas y quedan excluidos de los listados para asignación a ofertas y de alumnos sin práctica en el grupo.
- Enlace público con token de seguridad para compartir la oferta con la empresa: permite que empresas colaboradoras sin cuenta de usuario puedan acceder mediante un enlace seguro único (`/ofertas/compartida/{token}`) para revisar la oferta, ver los alumnos candidatos/asignados con su foto y descargar los CVs individualmente o todos a la vez en ZIP.
- **Coherencia de alumnos asignados y exclusión de solicitudes retiradas/desasignadas:**
  - En la vista de detalle de la oferta (`ofertas.show`), en la vista pública para la empresa (`ofertas.compartida`) y en la descarga masiva de CVs en ZIP, el cómputo y listado de alumnos asignados incluye única y exclusivamente a los candidatos activos (solicitudes con estado `aceptado` o `pendiente`).
  - Los alumnos cuyas solicitudes hayan sido retiradas o desasignadas (`estado = 'retirado'`) quedan completamente excluidos del listado público y de las asignaciones activas, manteniendo perfecta sincronía con los alumnos preseleccionados (marcados con check) en el formulario de asignación (`/ofertas/{oferta}/enviar`).
- **Visibilidad y filtrado de ofertas para profesorado:**
  - En el listado general (`ofertas.index`), a los profesores (no administradores ni coordinadores duales) únicamente les aparecen listadas las ofertas de prácticas que afecten a algún grupo al que dan clase (grupos impartidos o tutorizados).
  - La barra de filtros de ofertas incluye un selector desplegable para filtrar por grupo: a los profesores les permite elegir entre los grupos a los que dan clase, mientras que a administradores y coordinadores duales les muestra todos los grupos activos.
- **Visualización de plazas y candidatos en el listado de ofertas:**
  - En la vista del listado de ofertas (`ofertas.index`), junto a la indicación del número de plazas ofertadas (`👥 X plaza(s)`), se muestra de forma visible el número de candidatos inscritos (`👤 Y candidato(s) inscrito(s)`), facilitando el seguimiento del volumen de alumnos postulados/asignados sin necesidad de acceder a la ficha detallada.
- **Búsqueda de ofertas por nombre y CIF de empresa:**
  - En la vista del listado de ofertas (`ofertas.index`), el campo de búsqueda por texto permite localizar convocatorias buscando por el nombre de la empresa (`empresa.nombre`) y por su CIF (`empresa.cif`), además de la descripción y la especialidad requerida.
- **Aislamiento y acceso exclusivo para usuarios de tipo empresa en Ofertas:**
  - Un usuario con rol `empresa` solo y exclusivamente accede a las ofertas de prácticas pertenecientes a su propia empresa, nunca a las de otras empresas.
  - En el listado general (`ofertas.index`), la consulta queda acotada automáticamente a `where('empresa_id', $empresa->id)`.
  - En la vista de detalle (`ofertas.show`), si un usuario empresa intenta acceder a una oferta de otra empresa, el sistema devuelve un error 403 Forbidden.
  - La descarga de CVs (individual o masiva en ZIP) y la consulta de candidaturas de una oferta queda restringida exclusivamente a ofertas de la propia empresa.
  - En la creación de ofertas (`ofertas.create` y `ofertas.store`), el usuario empresa solo puede seleccionar y registrar ofertas para su propia empresa.
- **Permisos de Coordinador Dual para edición y asignación de ofertas:**
  - Cualquier usuario con rol Coordinador Dual (`ROLE_COORDINADOR_DUAL`) dispone de plenos permisos para editar ofertas de prácticas (formulario de edición `ofertas.edit` y actualización `ofertas.update`) y asignarle alumnos (formulario de asignación `ofertas.enviar-form` y confirmación de asignación `ofertas.enviar`), con independencia de quién fuera el creador original de la oferta (empresa colaboradora, profesorado o administrador).
  - En la vista de detalle de la oferta (`ofertas.show`), los botones de acción "Editar oferta" y "Asignar alumnos" se muestran visibles y funcionales para los coordinadores duales en todas las ofertas del sistema.
- **Comunicación y envío de mensajes por correo electrónico al alumnado de la oferta:**
  - En la vista de detalle de la oferta (`ofertas.show`), se incorpora la acción para contactar y remitir mensajes al alumnado candidato o asignado a dicha oferta.
  - Disponible tanto en la botonera superior de la oferta como en la cabecera de la sección de solicitudes/alumnado asignado para usuarios con permisos: profesorado, coordinadores duales, administradores y la empresa colaboradora propietaria de la oferta.
  - Al accionar el botón, se abre una ventana modal interactiva con:
    - Lista de alumnos activos de la oferta con casillas de verificación (preseleccionados por defecto) y botones de acción rápida para seleccionar o deseleccionar a todos.
    - Campo de asunto (precompletado con referencia a la oferta y empresa).
    - Campo de texto amplio para el cuerpo del mensaje.
  - Al procesar el envío (`POST /ofertas/{oferta}/mensaje-alumnos`):
    - Se remite un correo electrónico institucional a cada alumno destinatario mediante `Mail` / `NotificacionService` con la información del remitente y cabecera reply-to.
    - Se genera una notificación in-app para cada alumno con enlace a la oferta.
    - Se almacena el registro en la tabla `mensajes` con la relación de destinatarios para trazabilidad y consulta.


### RF10 — Solicitud y Asignación de Prácticas
- Alumno ve la oferta → puede postularse
- Profesor/Coordinador acepta/rechaza
- Estado de solicitud: Pendiente → Aceptado / Rechazado / Retirado
- **Aislamiento y acceso exclusivo para usuarios de tipo empresa en Prácticas creadas:**
  - Los usuarios con rol `empresa` tienen acceso al módulo de prácticas para realizar el seguimiento de las prácticas creadas con su propia empresa.
  - En el listado de prácticas (`practicas.index`), el usuario empresa visualiza única y exclusivamente las prácticas creadas en las que su empresa figura como entidad colaboradora (`where('empresa_id', $empresa->id)`), nunca las de otras empresas.
  - En la vista de detalle de la práctica (`practicas.show`), si un usuario empresa intenta acceder a una práctica perteneciente a otra empresa, el sistema devuelve un error 403 Forbidden.
  - Los usuarios de rol empresa tienen restringidas las acciones de creación, edición, actualización de horas y eliminación de prácticas académicas (reservadas al profesorado y administración).
  - En la barra de navegación lateral, el usuario empresa dispone de un acceso directo a "Prácticas de mi Empresa" (`practicas.index`).
- **Diferenciación entre Candidatura a Oferta y Práctica Formalizada**:
  - En la fase de Oferta de Prácticas, el alumno asignado o cuya solicitud es aceptada es considerado **candidato preseleccionado** en fase de selección (no tiene prácticas aseguradas).
  - La notificación (email e in-app) aclara de forma explícita que se trata de una candidatura en proceso de revisión/selección y que no supone la concesión definitiva de las prácticas.
  - En las vistas del alumno (`ofertas.show`, `ofertas.mis-ofertas`), las solicitudes aceptadas se muestran con el distintivo *Candidato preseleccionado* (tono azul informativo) junto con un aviso aclaratorio de que la práctica oficial se formalizará posteriormente.
  - La concesión y confirmación definitiva de la empresa y las prácticas se produce única y exclusivamente cuando el profesor o coordinador formaliza el registro de la práctica en el módulo de **Gestión de Prácticas** (`/practicas/create`) o mediante la acción de **Formalizar prácticas** desde la oferta, momento en el que se notifica oficialmente al alumno (*Práctica formalizada*).
- **Formalización de Oferta de Prácticas a Prácticas Oficiales y Código de Convenio:**
  - En el detalle de la oferta (`ofertas.show`), los usuarios con permisos (profesores autorizados, coordinadores duales y administradores) disponen del botón de acción **Formalizar prácticas** (tanto en la cabecera como en la sección de candidaturas).
  - Al pulsar el botón, una ventana modal interactiva permite definir y marcar qué alumnos candidatos realizarán las prácticas realmente (con opciones de selección individual y marcar/desmarcar todos).
  - Al confirmar la formalización (`POST /ofertas/{oferta}/formalizar-practicas`):
    1. La oferta de prácticas pasa automáticamente a estado `cerrada`.
    2. Se genera y registra una práctica oficial (`Practica`) para cada alumno seleccionado, vinculada a la empresa, oferta, curso académico y fechas correspondientes.
    3. Se genera un **Código de Convenio** normalizado con el patrón `{GRUPO}_{EMPRESA}_{ALUMNO}`:
       - `{GRUPO}`: Código identificativo de curso, ciclo y turno (ej. `2DAW M` para 2º DAW Mañana, `2DAW T` para 2º DAW Tarde, `2DAM M`, etc.).
       - `{EMPRESA}`: Primeras 9 letras del nombre de la empresa colaboradora (ej. `Aircury`, `Innovasur`, `Academia`).
       - `{ALUMNO}`: Inicial del nombre de pila seguido de punto y primer apellido (ej. `A. Megías` para Alejandro Megías Moles).
    4. Cada práctica creada almacena su `codigo_convenio` y dispone de un botón de un clic para copiarlo al portapapeles (`navigator.clipboard.writeText(...)`), visible en la oferta (`ofertas.show`), en el detalle de la práctica (`practicas.show`) y en el seguimiento por grupo (`practicas.grupos.show`).
    5. Los alumnos confirmados pasan a tener práctica asignada y son desasignados automáticamente de todas las demás ofertas de prácticas en las que figurasen como candidatos o con solicitud (se eliminan sus solicitudes de esas otras ofertas y, si alguna de esas otras ofertas estaba en estado `solicitada` y se queda sin alumnos asignados activos, revierte automáticamente su estado a `pendiente`).
    6. Se notifica oficialmente al alumno la formalización definitiva de su práctica académica.
- **Tutor Docente Obligatorio en la Creación y Formalización de Prácticas:**
  - A la hora de registrar unas prácticas (`practicas.create`), editarlas (`practicas.edit`) o formalizar una oferta a prácticas oficiales (`ofertas.show` modal de formalización), es **obligatorio** elegir qué profesor es el tutor docente (`tutor_docente_id`).
  - No se puede crear ni confirmar ninguna práctica si no tiene tutor docente asignado (regla de validación estricta).
  - Los selectores de tutor docente muestran exclusivamente profesores activos del centro (`Profesor::active()`), ordenados alfabéticamente.
  - En el modal de formalización de ofertas de prácticas (`ofertas.show`), se ofrece el selector obligatorio de tutor docente, preseleccionando al profesor autenticado si es docente, o al tutor del grupo/oferta.
  - En la vista de detalle de la práctica (`practicas.show`), se visualiza el bloque de tutor docente asignado con su nombre y correo de contacto.
- **Visualización de Responsable de Empresa y DNI de Tutor Laboral en la Vista de Práctica Confirmada:**
  - En la vista de detalle de la práctica confirmada (`practicas.show`), se muestran de forma clara, estructurada y visible:
    - Nombre de la persona responsable de la empresa colaboradora (`empresa.responsable_nombre`).
    - DNI de la persona responsable de la empresa (`empresa.responsable_dni`).
    - Nombre del tutor laboral asignado (`tutorLaboral.nombre`).
    - DNI del tutor laboral asignado (`tutorLaboral.dni`).
  - Si alguno de estos campos no está cumplimentado o no hay tutor laboral asignado, se muestra un texto elegante por defecto ("No especificado" / "Sin asignar").
  - En las fichas donde se visualizan prácticas confirmadas (como `alumnos.show` y `practicas.grupos.show`), se refleja igualmente la persona responsable con su DNI y el tutor laboral con su DNI.
- **Calendarios de Prácticas por Curso Académico y Calendario Estimado en Ofertas:**
  - Se pueden crear y gestionar múltiples calendarios de prácticas asociados a cada curso académico (`curso_academico_id`).
  - Cada calendario incluye:
    - Nombre descriptivo (ej. "Calendario 2º DAW Ordinario", "Calendario FCT 1º Trimestre").
    - Fecha de inicio (`fecha_inicio`) y fecha de fin (`fecha_fin`).
    - Número de horas diarias (`horas_diarias`).
    - Número total de horas a realizar (`horas_totales`).
    - Estado activo/inactivo (`is_active`).
  - **Uso en Ofertas de Prácticas:**
    - Al crear o editar una oferta de prácticas (`ofertas.create`, `ofertas.edit`), se selecciona uno de los calendarios definidos para ese curso como **calendario estimado**.
    - El formulario muestra de forma clara y visible el aviso explicativo: *"Calendario estimado: las fechas y horas son una estimación inicial de la oferta y pueden sufrir cambios o adaptarse al formalizar las prácticas del alumno."*
    - En el detalle de la oferta (`ofertas.show`) y en la vista pública/compartida con token para empresas (`ofertas.compartida`), se muestra el bloque con los datos del calendario estimado asignado (fechas inicio/fin, horas diarias y total de horas).
    - En el modal de formalización de la oferta a prácticas oficiales (`ofertas.show`), las fechas de inicio y fin sugeridas se precargan automáticamente a partir del calendario estimado de la oferta.
  - **Gestión Administrativa:**
    - Módulo CRUD accesible para Coordinadores Duales y Administradores (`/calendarios-practicas`), con enlace en el menú lateral bajo *Prácticas y FCT* y filtro por curso académico.
- **Prácticas con Múltiples Alumnos Asociados y Código de Convenio:**
  - Una práctica confirmada puede tener asociado más de un alumno (relación muchos a muchos a través de la tabla `alumno_practica`, con retrocompatibilidad mediante la columna `alumno_id` nullable en la tabla `practicas`).
  - **Transformación de Oferta en Práctica:** Al formalizar una oferta de prácticas con varios alumnos confirmados, se genera una única práctica confirmada asociada a todos ellos (en lugar de prácticas individuales separadas por alumno).
  - **Creación desde Cero:** En el formulario de creación de prácticas (`practicas.create`), se permite seleccionar uno o varios alumnos candidatos, creando una única práctica con todos los alumnos vinculados.
  - **Formato del Código de Convenio:**
    - Si la práctica tiene un único alumno asignado, el código de convenio mantiene el formato `{GRUPO}_{EMPRESA}_{ALUMNO}` (ej. `2DAW M_Innovasur_A. Megías`).
    - Si la práctica tiene más de un alumno asociado, la parte del alumno se sustituye por la palabra `"Varios"`: `{GRUPO}_{EMPRESA}_Varios` (ej. `2DAM M_Cívica_Varios`).
  - **Visualización y Seguimiento:** En los listados y detalles de prácticas, ofertas, empresas y grupos, se visualiza la información de todos los alumnos que integran la práctica. En el perfil de cada alumno asignado se refleja su participación en la práctica.
- Alumno puede rechazar antes de que el convenio esté firmado
- Alumno aceptado ve: datos empresa, tutor laboral, fechas, etc.
- Creación de prácticas: en el formulario de creación de prácticas (`practicas.create`), los alumnos que están repitiendo 1º (`repitiendo_modulos_primero = true`) quedan excluidos del listado de selección.
- Desasignación de alumnos de ofertas: un profesor (o coordinador dual/administrador) puede desasignar a un alumno de una oferta de prácticas siempre que el estado de la oferta sea `pendiente` o `solicitada`. No está permitida la desasignación en ofertas con otros estados (`abierta`, `activa`, `cerrada`), ni para alumnos que ya cuenten con una práctica formalmente registrada para dicha oferta. Si la oferta estaba en estado `solicitada` y tras la desasignación no quedan más alumnos asignados, la oferta revierte su estado automáticamente a `pendiente`.
- Notificaciones en ofertas (email + in-app):
  - Al asignar alumnos a una oferta (o aceptar una solicitud), se envía la notificación de candidatura en proceso de selección al alumno recién asignado, sin reenviar a los previamente vinculados.
  - Cuando una oferta cambia su estado a `cerrada` (bien por edición manual o automáticamente al cubrir todas las plazas con prácticas creadas), se envía notificación y email a todos los alumnos implicados en la oferta.
- **Asignación de Alumnos a Ofertas (`/ofertas/{oferta}/enviar`):**
  - Si un grupo destinatario dispone de observaciones de evaluación realizadas por el profesorado, el listado de alumnado de ese grupo permite alternar la ordenación por **Nombre** o por **Evaluación**.
  - En la ordenación por evaluación, los alumnos se ordenan según su puesto en clase asignado por los profesores (menor número = mejor alumno: 1, 2, ..., 8...).
  - La tarjeta de cada alumno muestra de forma explícita y visible su puesto en clase (`Puesto 1 en clase (Mejor alumno)`, `Puesto 2 en clase (2º mejor)`, `Puesto 3 en clase`, `Puesto 8 en clase`, etc.) o `Obs. sin puesto en clase` / `Sin evaluar` cuando no conste número de puesto.
- **Seguimiento de Prácticas por Grupo, Columna Solicitudes y Modal de Observaciones (`practicas.grupos.show`):**
  - En la vista de prácticas por grupo, dentro de la sección "Plazas disponibles":
    - La cabecera de la columna de plazas cambia de "Plazas libres" a **"Solicitudes"**.
    - El valor de la columna indica el número de alumnos que han solicitado dicha oferta (`solicitudes_count`).
    - La columna contigua "Detalle asignación" continúa reflejando las plazas asignadas respecto al total (ej. `0 / 2 asignadas`).
    - En la vista móvil adaptable se muestra la información de solicitudes coherente con la versión de escritorio.
  - Cuando un alumno tiene alguna observación docente registrada, al pulsar sobre su distintivo (ej. `💬 1 obs.`), se abre un **modal flotante** interactivo y elegante donde se puede leer lo que los profesores le han puesto (nombre del docente, fecha, puesto asignado si existe, título y el texto completo de la observación).
  - Al pulsar sobre el indicador de observaciones del alumno, la ventana modal muestra en su cabecera `Puesto en clase: {X}` y detalla en cada tarjeta individual la nota y el puesto asignado por cada profesor.
  - Si no existen observaciones de evaluación para ese grupo, la ordenación por evaluación y los distintivos de puesto se omiten automáticamente hasta que se registren.
- **Prácticas por Grupo (`/practicas/grupos`):**
  - Permite gestionar las asignaciones y seguimiento de prácticas filtrado por grupo de alumnos.
  - Carga por defecto del grupo del tutor: si el usuario autenticado (profesor, coordinador o admin) es tutor de un grupo en el curso académico actual, al acceder a "Prácticas por Grupo" (`practicas.grupos`) se selecciona y carga automáticamente por defecto ese grupo (`practicas.grupos.show`), visualizando de inmediato sus alumnos y asignaciones sin necesidad de seleccionar previamente en el desplegable.
  - Si el usuario no es tutor de ningún grupo, se muestra el selector general con los grupos a los que imparte docencia o gestiona.
  - Desde la vista de prácticas del grupo (`practicas.grupos.show`), el selector desplegable superior permite alternar en cualquier momento hacia cualquiera de los demás grupos disponibles.
  - **Ordenación por Nombre o Puesto en Alumnos:** En las tablas de alumnos de `practicas.grupos.show`, si el grupo cuenta con observaciones de evaluación registradas por sus profesores, se muestra la columna **Puesto en clase** con el distintivo explícito de cada alumno (`Puesto 1 en clase (Mejor alumno)`, `Puesto 2 en clase (2º mejor)`, `Puesto 8 en clase`...) y se permite ordenar el listado por Nombre o por Puesto en clase (`?orden=puesto` o `?orden=evaluacion`). Si no hay observaciones de evaluación registradas en el grupo, este apartado y sus columnas/controles se omiten. En esta vista no se incluye bloque de observaciones grupales por no ser necesario.
- **Métricas de Prácticas por Grupo en el Panel Principal (Dashboard):**
  - En el panel principal (`/dashboard`), se muestra un bloque resumen ubicado debajo de los accesos directos con el estado y seguimiento de prácticas por grupo:
    - Para usuarios con rol **Profesor**, se muestran los grupos a los que imparte docencia o tutoriza en el curso escolar actual.
    - Para usuarios con rol **Coordinador Dual** o **Administrador**, se muestran todos los grupos activos del centro.
    - Para cada grupo se detallan 3 métricas esenciales:
      1. **Número de alumnos del grupo**: total de alumnos matriculados en dicho grupo.
      2. **Alumnos con al menos una oferta de prácticas asignada**: total de alumnos del grupo que cuentan con al menos una oferta asignada (solicitud en estado aceptado o vinculada a oferta).
      3. **Alumnos con prácticas creadas**: total de alumnos del grupo que ya cuentan con al menos una práctica formalizada registrada en el sistema (computando tanto prácticas individuales por `alumno_id` directo como prácticas grupales/compartidas a través de la relación en la tabla pivote `alumno_practica`).
    - Cada grupo incluye enlace directo a su vista de prácticas (`practicas.grupos.show`) y distinción de "Tutoría" si el docente es su tutor.
    - Los alumnos o empresas no ven este bloque en su panel principal.

### Formato de Archivo en la Descarga de Currículum Vitae (CV)
- Cada vez que se descargue el currículum (CV) de un alumno desde cualquier sección de la aplicación (oferta de prácticas para profesorado/admin, enlace compartido seguro con token para la empresa, descarga masiva en ZIP, listado general de alumnado o ficha de perfil del alumno):
  - El nombre del archivo descargado debe seguir estrictamente el patrón normalizado:
    `CV IESHLANZ - {nombre del alumno}.pdf` (o con la extensión original correspondiente en caso de formatos de imagen).
  - En la descarga masiva de CVs comprimidos en ZIP de una oferta, cada archivo individual en el interior del ZIP adopta también la denominación `CV IESHLANZ - {nombre del alumno}.pdf`, controlando colisiones con sufijo numérico correlativo (`CV IESHLANZ - {nombre del alumno} (2).pdf`).

### Criterio General de Ordenación Alfabética
- En todos los listados de la aplicación (empresas, profesores, alumnos), cualquier vocal con tilde o signo diacrítico (Á, É, Í, Ó, Ú, Ü, etc.) se trata como una vocal base normal (A, E, I, O, U) para determinar su orden alfabético. Por ejemplo, "Ángel" debe aparecer al principio del listado antes de la 'B' (ej. Alberto < Ángel < Antonio < Beatriz).

### RF11 — Historial de Horas
- No hay mínimo de horas por práctica: se pueden registrar varias prácticas entre 1º y 2º
- La restricción es que la suma total de todas las prácticas del alumno supere las 500h
- La gestión real de horas se hace por otra plataforma
- Aquí solo se registra el acumulado por curso

### RF12 — Módulo de Proyectos (solo 2º)
- Obligatorio para todos los ciclos de 2º
- Alumno sube: enlace repositorio, enlace proyecto desplegado, título, descripción (máx. 300 palabras), capturas/imágenes
- Calificación numérica impartida por un único profesor del módulo
- Alumno puede editar hasta que se le pone la calificación
- Alumnos NO ven sus calificaciones
- Profesor solo ve proyectos del grupo al que imparte
- Profesor marca proyectos como "destacados"

### RF13 — Portfolio Público y Redirección de Raíz
- Visible para cualquier persona (sin login)
- **Redirección de usuarios autenticados en la raíz (`/`):** Si un usuario accede a la URL raíz habiendo iniciado sesión (`Auth::check()`), se redirige de forma inmediata al panel principal (`route('dashboard')`). Para visitantes no autenticados (invitados), la URL raíz continúa cargando y mostrando el portfolio público.
- Muestra proyectos destacados por curso académico
- Proyectos agrupados por ciclo (DAW, DAM, SMR, Informática Básica...)
- Filtros: por nombre, ciclo, curso académico
- Muestra: nombre del alumno, título del proyecto, descripción, imágenes, enlaces
- Logo del IES Hermenegildo Lanz en toda la web
- Estadísticas públicas: nº de empresas colaboradoras (sin nombres), otras estadísticas positivas

### RF14 — Notificaciones y Mensajería
- Email + In-app
- Sin configuración por parte del alumno (todo activo)
- In-app: icono con contador de no leídas → lista al pulsar
- Cada notificación puede tener enlace al suceso
- Se marcan como leídas al ver la lista o el detalle
- Se guardan durante el curso académico
- Casos: empresa asignada, estado del acuerdo cambiado, proyecto calificado, comunicados, etc.
- Sistema de mensajería para Coordinador Dual y Administradores:
  - Envío a grupos completos (uno o varios).
  - Selección de personas específicas dentro de un grupo.
  - Envío al profesorado de un ciclo o de varios ciclos formativos.
  - Envío a empresas colaboradoras: selección combinada por profesor(es) de seguimiento y/o empresas sin profesor asignado.
  - Redacción del mensaje con notificación in-app inmediata que se marca como leída al acceder.
  - Envío por correo electrónico a todos los destinatarios con el asunto "Nueva notificación de Gestión DUAL H.Lanz", indicando la nueva notificación, enlace a la plataforma, el texto del comunicado y diseño visual con el logotipo del centro.
  - Correos electrónicos dirigidos a empresas colaboradoras:
    - Al tratarse de entidades no registradas en la aplicación (sin credenciales de acceso), los correos enviados no deben incluir el botón ni los enlaces para ver la notificación en la plataforma ni para copiar/pegar URLs del sistema.
    - En su lugar, el correo incorpora un bloque destacado con los datos de contacto del profesor remitente: nombre, correo electrónico y teléfono.
    - El botón principal de acción permite enviar directamente un correo electrónico al docente remitente (mailto:).
    - La cabecera Reply-To del correo se configura automáticamente con la dirección de correo electrónico del profesor remitente para facilitar la respuesta directa desde cualquier cliente de correo.

### RF15 — Panel de Administración
|- Total de alumnos/profesores/empresas (activos/inactivos)
|- Nº de prácticas en curso / pendientes / finalizadas
|- Convenios firmados vs. no firmados (filtrable por alumno, grupo, empresa)
|- Nº de proyectos destacados por ciclo
|- Actividad reciente
|- Desactivar/reactivar usuarios
|- Gestión de estructura académica (familias, ciclos, líneas, grupos, asignaturas)

### RF16 — Historial de Cambios (Solo Admin)
- Registro de TODAS las modificaciones con antes/después
- Incluye: asignaciones, cambios de estado, anotaciones, proyectos, convenios, desactivaciones
- Un solo historial para todo
- Incluye quién hizo el cambio y cuándo

### RF17 — Gestión de Estructura Académica (Solo Admin)
- CRUD de familias profesionales
- CRUD de ciclos (vinculados a familia, con grado y duración)
- CRUD de líneas (mañana/tarde por ciclo)
- CRUD de grupos (vinculados a línea, con tutor asignado)
- CRUD de asignaturas (vinculadas a ciclo)
- Asignar profesor como tutor de grupo
- Asignar profesores a grupos (equipos educativos)
- Vista centralizada de toda la estructura académica

### RF18 — Promoción Anual de Curso (cambio de curso académico)
- Cada 1 de agosto el sistema prepara la promoción al curso siguiente (1º → 2º).
- Comando `academico:promocion-anual`:
  - `--preview`: muestra el plan (qué alumnos y a qué grupos pasan) sin modificar nada.
  - Ejecución normal: crea/usa el curso académico destino, crea los grupos del curso siguiente si no existen, mueve a los alumnos y registra todo en el historial de cambios.
  - `--curso-destino` (obligatorio) y `--curso-origen` (opcional; por defecto el activo).
- No vuelve a promocionar a un alumno que ya tiene grupo en el curso destino (idempotente).
- Los alumnos que estaban en 2º no promocionan (finalizan el ciclo); los repetidores se gestionan manualmente.
- Histórico conservado: la pertenencia alumno→grupo queda versionada por curso académico
  (columna `curso_academico_id` en `alumno_grupo`), de modo que se puede consultar
  en qué grupo estaba cada alumno en cursos anteriores.
- Todos los listados admiten filtrar por curso académico para consultar cursos anteriores.
- **Control del curso actual (admin):** en `admin/estructura/cursos` el admin puede crear cursos
  académicos y marcar cuál es el «curso actual» (único activo), desactivando los demás. El curso
  activo es el que se usa por defecto en la aplicación (grupos actuales, detección del origen de
  la promoción, etc.). Los cursos anteriores quedan disponibles para consultar el histórico.

---

## Requisitos No Funcionales

- **RNF1 — Rendimiento:** Soportar 2000-3000 alumnos simultáneos
- **RNF2 — Seguridad:** Autenticación robusta, roles bien definidos, datos sensibles protegidos
- **RNF3 — Escalabilidad:** Arquitectura que permita crecer sin reestructuración
- **RNF4 — UX:** Interfaz clara y sencilla, responsive (móvil/tablet/desktop):
  - **Listados y Tablas Responsivas:** Todos los listados y tablas de datos se diseñan para comportarse de forma fluida y sin desbordamientos visuales en cualquier ancho de ventana (móvil, tablet o ventanas divididas en escritorio).
  - **Estrategia Dual (Tarjetas Móviles + Scroll Horizontal Protegido):**
    - En pantallas pequeñas y medianas (hasta `md:hidden` / 768px), las vistas densas como Alumnos, Empresas, Profesores, Prácticas y Prácticas por Grupo presentan una visualización en tarjetas móviles enriquecidas y táctiles.
    - En pantallas medianas y superiores (`hidden md:block`), las tablas están contenidas en `.stitch-table-container` con `overflow-x-auto` y anchos mínimos (`min-w-[...]`) garantizados en cada tabla (ej. `min-w-[900px]` en Alumnos, `min-w-[850px]` en Empresas y Prácticas, `min-w-[700px]` en Prácticas por Grupo). Esto asegura que si el usuario reduce el tamaño de su ventana o utiliza split-screen con la barra lateral abierta, las columnas no colapsen en anchos ilegibles ni desborden elementos fuera de la tabla, habilitando un desplazamiento horizontal limpio y accesible.
    - Las celdas de acciones disponen de protección contra desbordamiento (`whitespace-nowrap`, `shrink-0`) y las etiquetas/badges se adaptan fluidamente.
  - **Cierre automático del menú lateral en pantallas < 1050 px:** Cuando la resolución horizontal de la pantalla sea menor a 1050 px (`window.innerWidth < 1050`), el menú lateral de navegación se repliega/cierra automáticamente (tanto en la carga inicial como ante eventos de redimensionado de ventana) para priorizar el espacio de lectura y visualización de los datos. El usuario mantiene el control para alternarlo manualmente mediante el botón de menú cuando lo desee.
  - **Paginación 100% en español:** Todos los enlaces y textos descriptivos de la paginación («Mostrando X a Y de Z resultados», «Anterior», «Siguiente») se muestran en español.
  - **Barras de Filtros y Búsqueda en 2 Filas en Ventanas Reducidas:** En el listado de alumnado y listados con múltiples filtros, cuando la ventana o resolución sea reducida (< 2xl), la barra de herramientas se organiza limpiamente en 2 filas: fila 1 para el buscador a ancho completo y fila 2 para los selectores de filtro y botones de acción con protección contra desbordamiento.
- **RNF5 — Disponibilidad:** 99% uptime en periodo académico
- **RNF6 — Backup:** Backup diario de base de datos
- **RNF7 — Accesibilidad:** Logo del instituto visible, diseño profesional
- **RNF8 — Búsqueda Insensible a Tildes y Signos Diacríticos:**
  - El buscador y filtros de búsqueda de la aplicación permiten buscar palabras con tilde y sin tilde por igual (ej. buscar "garcia" encuentra "García" y "Garcia"; buscar "garcía" encuentra "Garcia" y "García"; buscar "alhendin" encuentra "Alhendín" y viceversa).
  - Aplica de manera homogénea a todos los módulos: Alumnado, Empresas, Ofertas de prácticas, Prácticas, Profesorado, Proyectos, Usuarios y filtros de selección en cliente (JavaScript/Alpine.js).

---

## Estructura de Datos

### Tablas Principales

```
users (id, name, email, password, roles [JSON], email_verified_at, is_active, registration_status [pending, approved, rejected], registration_approved_at, registration_rejected_at, consent_rgpd, consent_rgpd_at, created_at, updated_at)
alumnos (id, user_id, linkedin_url, telefono, domicilio, fecha_nacimiento, tiene_vehiculo_propio, tutor_practicas_id, created_at, updated_at)
alumno_grupo (id, alumno_id, grupo_id, curso_academico_id, created_at, updated_at) -- muchos a muchos versionado por curso académico (permite consultar cursos anteriores)
alumno_ciclo_matricula (id, alumno_id, ciclo_id, curso_academico, matriculado_at, created_at, updated_at)
profesores (id, user_id, familia_id nullable FK->familias, especialidad, es_tutor, es_coordinador_dual, created_at, updated_at)
grupo_profesor (id, grupo_id, profesor_id, asignatura_id nullable, created_at, updated_at) -- muchos a muchos; cada fila = el profesor imparte una asignatura en un grupo (unique grupo_id+profesor_id+asignatura_id)
empresas (id, nombre, cif, direccion, telefono, email, responsable_nombre, responsable_dni, is_active, created_at, updated_at)
tutores_laborales (id, empresa_id, nombre, email, telefono, created_at, updated_at)
convenios (id, empresa_id, alumno_id, grupo_id, tutor_laboral_id, tutor_docente_id, numero_horas, fecha_inicio, fecha_fin, estado [firmado, no_firmado], fecha_firma, created_at, updated_at)
familias (id, codigo, nombre, descripcion, is_active, created_at, updated_at)
ciclos (id, familia_id, codigo, nombre, grado, duracion_anos, is_active, created_at, updated_at)
lineas (id, ciclo_id, turno [manana, tarde], nombre, is_active, created_at, updated_at)
grupos (id, linea_id, numero, nombre, tutor_id, is_active, created_at, updated_at)
asignaturas (id, ciclo_id, codigo, nombre, horas_semanales, es_practicas, is_active, created_at, updated_at)
profesor_asignatura (id, profesor_id, asignatura_id, created_at, updated_at)
calificaciones (id, alumno_id, asignatura_id, evaluacion, nota, created_at, updated_at)
anotaciones (id, alumno_id, profesor_id, texto, created_at, updated_at)
sustituciones (id, profesor_titular_id, profesor_sustituto_id, asignatura_id, grupo_id, fecha_inicio, fecha_fin, is_active, created_at, updated_at)
ofertas_practicas (id, empresa_id, creador_id, especialidad_requerida, num_alumnos, descripcion, estado, created_at, updated_at)
grupo_oferta (id, grupo_id, oferta_practica_id, created_at, updated_at) -- muchos a muchos; una oferta se dirige a varios grupos
solicitudes_practicas (id, oferta_id, alumno_id, estado [pendiente, aceptado, rechazado, retirado], created_at, updated_at)
practicas (id, alumno_id, oferta_id, empresa_id, curso_academico_id, tutor_laboral_id, fecha_inicio, fecha_fin, horas_acumuladas, convenio_firmado, codigo_convenio, created_at, updated_at)
proyectos (id, alumno_id, ciclo_id, curso_academico_id, titulo, descripcion, enlace_repositorio, enlace_despliegue, calificacion, es_destacado, destacado_por_id, created_at, updated_at)
proyecto_imagenes (id, proyecto_id, url, created_at, updated_at)
notificaciones (id, user_id, tipo, mensaje, enlace, leida, created_at, updated_at)
historial_cambios (id, usuario_id, modelo, modelo_id, accion, datos_antiguos [JSON], datos_nuevos [JSON], created_at, updated_at)
portfolio_estadisticas (id, clave, valor, created_at, updated_at)
```

---

## Arquitectura del Proyecto

```
ieshlanz/
├── SPEC.md
├── AGENTS.md
├── scripts/
│   └── init.sh
├── features.json
├── progress/
│   ├── README.md
│   ├── current.json
│   └── history.md
├── agents/
│   ├── implementer.md
│   └── reviewer.md
└── src/ (proyecto Laravel)
    ├── app/
    │   ├── Models/
    │   ├── Http/Controllers/
    │   ├── Services/
    │   └── Notifications/
    ├── database/
    │   ├── migrations/
    │   └── seeders/
    ├── resources/views/
    ├── routes/
    │   ├── web.php
    │   └── api.php
    └── public/
```

---

## Flujo de Ejecución

1. Crear SPEC.md (este documento)
2. Crear SDD harness (AGENTS.md, features.json, progress/, agents/, scripts/init.sh)
3. Inicializar proyecto Laravel
4. Implementar features en orden de features.json
5. Cada feature: leer SPEC → implementar → validar → marcar done
6. Commit y push tras cada fase importante

---

## Notas de Implementación

- Usar Laravel 10 con PHP 8.1+
- Blade templates + Tailwind CSS para frontend
- Alpine.js para interactividad ligera
- Laravel Policies para control de acceso por rol
- Laravel Events/Listeners para historial de cambios (observadores de modelos)
- Laravel Notifications para email + in-app
- Soft deletes para usuarios desactivados (o campo `is_active`)
- JSON fields para datos_antiguos/datos_nuevos en historial
- Imágenes de proyectos: Laravel Storage con `public` disk
- Portfolio público: ruta sin middleware de autenticación
- Panel admin: ruta con middleware `admin`
- Validar que las calificaciones no sean accesibles por alumnos (policy estricta)
- El profesor de proyectos solo ve proyectos de SU grupo
- **Tema visual y unificación multi-navegador:** Todas las vistas usan fondo claro (`bg-slate-50`), tarjetas blancas (`bg-white`), texto oscuro (`text-slate-900`). No usar `bg-gray-800` ni `text-white` en vistas de formulario. Prohibidos los fondos degradados o con opacidades fraccionarias en contenedores de información o formularios (como en el bloque de prácticas de 1º curso), garantizando idéntica legibilidad, contraste y renderizado en Chrome, Firefox y demás navegadores.
- **Menú lateral fijo, colapsable y secciones plegables:** El menú lateral de la aplicación permanece fijo en la ventana del navegador (`fixed inset-y-0 left-0 h-screen`), de modo que no se desplaza con el scroll del contenido de la página. El acceso al perfil, perfil docente/admin y botón de cerrar sesión se centralizan de manera unificada en el menú desplegable de usuario de la barra de cabecera superior (`header`), habiéndose eliminado el bloque redundante de pie de usuario (avatar, nombre, botón "Perfil" y botón "Salir") de la parte inferior del menú lateral para optimizar y aprovechar la altura vertical completa de la navegación. El área de navegación dispone de scroll interno independiente. El menú lateral puede ocultarse/mostrarse en escritorio mediante botones de alternancia en cabecera y barra superior (con transición fluida y persistencia en `localStorage`). Las secciones de navegación ("Menú Principal", "Gestión Académica", "Prácticas y FCT", "Proyectos e Innovación", "Administración") son plegables individualmente tipo acordeón para reducir la altura vertical del menú, auto-desplegándose cuando el usuario se encuentra en una ruta perteneciente a esa sección.
- **Alumno-Grupo:** Relación muchos a muchos a través de `alumno_grupo`. El modelo Alumno tiene `grupos()` (belongsToMany), no `grupo()`.
- **Profesor-Grupo:** Relación muchos a muchos a través de `grupo_profesor`. El modelo Profesor tiene `gruposImpartidos()` (belongsToMany) con pivot `asignatura_id`: cada fila indica la asignatura que el profesor imparte en cada grupo. El modelo Grupo tiene `profesores()` con el mismo pivot.
- **Profesor-Familia:** El modelo Profesor tiene `familia_id` (nullable FK -> familias) y relación `familia()`. Se edita/visualiza en el perfil del profesor (create/edit/show).
- **Módulo Estructura Académica (implementado):** Panel admin bajo prefijo `admin/estructura` con rutas `admin.estructura.*`. Controladores en `App\Http\Controllers\Admin\Estructura\`. Views en `resources/views/admin/estructura/`. Árbol de navegación: Familias -> Ciclos (nº de cursos) -> Líneas/Turnos (mañana/tarde) -> Grupos, y Asignaturas por ciclo. Acceso desde el botón "Estructura Académica" en el dashboard admin y enlace en el menú desplegable de Admin.
- **Convenios:** No tienen `ciclo_id` ni `curso_academico`. Se vinculan a `alumno_id`, `grupo_id`, `tutor_laboral_id`, `tutor_docente_id`.
- **Mensajes Interactivos con Aceptación de Propuesta de Prácticas:** Los comunicados y mensajes remitidos al alumnado (en particular desde ofertas de prácticas) pueden incorporar un botón interactivo de confirmación (por defecto "Acepto la propuesta de prácticas"). Al enviarse el correo, se incluye un botón destacado con token único y seguro por destinatario. Al ser pulsado desde el email o la plataforma, se registra la aceptación en la base de datos (`mensaje_destinatarios.respuesta = 'aceptada'` y `respondido_at = now()`), presentándole al alumno una pantalla de confirmación y reflejándose en la vista de seguimiento de la comunicación (`mensajes.show`) y en la oferta (`ofertas.show`) para consulta del remitente y coordinadores.
- **Gestión de Prácticas — Límite de 50 caracteres por línea en alumnos participantes:** En la vista de gestión de prácticas (`practicas.index`) y listados asociados, cuando una práctica agrupa a múltiples alumnos participantes, los nombres se distribuyen en múltiples líneas consecutivas de modo que cada línea de alumnos participantes no supere los 50 caracteres, evitando el crecimiento horizontal excesivo de la tabla.
- **Exclusión en asignación a ofertas de alumnado con práctica cerrada en el curso actual:** Al asignar alumnado a una oferta de prácticas (`ofertas.enviar-form` / `ofertas.enviar`), en el listado por grupos no aparecen (ni pueden ser asignados) los alumnos que ya cuenten con una práctica formalizada/cerrada para el curso académico correspondiente (tanto por asignación directa `practicas.alumno_id` como en prácticas compartidas vía `alumno_practica`), manteniendo elegibles a los alumnos con prácticas únicamente en cursos académicos anteriores.
- **Auditoría de Comunicaciones Profesor-Empresa y Mejoras del Panel de Cambios:** El modelo `ComunicacionEmpresa` registra automáticamente en `cambios` su creación (con instantánea de datos en `despues` y empresa asociada), edición campo a campo y eliminación. El panel `admin.cambios` permite filtrar por `ComunicacionEmpresa` (y `CalendarioPractica`), filtrar por cualquier usuario con actividad registrada en auditoría (incluyendo profesorado), mantiene los filtros al paginar y corrige la visualización del nombre de usuario en el detalle (`$cambio->usuario->name`).
- **Salida automática de candidatos no asignados al cerrar una oferta de prácticas:** Siempre que una oferta de prácticas pasa a estado `cerrada` (tanto al formalizar la oferta, como al completar plazas creando una práctica en `practicas.store`, o mediante edición manual de la oferta a `cerrada`), los candidatos que no cuenten con una práctica vinculada a esa oferta salen automáticamente de la misma (`estado = 'rechazado'`), dejando de figurar como opciones o propuestas asignadas en el seguimiento por grupo (`practicas.grupos.show`), en el listado de alumnado (`alumnos.index`) y en las métricas del panel principal (`dashboard`). Además, el cierre automático en `practicas.store` contabiliza plazas formalizadas con práctica creada en lugar de candidaturas preseleccionadas.
- **Métricas de candidaturas, pendientes de empresa y prácticas confirmadas en el Dashboard:** En el bloque «Seguimiento de Prácticas por Grupo» del panel principal (`dashboard`):
  - La primera tarjeta muestra **«Alumnos que hacen prácticas»** en formato `total_elegibles / total_alumnos`, destacando el número de alumnado elegible que realiza prácticas en ese grupo durante el curso actual respecto al total del grupo.
  - La tarjeta intermedia muestra **«Con alguna candidatura»** en formato `con_candidatura / faltan_por_empresa`. El numerador (`con_candidatura`) contabiliza únicamente al alumnado elegible del grupo en ese curso con candidatura asignada/aceptada (`SolicitudPractica` con `estado = 'aceptado'`) en alguna oferta no cerrada y **que aún no tiene práctica confirmada** en el curso (excluyendo solicitudes `pendiente` sin preselección docente y excluyendo a quienes ya tienen práctica confirmada). El denominador (`faltan_por_empresa`) representa el alumnado del grupo que falta por tener empresa asignada (`total_elegibles - con_practica`).
  - La tercera tarjeta muestra **«Prácticas confirmadas»** en formato `con_practica / total_elegibles`, excluyendo del numerador y del denominador a quienes no realizan prácticas en ese grupo durante el curso actual (`!esElegibleEnGrupo($grupo)`: `no_hace_practicas_este_ano`, `repitiendo_modulos_primero` y alumnado matriculado en 1º y 2º del mismo ciclo cuando se evalúa el grupo de 1º).
- **Filtro de grupo por defecto para profesorado en Ofertas de Prácticas:** En el listado de ofertas de prácticas (`ofertas.index`), el profesorado sin rol de Administrador ni Coordinador Dual visualiza por defecto únicamente las ofertas vinculadas a sus grupos asignados (tutoría o docencia, opción `mis_grupos` / *«Mis grupos (Por defecto)»*), manteniendo dicha selección en búsquedas y filtrados por especialidad y al pulsar «Limpiar». Desde el selector de grupo de la barra de herramientas puede elegir explícitamente ver **«Todos los grupos (Cualquiera)»** (`grupo_id=todos` o vacío) o seleccionar cualquier grupo específico del centro (tanto propio como ajeno) para consultar las ofertas de prácticas dirigidas a otros grupos.
- **Campo DNI obligatorio en Alumnado con acceso restringido:** El modelo `Alumno` incorpora el campo `dni` (`string(20)`, obligatorio al crear, editar, registrarse o actualizar perfil de alumno, normalizado en mayúsculas y único entre alumnos). Por privacidad y cumplimiento RGPD, `dni` se oculta de la serialización por defecto del modelo (`$hidden`) y su visualización está restringida exclusivamente al propio alumno (`profile.edit` y su propio `alumnos.show`) y al profesorado (`ROLE_PROFESOR`, `ROLE_COORDINADOR_DUAL`, `ROLE_ADMIN` vía `Alumno::puedeVerDni()`), quedando oculto para otros alumnos, empresas y accesos mediante token o enlaces públicos.
- **Campo de texto Número de Seguridad Social en Alumnado con recordatorio insistente:** Se sustituye el antiguo check booleano por el campo de texto `numero_seguridad_social` (`varchar(30)`, almacenando el NUSS/NAF del alumno, sincronizando automáticamente `tiene_numero_seguridad_social = !empty($numero)` y protegido en `$hidden` con acceso restringido al propio alumno y al profesorado). No es obligatorio durante el registro inicial (`register`), pero mientras el alumno no lo haya cumplimentado se le recuerda insistentemente que es obligatorio rellenarlo cuanto antes mediante: (1) barra persistente de advertencia en todas las vistas autenticadas de la plataforma (`layouts/app.blade.php`), (2) tarjeta destacada con guardado rápido en `dashboard`, (3) bloque destacado en su perfil (`profile.edit`) y (4) aviso destacado en su ficha (`alumnos.show`).
- **Certificado de horas de prácticas en 1º curso:** En la sección de prácticas realizadas en 1º curso, se sustituye el antiguo check *«No he realizado ninguna hora de prácticas...»* (`sin_practicas_primero`) por la subida obligatoria del **certificado de horas realizadas en 1º** (`certificado_practicas_primero_url`), que complementa (sin sustituir) los campos de texto `empresa_practicas_primero` y `horas_practicas_primero`. Cuando el alumno declara prácticas en 1º (empresa o >0 horas) en el registro o en su perfil, debe adjuntar dicho certificado (si no dispone ya de uno guardado). La subida está limitada a **1 único archivo** (PDF, JPG, PNG o WebP, reemplazando el anterior si ya existía uno) con un tamaño máximo de **2 MB (2048 KB)**, optimizándose automáticamente las imágenes antes de guardarse y protegiéndose la descarga mediante `can:view-alumno,alumno`.