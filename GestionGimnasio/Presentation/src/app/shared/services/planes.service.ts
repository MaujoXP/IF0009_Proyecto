import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';
import { PlanItem } from '../models/interfaces';

const API_URL = `${environment.servidor}/planes`;

export interface PlanesFilterResponse {
  data: PlanItem[];
  pagination: { offset: number; limit: number; total: number };
}

export interface PlanPayload {
  nombre: string;
  descripcion?: string;
  duracion_dias: number;
  precio: number;
  activo?: boolean;
}

@Injectable({
  providedIn: 'root',
})
export class PlanesService {
  private readonly http = inject(HttpClient);

  public filter(
    offset: number,
    limit: number,
    nombre = ''
  ): Observable<PlanesFilterResponse> {
    let params = new HttpParams();
    if (nombre.trim()) {
      params = params.set('nombre', nombre.trim());
    }
    return this.http.get<PlanesFilterResponse>(`${API_URL}/filter/${offset}/${limit}`, {
      params,
    });
  }

  public getAll(): Observable<{ data: PlanItem[] }> {
    return this.http.get<{ data: PlanItem[] }>(API_URL);
  }

  public create(payload: PlanPayload): Observable<{ data: PlanItem }> {
    return this.http.post<{ data: PlanItem }>(API_URL, payload);
  }

  public update(id: number, payload: Partial<PlanPayload>): Observable<{ data: PlanItem }> {
    return this.http.put<{ data: PlanItem }>(`${API_URL}/${id}`, payload);
  }

  public delete(id: number): Observable<{ message?: string }> {
    return this.http.delete<{ message?: string }>(`${API_URL}/${id}`);
  }
}