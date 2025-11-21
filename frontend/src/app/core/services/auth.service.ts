import { HttpClient } from '@angular/common/http';
import { inject, Injectable, signal } from '@angular/core';
import { catchError, map, Observable, of, switchMap, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { LoginResponse } from '../models/api.model';

const STORAGE_KEY = 'coliving_auth_token';
const STORAGE_USER_KEY = 'coliving_auth_user';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl.replace('/api', '');

  readonly currentUser = signal<LoginResponse['user'] | null>(null);

  constructor() {
    const cachedToken = window.localStorage.getItem(STORAGE_KEY);
    const cachedUser = window.localStorage.getItem(STORAGE_USER_KEY);
    if (cachedToken && cachedUser) {
      this.currentUser.set(JSON.parse(cachedUser));
    }
  }

  getToken(): string | null {
    return window.localStorage.getItem(STORAGE_KEY);
  }

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http
      .post<{ token: string }>(`${this.baseUrl}/api/login`, { email, password })
      .pipe(
        tap((response) => {
          if (response.token) {
            window.localStorage.setItem(STORAGE_KEY, response.token);
          }
        }),
        // Récupérer les infos utilisateur après avoir obtenu le token
        switchMap(() => {
          return this.getCurrentUser().pipe(
            map((user) => ({
              token: this.getToken() || '',
              user: user!
            }))
          );
        })
      );
  }

  register(email: string, password: string, firstName: string, lastName: string): Observable<LoginResponse> {
    return this.http
      .post<{ id: number; email: string }>(`${this.baseUrl}/api/auth/register`, {
        email,
        password,
        firstName,
        lastName
      })
      .pipe(
        // Après inscription, se connecter automatiquement
        switchMap(() => this.login(email, password))
      );
  }

  getCurrentUser(): Observable<LoginResponse['user'] | null> {
    const token = this.getToken();
    if (!token) {
      return of(null);
    }

    return this.http.get<LoginResponse['user']>(`${this.baseUrl}/api/auth/me`).pipe(
      tap((user) => {
        this.currentUser.set(user);
        window.localStorage.setItem(STORAGE_USER_KEY, JSON.stringify(user));
      }),
      catchError(() => {
        this.logout();
        return of(null);
      })
    );
  }

  logout(): void {
    this.currentUser.set(null);
    window.localStorage.removeItem(STORAGE_KEY);
    window.localStorage.removeItem(STORAGE_USER_KEY);
  }

  isAuthenticated(): boolean {
    return !!this.getToken() && !!this.currentUser();
  }

  isAdmin(): boolean {
    const user = this.currentUser();
    return user?.roles?.includes('ROLE_ADMIN') ?? false;
  }

  isProprietaire(): boolean {
    const user = this.currentUser();
    return user?.roles?.includes('ROLE_PROPRIETAIRE') ?? false;
  }
}

