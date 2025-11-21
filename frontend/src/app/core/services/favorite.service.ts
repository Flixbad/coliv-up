import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Property } from '../models/api.model';

export interface Favorite {
  id: number;
  property: Property;
  createdAt: string;
}

@Injectable({ providedIn: 'root' })
export class FavoriteService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  list(): Observable<Favorite[]> {
    return this.http.get<Favorite[]>(`${this.baseUrl}/favorites`);
  }

  toggle(propertyId: number): Observable<{ message: string; isFavorite: boolean }> {
    return this.http.post<{ message: string; isFavorite: boolean }>(
      `${this.baseUrl}/favorites/${propertyId}`,
      {}
    );
  }

  remove(propertyId: number): Observable<{ message: string; isFavorite: boolean }> {
    return this.http.delete<{ message: string; isFavorite: boolean }>(
      `${this.baseUrl}/favorites/${propertyId}`
    );
  }

  check(propertyId: number): Observable<{ isFavorite: boolean }> {
    return this.http.get<{ isFavorite: boolean }>(`${this.baseUrl}/favorites/check/${propertyId}`);
  }
}

