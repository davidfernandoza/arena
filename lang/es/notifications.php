<?php

return [
    'events' => [
        'task_created' => 'Tarea creada',
        'task_assigned' => 'Tarea asignada',
        'status_changed' => 'Cambio de estado',
        'task_closed' => 'Tarea cerrada',
        'comment_created' => 'Comentario nuevo',
        'mentioned' => 'Te mencionaron',
        'file_attached' => 'Archivo adjunto',
        'due_soon' => 'Entrega próxima',
        'overdue' => 'Entrega vencida',
        'form_task_created' => 'Tarea creada por formulario',
        'sprint_closed' => 'Sprint cerrado',
        'sprint_started' => 'Sprint abierto',
        'added_to_team' => 'Te agregaron a un team',
    ],

    'recipients' => [
        'responsible' => 'Responsable',
        'creator' => 'Creador',
        'watchers' => 'Personas vinculadas',
        'mentioned' => 'Mencionados',
        'project_teams' => 'Teams del proyecto',
    ],

    // Textos de cada aviso. :actor = quien hizo la acción ("Alguien" si no hay).
    'messages' => [
        'task_created' => ':actor creó la tarea ":task".',
        'task_assigned' => ':actor te dejó como responsable de ":task".',
        'status_changed' => ':actor cambió ":task" a :status.',
        'task_closed' => ':actor cerró la tarea ":task".',
        'comment_created' => ':actor comentó en ":task".',
        'mentioned' => ':actor te mencionó en ":task".',
        'file_attached' => ':actor adjuntó un archivo en ":task".',
        'due_soon' => 'La tarea ":task" vence el :date.',
        'overdue' => 'La tarea ":task" venció el :date.',
        'form_task_created' => 'Llegó la tarea ":task" desde un formulario.',
        'sprint_closed' => 'Se cerró :sprint.',
        'sprint_started' => 'Empezó :sprint.',
        'added_to_team' => ':actor te agregó al team ":team".',
    ],

    'someone' => 'Alguien',
    'mail_greeting' => 'Hola, :name',
    'mail_action' => 'Ver en Arena',
    'mail_footer' => 'Puedes elegir qué avisos te llegan por correo en Configuración → Notificaciones.',
];
