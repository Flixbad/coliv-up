import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

export interface SearchHistoryItem {
  id: number;
  city?: string | null;
  country?: string | null;
  minPrice?: number | null;
  maxPrice?: number | null;
  minBedrooms?: number | null;
  minFloorArea?: number | null;
  amenities?: string[] | null;
  createdAt: string;
}

export interface CreateSearchHistoryPayload {
  city?: string;
  country?: string;
  minPrice?: number;
  maxPrice?: number;
  minBedrooms?: number;
  minFloorArea?: number;
  amenities?: string[];
}

@Injectable({ providedIn: 'root' })
export class SearchHistoryService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  list(): Observable<SearchHistoryItem[]> {
    return this.http.get<SearchHistoryItem[]>(`${this.baseUrl}/search-history`);
  }

  create(payload: CreateSearchHistoryPayload): Observable<{ id: number; message: string }> {
    return this.http.post<{ id: number; message: string }>(
      `${this.baseUrl}/search-history`,
      payload
    );
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.baseUrl}/search-history/${id}`);
  }
}

