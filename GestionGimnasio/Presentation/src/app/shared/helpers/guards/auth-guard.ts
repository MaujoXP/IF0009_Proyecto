import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { Roles } from '../../models/roles';
import { AuthService } from '../../services/auth.service';

export const authGuard: CanActivateFn = (route) => {
  const authService = inject(AuthService);
  const router = inject(Router);

  if (!authService.isLoggedIn()) {
    authService.loggout();
    return false;
  }

  const allowedRoles = route.data?.['roles'] as Roles[] | undefined;
  if (allowedRoles && allowedRoles.length > 0) {
    const userRole = authService.userActualS().rol_id as Roles;
    if (!allowedRoles.includes(userRole)) {
      router.navigate(['/error403']);
      return false;
    }
  }

  return true;
};