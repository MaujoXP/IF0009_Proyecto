import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';
import { API_URL } from '../config';

export interface Sesion {
  id: number;
  username: string;
  rol_id: number;
  rol_nombre: string;
}

interface TokenResponse {
  token: string;
  tkRef: string;
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  public readonly sesion = signal<Sesion | null>(this.leerSesion());

  public get token(): string | null {
    return localStorage.getItem('JWT_TOKEN');
  }

  public login(username: string, password: string): Observable<TokenResponse> {
    return this.http
      .post<TokenResponse>(`${API_URL}/auth/login`, { username, password })
      .pipe(
        tap((r) => {
          localStorage.setItem('JWT_TOKEN', r.token);
          localStorage.setItem('REFRESH_TOKEN', r.tkRef);
          this.sesion.set(this.leerSesion());
        })
      );
  }

  public logout(): void {
    const id = this.sesion()?.id;
    if (this.token && id) {
      this.http.delete(`${API_URL}/auth/loggout/${id}`).subscribe({ error: () => {} });
    }
    localStorage.removeItem('JWT_TOKEN');
    localStorage.removeItem('REFRESH_TOKEN');
    this.sesion.set(null);
    this.router.navigateByUrl('/login', { replaceUrl: true });
  }

  public estaLogueado(): boolean {
    const p = this.decodificar();
    return !!p && (!p.exp || p.exp * 1000 > Date.now());
  }

  private decodificar(): any | null {
    const t = this.token;
    if (!t) return null;
    try {
      const base64 = t.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
      return JSON.parse(atob(base64));
    } catch {
      return null;
    }
  }

  private leerSesion(): Sesion | null {
    const p = this.decodificar();
    if (!p) return null;
    return {
      id: Number(p.sub ?? 0),
      username: p.username ?? '',
      rol_id: Number(p.rol_id ?? 0),
      rol_nombre: p.rol_nombre ?? '',
    };
  }
}