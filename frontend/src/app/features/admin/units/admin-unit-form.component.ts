import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AdminApiService, CreateUnitPayload } from '../../../core/services/admin-api.service';
import { Property } from '../../../core/models/api.model';

@Component({
  selector: 'app-admin-unit-form',
  standalone: true,
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './admin-unit-form.component.html',
  styleUrls: ['./admin-unit-form.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class AdminUnitFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly adminApi = inject(AdminApiService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  readonly isEdit = signal(false);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly properties = signal<Property[]>([]);

  readonly form = this.fb.nonNullable.group({
    propertyId: [0, [Validators.required, Validators.min(1)]],
    label: ['', Validators.required],
    floorArea: [0, [Validators.required, Validators.min(0)]],
    bedrooms: [0, [Validators.required, Validators.min(0)]],
    bathrooms: [0, [Validators.required, Validators.min(0)]],
    monthlyRent: ['0', Validators.required],
    status: ['available', Validators.required],
    photos: this.fb.nonNullable.array<string>([])
  });

  ngOnInit(): void {
    this.loadProperties();

    const id = this.route.snapshot.paramMap.get('id');
    if (id && id !== 'new') {
      this.isEdit.set(true);
      this.loadUnit(Number(id));
    }
  }

  loadProperties(): void {
    this.adminApi.listProperties().subscribe({
      next: (data) => this.properties.set(data),
      error: () => this.error.set('Erreur lors du chargement des propriétés')
    });
  }

  loadUnit(id: number): void {
    this.loading.set(true);
    this.adminApi.getUnit(id).subscribe({
      next: (unit) => {
        this.form.patchValue({
          propertyId: unit.property?.id || 0,
          label: unit.label,
          floorArea: unit.floorArea,
          bedrooms: unit.bedrooms,
          bathrooms: unit.bathrooms,
          monthlyRent: unit.monthlyRent,
          status: unit.status,
          photos: unit.photos
        });
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du chargement');
        this.loading.set(false);
      }
    });
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    const payload: CreateUnitPayload = this.form.getRawValue();

    const id = this.route.snapshot.paramMap.get('id');
    const obs = this.isEdit()
      ? this.adminApi.updateUnit(Number(id!), payload)
      : this.adminApi.createUnit(payload);

    obs.subscribe({
      next: () => {
        this.loading.set(false);
        this.router.navigate(['/admin/units']);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors de l\'enregistrement');
        this.loading.set(false);
      }
    });
  }
}

