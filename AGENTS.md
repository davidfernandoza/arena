# Dominio: Arena

Es un proyecto que busca remplazar nuestra suscripcion al sistema de clickup, por el momento sera un proyecto interno pero se podria empezar a cobrar por el a medida del tiempo, el modulo de pago no esta contemplado todavia, es un proyecto nuevo hecho en la ultima version de laravel lts y que usa mysql como base de datos, para el front debe de usar vue3 con inerthia.


# Rules y skilles

**IMPORTANTE:** si necesitas crear algo fijate primero en las reglas y los skills ya si es codex usa .codex, claude usa .claude u otro el cual use la carpeta de .agents ahí encontrarar todo para hacer uso de las skills y reglas de desarrollo, antes de hacer algo revisa primero esto.

# Planes
cuando se haga un plan se debe de usar esta regla .agents\rules\changes-report-rules.mdc
esta regla hablara como se hara uso de los planes de trabajo con agentes y tambien el uso de la carpeta de .plans

# Formularios: los errores no deben mover los inputs

El mensaje de error que aparece debajo de un campo (`<InputError>`, ej. "El campo número de documento ya ha sido
registrado.") nunca debe hacer que el input o su etiqueta se suban, bajen o cambien de tamaño.

- Si hay varios campos en la misma fila (grid con `grid-cols-*` o `sm:grid-cols-*`), el contenedor de la fila debe
  llevar `items-start`: así cada campo conserva su altura y el error crece solo hacia abajo, sin estirar a los vecinos.
  Ejemplo: `<div class="grid items-start gap-4 sm:grid-cols-2">`.
- Cada campo va en su propio bloque `grid gap-2` con este orden: `Label` → input → `InputError`.
- No uses `items-end`, `items-center` ni alturas fijas en filas que tengan `InputError`.
- Antes de terminar un formulario, revisa cómo se ve con el error en un solo campo de la fila.

# Menús: jerarquía con sangría (título a la izquierda, hijos indentados)

En todos los menús y árboles de navegación (menú lateral, desplegables, Configuración, árbol de Documentos) cada nivel
se ve con sangría respecto a su padre:

- El título de una sección (ej. "Plataforma", "De la empresa", "Proyectos") va a la izquierda, sin sangría extra.
- Los botones u opciones de esa sección van indentados debajo del título (`pl-3` / `ml-3` en el contenedor de la lista).
  En el menú lateral, quita la sangría cuando está colapsado: `pl-3 group-data-[collapsible=icon]:pl-0`.
- Los submenús (ej. proyectos dentro de "Proyectos", carpetas dentro de un área) van un nivel más adentro, debajo del
  texto de su padre (`SidebarMenuSub` con `mx-0 ml-8 mr-1 px-2`, o `ml-3` + `border-l` en árboles propios).
- Elementos hermanos del mismo nivel nunca comparten sangría con su título (ej. "De la empresa" y "Proyectos" van
  indentados bajo "Todos los documentos", no a su mismo nivel).
- Cada opción lleva ícono (`size-4`) + texto con `gap-2` del contenedor (no `mr-*` en el ícono). Si el enlace va dentro
  de un item (`as-child`), usa `flex items-center gap-2` y nunca `block`.
- Referencias: `resources/js/components/NavMain.vue` y `resources/js/pages/documents/Company.vue`.
