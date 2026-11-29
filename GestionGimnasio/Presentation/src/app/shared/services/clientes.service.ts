import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';
import { ClienteItem } from '../models/interfaces';

const API_URL = `${environment.servidor}/clientes`;

export interface ClientesFilterResponse {
  data: ClienteItem[];
  pagination: {
    offset: number;
    limit: number;
    total: number;
  };
}

export interface ClienteCreatePayload {
  cedula: string;
  nombre_completo: string;
  email?: string;
  telefono?: string;
  fecha_nacimiento: string;
  username: string;
  password: string;
}

export interface ClienteUpdatePayload {
  nombre_completo?: string;
  email?: string;
  telefono?: string;
  fecha_nacimiento?: string;
  activo?: boolean;
}

@Injectable({
  providedIn: 'root',
})
export class ClientesService {
  private readonly http = inject(HttpClient);

  public filter(
    offset: number,
    limit: number,
    filtros: { nombre?: string; cedula?: string; activo?: string } = {}
  ): Observable<ClientesFilterResponse> {
    let params = new HttpParams();
    if (filtros.nombre?.trim()) {
      params = params.set('nombre', filtros.nombre.trim());
    }
    if (filtros.cedula?.trim()) {
      params = params.set('cedula', filtros.cedula.trim());
    }
    if (filtros.activo !== undefined && filtros.activo !== '') {
      params = params.set('activo', filtros.activo);
    }
    return this.http.get<ClientesFilterResponse>(`${API_URL}/filter/${offset}/${limit}`, {
      params,
    });
  }

  public getAll(): Observable<{ data: ClienteItem[] }> {
    return this.http.get<{ data: ClienteItem[] }>(API_URL);
  }

  public create(payload: ClienteCreatePayload): Observable<{ data: ClienteItem; message?: string }> {
    return this.http.post<{ data: ClienteItem; message?: string }>(API_URL, payload);
  }

  public update(
    id: number,
    payload: ClienteUpdatePayload
  ): Observable<{ data: ClienteItem; message?: string }> {
    return this.http.put<{ data: ClienteItem; message?: string }>(`${API_URL}/${id}`, payload);
  }

  public delete(id: number): Observable<{ message?: string }> {
    return this.http.delete<{ message?: string }>(`${API_URL}/${id}`);
  }
}