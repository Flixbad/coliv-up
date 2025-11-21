import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Booking, CreateBookingPayload, Property } from '../models/api.model';

@Injectable({ providedIn: 'root' })
export class ColivingApiService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  listProperties(params?: { city?: string; country?: string }) {
    return this.http.get<Property[]>(`${this.baseUrl}/properties`, { params });
  }

  getProperty(id: number) {
    return this.http.get<Property>(`${this.baseUrl}/properties/${id}`);
  }

  myBookings(): Observable<Booking[]> {
    return this.http.get<Booking[]>(`${this.baseUrl}/bookings`);
  }

  createBooking(payload: CreateBookingPayload): Observable<Booking> {
    return this.http.post<Booking>(`${this.baseUrl}/bookings`, payload);
  }

  getUnitBookings(unitId: number): Observable<Booking[]> {
    return this.http.get<Booking[]>(`${this.baseUrl}/properties/units/${unitId}/bookings`);
  }
}

