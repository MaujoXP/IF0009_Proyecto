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
    path: 'clientes',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador] },
    loadComponent: () =>
      import('./components/clientes-component/clientes-component').then(
        (m) => m.ClientesComponent
      ),
  },
  {
    path: 'membresias',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador] },
    loadComponent: () =>
      import('./components/membresias-component/membresias-component').then(
        (m) => m.MembresiasComponent
      ),
  },
  {
    path: 'planes',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente] },
    loadComponent: () =>
      import('./components/planes-component/planes-component').then((m) => m.PlanesComponent),
  },
  {
    path: 'pagos',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin] },
    loadComponent: () =>
      import('./components/pagos-component/pagos-component').then((m) => m.PagosComponent),
  },
  {
    path: 'clases',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente] },
    loadComponent: () =>
      import('./components/clases-component/clases-component').then((m) => m.ClasesComponent),
  },
  {
    path: 'asistencias',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador] },
    loadComponent: () =>
      import('./components/asistencias-component/asistencias-component').then(
        (m) => m.AsistenciasComponent
      ),
  },
  {
    path: 'usuarios',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin] },
    loadComponent: () =>
      import('./components/usuarios-component/usuarios-component').then(
        (m) => m.UsuariosComponent
      ),
  },
  {
    path: 'reportes',
    canActivate: [authGuard],
    data: { roles: [Roles.Admin, Roles.Entrenador] },
    loadComponent: () =>
      import('./components/reportes-component/reportes-component').then(
        (m) => m.ReportesComponent
      ),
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