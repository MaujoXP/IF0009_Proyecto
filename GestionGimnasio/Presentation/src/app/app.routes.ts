import { Routes } from '@angular/router';
import { authGuard } from './shared/helpers/guards/auth-guard';
import { Roles } from './shared/models/roles';

export const routes: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  {
    path: 'login',
    loadComponent: () => import('./components/login/login').then((m) => m.Login),
  },
  {
    path: 'dashboard',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente] },
    loadComponent: () => import('./components/dashboard/dashboard').then((m) => m.Dashboard),
  },
  {
    path: 'error403',
    loadComponent: () =>
      import('./components/error403-component/error403-component').then(
        (m) => m.Error403Component
      ),
  },
  {
    path: '**',
    loadComponent: () =>
      import('./components/error404-component/error404-component').then(
        (m) => m.Error404Component
      ),
  },
];