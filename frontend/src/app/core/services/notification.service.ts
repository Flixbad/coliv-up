import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

export interface AppNotification {
  id: number;
  title: string;
  message?: string | null;
  type: 'info' | 'alert' | 'success' | 'warning';
  read: boolean;
  link?: string | null;
  property?: {
    id: number;
    name: string;
    slug: string;
  } | null;
  createdAt: string;
}

@Injectable({ providedIn: 'root' })
export class NotificationService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  list(read?: boolean): Observable<AppNotification[]> {
    let params = new HttpParams();
    if (read !== undefined) {
      params = params.set('read', read.toString());
    }
    return this.http.get<AppNotification[]>(`${this.baseUrl}/notifications`, { params });
  }

  unreadCount(): Observable<{ count: number }> {
    return this.http.get<{ count: number }>(`${this.baseUrl}/notifications/unread-count`);
  }

  markRead(id: number): Observable<{ message: string }> {
    return this.http.patch<{ message: string }>(`${this.baseUrl}/notifications/${id}/read`, {});
  }

  markAllRead(): Observable<{ message: string }> {
    return this.http.patch<{ message: string }>(`${this.baseUrl}/notifications/read-all`, {});
  }
}

