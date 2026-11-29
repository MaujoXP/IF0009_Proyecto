import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { finalize } from 'rxjs';
import { AuthService } from '../../services/auth.service';

export const refreshInterceptor: HttpInterceptorFn = (req, next) => {
  const srvAuth = inject(AuthService);

  if (req.url.includes('/auth/refresh-session') || req.url.includes('/auth/loggout')) {
    return next(req);
  }

  return next(req).pipe(
    finalize(() => {
      if (srvAuth.sesionVencida()) {
        srvAuth.loggout();
      } else if (srvAuth.isLoggedIn()) {
        srvAuth.refreshSession().subscribe();
      }
    })
  );
};