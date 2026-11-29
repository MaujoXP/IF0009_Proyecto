import { Component, inject, signal } from '@angular/core';
import { FormField, FormRoot, form, required } from '@angular/forms/signals';
import { MatIconModule } from '@angular/material/icon';
import { Router } from '@angular/router';

import { AuthService, LoginPayload } from '../../shared/services/auth.service';

@Component({
  selector: 'app-login',
  imports: [FormRoot, FormField, MatIconModule],
  templateUrl: './login.html',
  styleUrl: './login.css',
})
export class Login {
  private readonly srvAuth = inject(AuthService);
  private readonly router = inject(Router);

  public readonly cargando = signal(false);
  public readonly mensajeError = signal('');
  public readonly verPassword = signal(false);

  public readonly credenciales = signal<LoginPayload>({
    username: '',
    password: '',
  });

  public readonly frmLogin = form(
    this.credenciales,
    (schema) => {
      required(schema.username, { message: 'El usuario es obligatorio.' });
      required(schema.password, { message: 'La contraseña es obligatoria.' });
    },
    {
      submission: {
        action: async () => {
          this.iniciarSesion();
        },
      },
    }
  );

  public togglePassword(): void {
    this.verPassword.update((v) => !v);
  }

  private iniciarSesion(): void {
    if (this.cargando()) {
      return;
    }

    this.cargando.set(true);
    this.mensajeError.set('');

    this.srvAuth.login(this.credenciales()).subscribe({
      next: (resultado) => {
        this.cargando.set(false);
        if (resultado === true) {
          this.router.navigate(['/dashboard']);
        } else if (resultado === 401) {
          this.mensajeError.set('Usuario o contraseña incorrectos.');
        } else {
          this.mensajeError.set('No se pudo conectar con la API del gimnasio.');
        }
      },
      error: () => {
        this.cargando.set(false);
        this.mensajeError.set('Error inesperado al iniciar sesión.');
      },
    });
  }
}