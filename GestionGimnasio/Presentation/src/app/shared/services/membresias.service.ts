import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';
import { MembresiaItem } from '../models/interfaces';

const API_URL = `${environment.servidor}/membresias`;

export interface MembresiasFilterResponse {
  data: MembresiaItem[];
  pagination: { offset: number; limit: number; total: number };
}

export interface AsignarMembresiaPayload {
  cliente_id: number;
  plan_id: number;
  fecha_inicio?: string;
  metodo_pago: 'Efectivo' | 'Tarjeta' | 'Transferencia' | 'SINPE Móvil';
  referencia?: string;
}

@Injectable({
  providedIn: 'root',
})
export class MembresiasService {
  private readonly http = inject(HttpClient);

  public filter(
    offset: number,
    limit: number,
    filtros: { estado?: string; q?: string } = {}
  ): Observable<MembresiasFilterResponse> {
    let params = new HttpParams();
    if (filtros.estado) {
      params = params.set('estado', filtros.estado);
    }
    if (filtros.q?.trim()) {
      params = params.set('q', filtros.q.trim());
    }
    return this.http.get<MembresiasFilterResponse>(`${API_URL}/filter/${offset}/${limit}`, {
      params,
    });
  }

  public getAll(): Observable<{ data: MembresiaItem[] }> {
    return this.http.get<{ data: MembresiaItem[] }>(API_URL);
  }

  public asignarConPago(payload: AsignarMembresiaPayload): Observable<{ message?: string }> {
    return this.http.post<{ message?: string }>(`${API_URL}/asignar`, payload);
  }

  public update(
    id: number,
    payload: Partial<Pick<MembresiaItem, 'plan_id' | 'fecha_inicio' | 'fecha_fin' | 'estado'>>
  ): Observable<{ message?: string }> {
    return this.http.put<{ message?: string }>(`${API_URL}/${id}`, payload);
  }

  public actualizarVencidas(): Observable<{ message?: string; actualizadas?: number }> {
    return this.http.post<{ message?: string; actualizadas?: number }>(
      `${API_URL}/vencidas/actualizar`,
      {}
    );
  }

  public delete(id: number): Observable<{ message?: string }> {
    return this.http.delete<{ message?: string }>(`${API_URL}/${id}`);
  }
}