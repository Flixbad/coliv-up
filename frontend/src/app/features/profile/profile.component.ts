import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../../environments/environment';
import { UploadService } from '../../core/services/upload.service';

@Component({
  selector: 'app-profile',
  standalone: true,
  imports: [ReactiveFormsModule],
  templateUrl: './profile.component.html',
  styleUrls: ['./profile.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ProfileComponent implements OnInit {
  private readonly auth = inject(AuthService);
  private readonly http = inject(HttpClient);
  private readonly fb = inject(FormBuilder);
  private readonly router = inject(Router);
  private readonly uploadService = inject(UploadService);
  private readonly apiUrl = environment.apiUrl.replace('/api', '');

  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly success = signal<string | null>(null);
  readonly photoFile = signal<File | null>(null);

  readonly form: FormGroup = this.fb.group({
    firstName: ['', Validators.required],
    lastName: ['', Validators.required],
    phone: [''],
    photo: [''],
    password: [''],
    confirmPassword: ['']
  });

  ngOnInit(): void {
    this.loadProfile();
  }

  loadProfile(): void {
    this.loading.set(true);
    this.http.get<any>(`${this.apiUrl}/api/auth/me`).subscribe({
      next: (user) => {
        this.form.patchValue({
          firstName: user.firstName,
          lastName: user.lastName,
          phone: user.phone || '',
          photo: user.photo || ''
        });
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set('Erreur lors du chargement du profil');
        this.loading.set(false);
      }
    });
  }

  onPhotoSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
      this.photoFile.set(input.files[0]);
      this.error.set(null);
    }
  }

  createObjectURL(file: File): string {
    return URL.createObjectURL(file);
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const formValue = this.form.value;
    
    // Vérifier que les mots de passe correspondent si un nouveau mot de passe est fourni
    if (formValue.password && formValue.password !== formValue.confirmPassword) {
      this.error.set('Les mots de passe ne correspondent pas');
      return;
    }

    this.loading.set(true);
    this.error.set(null);
    this.success.set(null);

    // Si une nouvelle photo est sélectionnée, l'uploader d'abord
    const photoFile = this.photoFile();
    if (photoFile) {
      this.uploadService.uploadProfilePhoto(photoFile).subscribe({
        next: (response) => {
          this.updateProfile(formValue, response.url);
        },
        error: (err) => {
          this.error.set(err.error?.message || 'Erreur lors de l\'upload de la photo');
          this.loading.set(false);
        }
      });
    } else {
      this.updateProfile(formValue, formValue.photo || null);
    }
  }

  private updateProfile(formValue: any, photoUrl: string | null): void {
    const payload: any = {
      firstName: formValue.firstName,
      lastName: formValue.lastName,
      phone: formValue.phone || null,
      photo: photoUrl
    };

    if (formValue.password) {
      payload.password = formValue.password;
    }

    this.http.patch(`${this.apiUrl}/api/auth/me`, payload).subscribe({
      next: (user: any) => {
        // Mettre à jour l'utilisateur dans le service
        this.auth.currentUser.set({
          id: user.id,
          email: user.email,
          roles: user.roles,
          photo: user.photo,
          firstName: user.firstName,
          lastName: user.lastName
        });
        // Recharger les infos utilisateur pour avoir toutes les données
        this.auth.getCurrentUser().subscribe();
        this.success.set('Profil mis à jour avec succès');
        this.loading.set(false);
        // Réinitialiser les champs
        this.form.patchValue({ password: '', confirmPassword: '' });
        this.photoFile.set(null);
        // Mettre à jour la photo dans le formulaire
        if (photoUrl) {
          this.form.patchValue({ photo: photoUrl });
        }
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors de la mise à jour');
        this.loading.set(false);
      }
    });
  }
}

