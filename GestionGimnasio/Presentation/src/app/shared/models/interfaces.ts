export interface TokenResponse {
  token: string;
  tkRef: string;
  user: UserSession;
}

export interface UserSession {
  id: number;
  username: string;
  rol_id: number;
  rol_nombre: string;
}

export interface DecodedToken {
  iss: string;
  iat: number;
  exp: number;
  sub: number;
  username: string;
  rol_id: number;
  rol_nombre: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  total: number;
  offset?: number;
  limit?: number;
}

export interface RoleItem {
  id: number;
  nombre: string;
  descripcion?: string;
}

export interface UsuarioItem {
  id: number;
  username: string;
  rol_id: number;
  rol_nombre?: string;
  activo: boolean;
  fecha_creacion?: string;
}

export interface ClienteItem {
  id: number;
  usuario_id: number;
  cedula: string;
  nombre_completo: string;
  email: string | null;
  telefono: string | null;
  fecha_nacimiento: string;
  codigo_qr: string;
  fecha_registro?: string;
  activo: boolean;
  username?: string;
  estado_membresia?: string;
  plan_nombre?: string;
  dias_restantes?: number;
}

export interface PlanItem {
  id: number;
  nombre: string;
  descripcion: string | null;
  duracion_dias: number;
  precio: number;
  activo: boolean;
}

export interface MembresiaItem {
  id: number;
  cliente_id: number;
  plan_id: number;
  fecha_inicio: string;
  fecha_fin: string;
  estado: 'Activa' | 'Vencida' | 'Cancelada' | 'Pendiente';
  cliente_nombre?: string;
  cedula?: string;
  plan_nombre?: string;
  plan_precio?: number;
}

export interface PagoItem {
  id: number;
  membresia_id: number;
  cliente_id: number;
  registrado_por?: number;
  monto: number;
  metodo_pago: 'Efectivo' | 'Tarjeta' | 'Transferencia' | 'SINPE Móvil';
  referencia: string | null;
  fecha_pago: string;
  estado: 'Completado' | 'Anulado';
  notas: string | null;
  cliente_nombre?: string;
  plan_nombre?: string;
}

export interface ClaseItem {
  id: number;
  nombre: string;
  descripcion: string | null;
  instructor: string;
  dia_semana: string;
  hora_inicio: string;
  hora_fin: string;
  cupo_maximo: number;
  activa: boolean;
}

export interface AsistenciaItem {
  id: number;
  cliente_id: number;
  membresia_id: number | null;
  fecha_hora: string;
  acceso_permitido: boolean;
  observacion: string | null;
  cliente_nombre?: string;
  cedula?: string;
  codigo_qr?: string;
}

export interface DashboardMetricas {
  total_clientes_activos: number;
  membresias_activas: number;
  membresias_vencidas: number;
  clientes_nuevos_mes: number;
  ingresos_mes_actual: number;
  asistencias_hoy: number;
  clases_activas: number;
}

export interface ReporteMembresiaActiva {
  membresia_id: number;
  cliente_id: number;
  cedula: string;
  cliente: string;
  telefono: string | null;
  codigo_qr: string;
  plan: string;
  precio: number;
  fecha_inicio: string;
  fecha_fin: string;
  dias_restantes: number;
}

export interface ReporteIngresoItem {
  pago_id: number;
  fecha: string;
  fecha_pago: string;
  cedula: string;
  cliente: string;
  plan: string;
  metodo_pago: string;
  referencia: string | null;
  monto: number;
}

export interface ReporteIngresosResponse {
  data: ReporteIngresoItem[];
  resumen: {
    fecha_inicio: string;
    fecha_fin: string;
    cantidad_pagos: number;
    total_ingresos: number;
  };
}

export interface ReporteClienteNuevoMes {
  anio: number;
  mes: number;
  periodo: string;
  total_clientes_nuevos: number;
}

export interface ReporteMembresiaVencida {
  cliente_id: number;
  cedula: string;
  cliente: string;
  email: string | null;
  telefono: string | null;
  ultima_membresia_id: number;
  ultimo_plan: string;
  fecha_inicio: string;
  fecha_fin: string;
  dias_vencida: number;
}