import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Booking, Property } from '../models/api.model';
import { CreatePropertyPayload } from './admin-api.service';

@Injectable({ providedIn: 'root' })
export class ProprietaireApiService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  listProperties(): Observable<Property[]> {
    return this.http.get<Property[]>(`${this.baseUrl}/proprietaire/properties`);
  }

  getProperty(id: number): Observable<Property> {
    return this.http.get<Property>(`${this.baseUrl}/proprietaire/properties/${id}`);
  }

  createProperty(payload: CreatePropertyPayload): Observable<Property> {
    return this.http.post<Property>(`${this.baseUrl}/proprietaire/properties`, payload);
  }

  updateProperty(id: number, payload: Partial<CreatePropertyPayload>): Observable<Property> {
    return this.http.patch<Property>(`${this.baseUrl}/proprietaire/properties/${id}`, payload);
  }

  deleteProperty(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/proprietaire/properties/${id}`);
  }

  // Bookings
  listBookings(status?: string): Observable<Booking[]> {
    const params = status ? { status } : undefined;
    return this.http.get<Booking[]>(`${this.baseUrl}/proprietaire/bookings`, params ? { params } : {});
  }

  getBooking(id: number): Observable<Booking> {
    return this.http.get<Booking>(`${this.baseUrl}/proprietaire/bookings/${id}`);
  }

  acceptBooking(id: number): Observable<Booking> {
    return this.http.patch<Booking>(`${this.baseUrl}/proprietaire/bookings/${id}/accept`, {});
  }

  rejectBooking(id: number): Observable<Booking> {
    return this.http.patch<Booking>(`${this.baseUrl}/proprietaire/bookings/${id}/reject`, {});
  }
}

