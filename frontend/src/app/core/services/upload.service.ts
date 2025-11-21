import { HttpClient, HttpEvent, HttpEventType } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';

export interface UploadResponse {
  message: string;
  urls: string[];
  count: number;
}

@Injectable({ providedIn: 'root' })
export class UploadService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl.replace('/api', '');

  uploadPropertyImages(files: File[]): Observable<UploadResponse> {
    const formData = new FormData();
    files.forEach((file) => {
      formData.append('images', file);
    });

    return this.http.post<UploadResponse>(`${this.baseUrl}/api/upload/images`, formData);
  }

  uploadUnitImages(files: File[]): Observable<UploadResponse> {
    const formData = new FormData();
    files.forEach((file) => {
      formData.append('images', file);
    });

    return this.http.post<UploadResponse>(`${this.baseUrl}/api/upload/unit-images`, formData);
  }

  uploadProfilePhoto(file: File): Observable<{ message: string; url: string }> {
    const formData = new FormData();
    formData.append('photo', file);
    return this.http.post<{ message: string; url: string }>(`${this.baseUrl}/api/upload/profile-photo`, formData);
  }
}

