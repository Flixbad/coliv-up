import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminApiService } from '../../../core/services/admin-api.service';
import { Property } from '../../../core/models/api.model';

@Component({
  selector: 'app-admin-properties',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './admin-properties.component.html',
  styleUrls: ['./admin-properties.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class AdminPropertiesComponent implements OnInit {
  private readonly adminApi = inject(AdminApiService);

  readonly properties = signal<Property[]>([]);
  readonly loading = signal(true);
  readonly error = signal<string | null>(null);

  ngOnInit(): void {
    this.loadProperties();
  }

  loadProperties(): void {
    this.loading.set(true);
    this.error.set(null);

    this.adminApi.listProperties().subscribe({
      next: (data) => {
        this.properties.set(data);
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du chargement');
        this.loading.set(false);
      }
    });
  }

  deleteProperty(id: number): void {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette propriété ?')) {
      return;
    }

    this.adminApi.deleteProperty(id).subscribe({
      next: () => this.loadProperties(),
      error: (err) => this.error.set(err.error?.message || 'Erreur lors de la suppression')
    });
  }
}

