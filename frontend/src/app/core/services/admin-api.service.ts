import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Booking, Property, Unit } from '../models/api.model';

export interface CreatePropertyPayload {
  name: string;
  description: string;
  address: string;
  city: string;
  country: string;
  maxOccupancy: number;
  amenities: string[];
  photos?: string[];
  latitude?: number;
  longitude?: number;
  unitsCount?: number;
  unitLabelPrefix?: string;
  defaultFloorArea?: number;
  defaultBedrooms?: number;
  defaultBathrooms?: number;
  defaultMonthlyRent?: string;
  unitPhotos?: string[];
}

export interface CreateUnitPayload {
  propertyId: number;
  label: string;
  floorArea: number;
  bedrooms: number;
  bathrooms: number;
  monthlyRent: string;
  status: string;
  photos: string[];
}

export interface UpdateBookingStatusPayload {
  status: 'pending' | 'confirmed' | 'cancelled' | 'completed';
}

@Injectable({ providedIn: 'root' })
export class AdminApiService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  // Properties
  listProperties(): Observable<Property[]> {
    return this.http.get<Property[]>(`${this.baseUrl}/admin/properties`);
  }

  getProperty(id: number): Observable<Property> {
    return this.http.get<Property>(`${this.baseUrl}/admin/properties/${id}`);
  }

  createProperty(payload: CreatePropertyPayload): Observable<Property> {
    return this.http.post<Property>(`${this.baseUrl}/admin/properties`, payload);
  }

  updateProperty(id: number, payload: Partial<CreatePropertyPayload>): Observable<Property> {
    return this.http.patch<Property>(`${this.baseUrl}/admin/properties/${id}`, payload);
  }

  deleteProperty(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/admin/properties/${id}`);
  }

  // Units
  listUnits(propertyId?: number): Observable<Unit[]> {
    const options = propertyId ? { params: { propertyId: propertyId.toString() } } : {};
    return this.http.get<Unit[]>(`${this.baseUrl}/admin/units`, options);
  }

  getUnit(id: number): Observable<Unit> {
    return this.http.get<Unit>(`${this.baseUrl}/admin/units/${id}`);
  }

  createUnit(payload: CreateUnitPayload): Observable<Unit> {
    return this.http.post<Unit>(`${this.baseUrl}/admin/units`, payload);
  }

  updateUnit(id: number, payload: Partial<CreateUnitPayload>): Observable<Unit> {
    return this.http.patch<Unit>(`${this.baseUrl}/admin/units/${id}`, payload);
  }

  deleteUnit(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/admin/units/${id}`);
  }

  // Bookings
  listBookings(status?: string): Observable<Booking[]> {
    const options = status ? { params: { status } } : {};
    return this.http.get<Booking[]>(`${this.baseUrl}/admin/bookings`, options);
  }

  getBooking(id: number): Observable<Booking> {
    return this.http.get<Booking>(`${this.baseUrl}/admin/bookings/${id}`);
  }

  updateBookingStatus(id: number, payload: UpdateBookingStatusPayload): Observable<Booking> {
    return this.http.patch<Booking>(`${this.baseUrl}/admin/bookings/${id}/status`, payload);
  }

  deleteBooking(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/admin/bookings/${id}`);
  }
}

