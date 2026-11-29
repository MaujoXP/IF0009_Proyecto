import { Component, computed, inject, signal } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';

import { Roles } from './shared/models/roles';
import { AuthService } from './shared/services/auth.service';

interface NavItem {
  label: string;
  route: string;
  icon: string;
  roles: Roles[];
}

type Tema = 'dark' | 'light';
const THEME_STORAGE_KEY = 'GYM_THEME';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink, RouterLinkActive, MatIconModule],
  templateUrl: './app.html',
  styleUrl: './app.css',
})
export class App {
  public readonly srvAuth = inject(AuthService);
  public readonly menuMovilAbierto = signal(false);
  public readonly tema = signal<Tema>(this.leerTemaGuardado());

  private readonly navItems: NavItem[] = [
    {
      label: 'Dashboard',
      route: '/dashboard',
      icon: 'dashboard',
      roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente],
    },
    {
      label: 'Socios',
      route: '/clientes',
      icon: 'groups',
      roles: [Roles.Admin, Roles.Entrenador],
    },
    {
      label: 'Membresías',
      route: '/membresias',
      icon: 'card_membership',
      roles: [Roles.Admin, Roles.Entrenador],
    },
    {
      label: 'Planes',
      route: '/planes',
      icon: 'workspace_premium',
      roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente],
    },
    {
      label: 'Pagos',
      route: '/pagos',
      icon: 'payments',
      roles: [Roles.Admin],
    },
    {
      label: 'Clases',
      route: '/clases',
      icon: 'fitness_center',
      roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente],
    },
    {
      label: 'Asistencias QR',
      route: '/asistencias',
      icon: 'qr_code_scanner',
      roles: [Roles.Admin, Roles.Entrenador],
    },
    {
      label: 'Usuarios',
      route: '/usuarios',
      icon: 'manage_accounts',
      roles: [Roles.Admin],
    },
    {
      label: 'Reportes',
      route: '/reportes',
      icon: 'bar_chart',
      roles: [Roles.Admin, Roles.Entrenador],
    },
  ];

  public readonly menuVisible = computed(() => {
    const rol = this.srvAuth.userActualS().rol_id as Roles;
    return this.navItems.filter((item) => item.roles.includes(rol));
  });

  constructor() {
    this.aplicarTema(this.tema());
  }

  public toggleTema(): void {
    const siguiente: Tema = this.tema() === 'dark' ? 'light' : 'dark';
    this.tema.set(siguiente);
    localStorage.setItem(THEME_STORAGE_KEY, siguiente);
    this.aplicarTema(siguiente);
  }

  public toggleMenuMovil(): void {
    this.menuMovilAbierto.update((v) => !v);
  }

  public cerrarMenuMovil(): void {
    this.menuMovilAbierto.set(false);
  }

  public cerrarSesion(): void {
    this.cerrarMenuMovil();
    this.srvAuth.loggout();
  }

  private leerTemaGuardado(): Tema {
    return localStorage.getItem(THEME_STORAGE_KEY) === 'light' ? 'light' : 'dark';
  }

  private aplicarTema(tema: Tema): void {
    document.documentElement.setAttribute('data-theme', tema);
  }
}