import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { AuthService } from '../services/auth.service';

export const jwtInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const token = auth.getToken();

  if (token && req.url.includes('/api/')) {
    // Ne pas modifier les headers pour les FormData (upload de fichiers)
    // Le navigateur définit automatiquement Content-Type avec boundary pour FormData
    const headers: Record<string, string> = {
      Authorization: `Bearer ${token}`
    };

    // Ne pas définir Content-Type pour FormData, laisser le navigateur le faire
    if (!(req.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
    }

    req = req.clone({
      setHeaders: headers
    });
  }

  return next(req);
};

