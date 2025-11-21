import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { forkJoin, of } from 'rxjs';
import { ProprietaireApiService } from '../../../core/services/proprietaire-api.service';
import { CreatePropertyPayload } from '../../../core/services/admin-api.service';
import { UploadService } from '../../../core/services/upload.service';

@Component({
  selector: 'app-proprietaire-property-form',
  standalone: true,
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './proprietaire-property-form.component.html',
  styleUrls: ['./proprietaire-property-form.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ProprietairePropertyFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly api = inject(ProprietaireApiService);
  private readonly uploadService = inject(UploadService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  readonly isEdit = signal(false);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly propertyPhotos = signal<File[]>([]);
  readonly unitPhotos = signal<File[]>([]);
  readonly uploadedPropertyPhotos = signal<string[]>([]);
  readonly uploadedUnitPhotos = signal<string[]>([]);

  readonly availableAmenities = [
    { id: 'wifi', label: 'WiFi haut débit', icon: '📶' },
    { id: 'lave-linge', label: 'Lave-linge', icon: '🧺' },
    { id: 'lave-vaisselle', label: 'Lave-vaisselle', icon: '🍽️' },
    { id: 'parking', label: 'Parking', icon: '🚗' },
    { id: 'ascenseur', label: 'Ascenseur', icon: '🛗' },
    { id: 'climatisation', label: 'Climatisation', icon: '❄️' },
    { id: 'chauffage', label: 'Chauffage', icon: '🔥' },
    { id: 'balcon', label: 'Balcon/Terrasse', icon: '🌳' },
    { id: 'securite', label: 'Sécurité 24/7', icon: '🔒' },
    { id: 'gym', label: 'Salle de sport', icon: '💪' },
    { id: 'coworking', label: 'Espace coworking', icon: '💼' },
    { id: 'lave-vaisselle-commun', label: 'Lave-vaisselle commun', icon: '🍽️' },
    { id: 'cuisine-equipee', label: 'Cuisine équipée', icon: '👨‍🍳' },
    { id: 'laverie', label: 'Laverie', icon: '🧺' },
    { id: 'meuble', label: 'Entièrement meublé', icon: '🛋️' }
  ];

  readonly form = this.fb.nonNullable.group({
    name: ['', Validators.required],
    description: ['', Validators.required],
    address: ['', Validators.required],
    city: ['', Validators.required],
    country: ['', Validators.required],
    maxOccupancy: [1, [Validators.required, Validators.min(1)]],
    amenities: this.fb.nonNullable.array<string>([]),
    photos: [''],
    unitsCount: [0, [Validators.min(0)]],
    unitLabelPrefix: ['Unité'],
    defaultFloorArea: [25.0],
    defaultBedrooms: [1],
    defaultBathrooms: [1],
    defaultMonthlyRent: ['1000.00'],
    unitPhotos: ['']
  });

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (id && id !== 'new') {
      this.isEdit.set(true);
      this.loadProperty(Number(id));
    }
  }

  loadProperty(id: number): void {
    this.loading.set(true);
    this.api.getProperty(id).subscribe({
      next: (property) => {
        // Réinitialiser le tableau d'amenities
        const amenitiesArray = this.form.get('amenities') as any;
        amenitiesArray.clear();
        if (property.amenities && property.amenities.length > 0) {
          property.amenities.forEach(amenity => amenitiesArray.push(this.fb.control(amenity)));
        }

        this.form.patchValue({
          name: property.name,
          description: property.description,
          address: property.address,
          city: property.city,
          country: property.country,
          maxOccupancy: property.maxOccupancy
        });
        
        // Charger les photos existantes pour l'édition
        if (property.photos && property.photos.length > 0) {
          this.uploadedPropertyPhotos.set(property.photos);
        }
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du chargement');
        this.loading.set(false);
      }
    });
  }

  onPropertyPhotosSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files) {
      const files = Array.from(input.files);
      this.propertyPhotos.set(files);
      this.error.set(null);
    }
  }

  onUnitPhotosSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (input.files) {
      const files = Array.from(input.files);
      this.unitPhotos.set(files);
      this.error.set(null);
    }
  }

  removePropertyPhoto(index: number): void {
    const photos = this.propertyPhotos();
    photos.splice(index, 1);
    this.propertyPhotos.set([...photos]);
  }

  removeUnitPhoto(index: number): void {
    const photos = this.unitPhotos();
    photos.splice(index, 1);
    this.unitPhotos.set([...photos]);
  }

  createObjectURL(file: File): string {
    return URL.createObjectURL(file);
  }

  toggleAmenity(amenityId: string, event: Event): void {
    const checked = (event.target as HTMLInputElement).checked;
    const amenitiesArray = this.form.get('amenities') as any;
    
    if (checked) {
      amenitiesArray.push(this.fb.control(amenityId));
    } else {
      const index = amenitiesArray.value.indexOf(amenityId);
      if (index > -1) {
        amenitiesArray.removeAt(index);
      }
    }
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }


    this.loading.set(true);
    this.error.set(null);

    const formValue = this.form.getRawValue();

    // Upload des photos de propriété
    const propertyPhotos$ = !this.isEdit() && this.propertyPhotos().length > 0
      ? this.uploadService.uploadPropertyImages(this.propertyPhotos())
      : of({ urls: this.uploadedPropertyPhotos() || [] });

    // Upload des photos d'unités si nécessaire
    const unitPhotos$ = formValue.unitsCount > 0 && this.unitPhotos().length > 0
      ? this.uploadService.uploadUnitImages(this.unitPhotos())
      : of({ urls: this.uploadedUnitPhotos() || [] });

    forkJoin([propertyPhotos$, unitPhotos$]).subscribe({
      next: ([propertyResult, unitResult]) => {
        const payload: CreatePropertyPayload = {
          ...formValue,
          amenities: this.form.value.amenities || [],
          photos: propertyResult.urls,
          unitsCount: formValue.unitsCount || 0,
          unitPhotos: unitResult.urls
        };

        const id = this.route.snapshot.paramMap.get('id');
        const obs = this.isEdit()
          ? this.api.updateProperty(Number(id!), payload)
          : this.api.createProperty(payload);

        obs.subscribe({
          next: () => {
            this.loading.set(false);
            this.router.navigate(['/proprietaire/properties']);
          },
          error: (err) => {
            this.error.set(err.error?.message || 'Erreur lors de l\'enregistrement');
            this.loading.set(false);
          }
        });
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors de l\'upload des images');
        this.loading.set(false);
      }
    });
  }
}

