import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';
import {
  DashboardMetricas,
  ReporteClienteNuevoMes,
  ReporteIngresosResponse,
  ReporteMembresiaActiva,
  ReporteMembresiaVencida,
} from '../models/interfaces';

const API_URL = `${environment.servidor}/reportes`;

@Injectable({
  providedIn: 'root',
})
export class ReportesService {
  private readonly http = inject(HttpClient);

  public getDashboard(): Observable<{ data: DashboardMetricas }> {
    return this.http.get<{ data: DashboardMetricas }>(`${API_URL}/dashboard`);
  }

  public getMembresiasActivas(): Observable<{ data: ReporteMembresiaActiva[]; total: number }> {
    return this.http.get<{ data: ReporteMembresiaActiva[]; total: number }>(
      `${API_URL}/membresias-activas`
    );
  }

  public getIngresosPeriodo(
    fechaInicio: string,
    fechaFin: string
  ): Observable<ReporteIngresosResponse> {
    const params = new HttpParams()
      .set('fecha_inicio', fechaInicio)
      .set('fecha_fin', fechaFin);
    return this.http.get<ReporteIngresosResponse>(`${API_URL}/ingresos-periodo`, { params });
  }

  public getClientesNuevosMes(
    anio: number
  ): Observable<{ data: ReporteClienteNuevoMes[]; anio: number }> {
    const params = new HttpParams().set('anio', String(anio));
    return this.http.get<{ data: ReporteClienteNuevoMes[]; anio: number }>(
      `${API_URL}/clientes-nuevos-mes`,
      { params }
    );
  }

  public getClientesMembresiaVencida(): Observable<{
    data: ReporteMembresiaVencida[];
    total: number;
  }> {
    return this.http.get<{ data: ReporteMembresiaVencida[]; total: number }>(
      `${API_URL}/clientes-membresia-vencida`
    );
  }

  public descargarCsv(
    ruta:
      | 'membresias-activas'
      | 'ingresos-periodo'
      | 'clientes-nuevos-mes'
      | 'clientes-membresia-vencida',
    extraParams: Record<string, string | number> = {}
  ): Observable<Blob> {
    let params = new HttpParams().set('export', 'csv');
    for (const [key, value] of Object.entries(extraParams)) {
      if (value !== '' && value !== null && value !== undefined) {
        params = params.set(key, String(value));
      }
    }
    return this.http.get(`${API_URL}/${ruta}`, {
      params,
      responseType: 'blob',
    });
  }
}