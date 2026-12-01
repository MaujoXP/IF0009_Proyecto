import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import {
  IonButton,
  IonContent,
  IonInput,
  IonItem,
  IonSpinner,
  IonText,
} from '@ionic/angular';
import { AuthService } from '../services/auth.service';

@Component({
  selector: 'app-login',
  templateUrl: './login.page.html',
  styleUrls: ['./login.page.scss'],
  imports: [FormsModule, IonContent, IonItem, IonInput, IonButton, IonText, IonSpinner],
})
export class LoginPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  public username = '';
  public password = '';
  public error = '';
  public cargando = false;

  public entrar(): void {
    if (!this.username.trim() || !this.password) {
      this.error = 'Ingrese usuario y contraseña.';
      return;
    }
    this.error = '';
    this.cargando = true;

    this.auth.login(this.username.trim(), this.password).subscribe({
      next: () => {
        this.cargando = false;
        this.router.navigateByUrl('/home', { replaceUrl: true });
      },
      error: (e) => {
        this.cargando = false;
        this.error =
          e.status === 401 || e.status === 422
            ? 'Usuario o contraseña incorrectos.'
            : 'No se pudo conectar con el servidor.';
      },
    });
  }
}