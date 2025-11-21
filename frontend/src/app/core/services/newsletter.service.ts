import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

export interface NewsletterSubscriptionResponse {
  message: string;
  subscribed: boolean;
}

@Injectable({
  providedIn: 'root'
})
export class NewsletterService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl.replace('/api', '');

  subscribe(email: string): Observable<NewsletterSubscriptionResponse> {
    return this.http.post<NewsletterSubscriptionResponse>(`${this.baseUrl}/api/newsletter/subscribe`, { email });
  }
}

