import { Injectable } from '@angular/core';
import { JwtHelperService } from '@auth0/angular-jwt';
import { DecodedToken, TokenResponse } from '../models/interfaces';

@Injectable({
  providedIn: 'root',
})
export class TokenService {
  private readonly JWT_TOKEN = 'JWT_TOKEN';
  private readonly REFRESH_TOKEN = 'REFRESH_TOKEN';
  private readonly helper = new JwtHelperService();

  public setToken(token: string): void {
    localStorage.setItem(this.JWT_TOKEN, token);
  }

  public setRefreshToken(token: string): void {
    localStorage.setItem(this.REFRESH_TOKEN, token);
  }

  public setTokens(tokens: Pick<TokenResponse, 'token' | 'tkRef'>): void {
    this.setToken(tokens.token);
    this.setRefreshToken(tokens.tkRef);
  }

  public get token(): string | null {
    return localStorage.getItem(this.JWT_TOKEN);
  }

  public get refreshToken(): string | null {
    return localStorage.getItem(this.REFRESH_TOKEN);
  }

  public removeTokens(): void {
    localStorage.removeItem(this.JWT_TOKEN);
    localStorage.removeItem(this.REFRESH_TOKEN);
  }

  public decodeToken(): DecodedToken | null {
    const raw = this.token;
    if (!raw) {
      return null;
    }
    try {
      return this.helper.decodeToken<DecodedToken>(raw);
    } catch {
      return null;
    }
  }

  public isTokenExpired(): boolean {
    const raw = this.token;
    if (!raw) {
      return true;
    }
    try {
      return this.helper.isTokenExpired(raw);
    } catch {
      return true;
    }
  }

  public tokenTimeToExp(): number {
    const decoded = this.decodeToken();
    if (!decoded?.exp) {
      return 0;
    }
    return decoded.exp - Date.now() / 1000;
  }
}