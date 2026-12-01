import { Routes } from '@angular/router';
import { authGuard } from './guards/auth.guard';

export const routes: Routes = [
  { path: '', redirectTo: 'home', pathMatch: 'full' },
  {
    path: 'login',
    loadComponent: () => import('./login/login.page').then((m) => m.LoginPage),
  },
  {
    path: 'home',
    canActivate: [authGuard],
    loadComponent: () => import('./home/home.page').then((m) => m.HomePage),
  },
  {
    path: 'perfil',
    canActivate: [authGuard],
    loadComponent: () => import('./perfil/perfil.page').then((m) => m.PerfilPage),
  },
  {
    path: 'clases',
    canActivate: [authGuard],
    loadComponent: () => import('./clases/clases.page').then((m) => m.ClasesPage),
  },
  {
    path: 'escaner',
    canActivate: [authGuard],
    loadComponent: () => import('./escaner/escaner.page').then((m) => m.EscanerPage),
  },
];
