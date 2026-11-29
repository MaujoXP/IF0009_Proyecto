import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, map, of, tap } from 'rxjs';

import { environment } from '../../../environments/environment';
import { TokenResponse, UserSession } from '../models/interfaces';
import { TokenService } from './token.service';

const API_URL = `${environment.servidor}/auth`;

const EMPTY_USER: UserSession = {
  id: 0,
  username: '',
  rol_id: 0,
  rol_nombre: '',
};

export interface LoginPayload {
  username: string;
  password: string;
}

@Injectable({
  providedIn: 'root',
})
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly srvTokens = inject(TokenService);
  private readonly router = inject(Router);

  public readonly userActualS = signal<UserSession>(this.readUserFromToken());
  public readonly sesionActiva = signal<boolean>(this.isLoggedIn());

  private timerExp?: ReturnType<typeof setTimeout>;

  constructor() {
    if (this.isLoggedIn()) {
      this.programarCierre();
    }
  }

  private programarCierre(): void {
    clearTimeout(this.timerExp);
    const ms = Math.max(this.srvTokens.tokenTimeToExp() * 1000 - 1000, 0);
    this.timerExp = setTimeout(() => {
      this.loggout();
    }, ms);
  }

  public login(datos: LoginPayload): Observable<boolean | number> {
    return this.http.post<TokenResponse>(`${API_URL}/login`, datos).pipe(
      tap((tokens) => this.doLogin(tokens)),
      map(() => true),
      catchError((error) => of(error.status ?? 0))
    );
  }

  public loggout(): void {
    const currentId = this.userActualS().id;
    if (this.srvTokens.token && currentId > 0) {
      this.http.delete(`${API_URL}/loggout/${currentId}`).subscribe({
        error: () => {
          // Si el token ya expiró o falló la red, cerramos sesión local igualmente
        },
      });
    }
    this.doLogOut();
  }

  public sesionVencida(): boolean {
    return !!this.srvTokens.token && this.srvTokens.isTokenExpired();
  }

  public isLoggedIn(): boolean {
    return !!this.srvTokens.token && !this.srvTokens.isTokenExpired();
  }

  public doLogin(tokens: TokenResponse): void {
    this.srvTokens.setTokens(tokens);
    this.userActualS.set(this.readUserFromToken());
    this.sesionActiva.set(true);
    this.programarCierre();
  }

  public doLogOut(): void {
    clearTimeout(this.timerExp);
    if (this.srvTokens.token) {
      this.srvTokens.removeTokens();
    }
    this.userActualS.set({ ...EMPTY_USER });
    this.sesionActiva.set(false);
    this.router.navigate(['/login']);
  }

  public refreshSession(): Observable<boolean | number> {
    const current = this.readUserFromToken();
    if (this.isLoggedIn() && current.id > 0 && this.srvTokens.tokenTimeToExp() <= 60) {
      return this.http
        .patch<TokenResponse>(`${API_URL}/refresh-session/${current.id}`, {
          tkRef: this.srvTokens.refreshToken,
        })
        .pipe(
          tap((tokens) => {
            if (this.srvTokens.token) {
              this.doLogin(tokens);
            }
          }),
          map(() => true),
          catchError((error) => of(error.status ?? 0))
        );
    }
    return of(false);
  }

  private readUserFromToken(): UserSession {
    const decoded = this.srvTokens.decodeToken();
    if (!decoded) {
      return { ...EMPTY_USER };
    }
    return {
      id: decoded.sub ?? 0,
      username: decoded.username ?? '',
      rol_id: decoded.rol_id ?? 0,
      rol_nombre: decoded.rol_nombre ?? '',
    };
  }
}
