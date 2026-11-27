<?php
// Reglas de tiempo y de reprogramación del flujo de citas.
// Las usan el controlador (cita_controlador.php) y las vistas.

// Minutos ANTES del inicio del turno desde los que se puede registrar la asistencia (presencia).
// Para probar fuera de horario se puede subir este valor, por ejemplo a 1440.
const MINUTOS_ANTICIPACION_ASISTENCIA = 700;

// Horas ANTES del inicio del turno desde las que se puede CONFIRMAR la asistencia
// (paciente y doctor). Confirmar es avisar "voy a asistir"; no es lo mismo que registrar la asistencia.
const HORAS_ANTICIPACION_CONFIRMACION = 72;

// Minutos ANTES del inicio del turno hasta los que el paciente puede cambiar su respuesta de confirmación.
const MINUTOS_LIMITE_CAMBIO_CONFIRMACION = 700;


// ---------------------------------------------------------------
// REPROGRAMACIÓN AUTOMÁTICA cuando el doctor cancela una cita Activa
// ---------------------------------------------------------------

// Días hacia adelante (desde hoy) en los que se busca un turno de reemplazo.
const DIAS_BUSQUEDA_REEMPLAZO = 30;

// Diferencia máxima de horario (dentro del día) entre el turno original y el de reemplazo.
const MINUTOS_MAX_DIFERENCIA_HORARIO = 180;

// Cuánto "pesa" cada día de distancia frente a la diferencia de horario
// (1 día de distancia equivale a esta cantidad de minutos de diferencia).
const MINUTOS_PENALIZACION_POR_DIA = 180;

// Qué pasa con el turno que cancela el doctor:
//   false = queda bloqueado (el doctor no puede atender en ese horario)
//   true  = vuelve a estar disponible para otros pacientes
// Cuando el doctor RECHAZA un turno Pendiente, el turno siempre vuelve a estar disponible.
const LIBERAR_TURNO_AL_CANCELAR_DOCTOR = false;

