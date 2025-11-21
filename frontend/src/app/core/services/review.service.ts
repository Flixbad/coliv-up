import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

export interface Review {
  id: number;
  propertyId: number;
  tenant: {
    id: number;
    firstName: string;
    lastName: string;
    photo?: string;
  };
  rating: number;
  cleanlinessRating: number;
  locationRating: number;
  valueRating: number;
  comment: string;
  photos?: string[];
  ownerResponse?: string;
  ownerResponseDate?: string;
  approved: boolean;
  createdAt: string;
}

export interface ReviewsResponse {
  reviews: Review[];
  averageRating: number;
  totalReviews: number;
}

export interface CreateReviewPayload {
  propertyId: number;
  rating: number;
  cleanlinessRating: number;
  locationRating: number;
  valueRating: number;
  comment: string;
  photos?: string[];
}

export interface OwnerResponsePayload {
  response: string;
}

@Injectable({ providedIn: 'root' })
export class ReviewService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  getPropertyReviews(propertyId: number): Observable<ReviewsResponse> {
    return this.http.get<ReviewsResponse>(`${this.baseUrl}/reviews/property/${propertyId}`);
  }

  createReview(payload: CreateReviewPayload): Observable<{ message: string; review: Review }> {
    return this.http.post<{ message: string; review: Review }>(`${this.baseUrl}/reviews`, payload);
  }

  addOwnerResponse(reviewId: number, payload: OwnerResponsePayload): Observable<{ message: string; review: Review }> {
    return this.http.post<{ message: string; review: Review }>(`${this.baseUrl}/reviews/${reviewId}/response`, payload);
  }
}

