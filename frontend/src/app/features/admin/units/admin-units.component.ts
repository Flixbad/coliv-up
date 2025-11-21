import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminApiService } from '../../../core/services/admin-api.service';
import { Unit } from '../../../core/models/api.model';

@Component({
  selector: 'app-admin-units',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './admin-units.component.html',
  styleUrls: ['./admin-units.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class AdminUnitsComponent implements OnInit {
  private readonly adminApi = inject(AdminApiService);

  readonly units = signal<Unit[]>([]);
  readonly loading = signal(true);
  readonly error = signal<string | null>(null);

  ngOnInit(): void {
    this.loadUnits();
  }

  loadUnits(): void {
    this.loading.set(true);
    this.error.set(null);

    this.adminApi.listUnits().subscribe({
      next: (data) => {
        this.units.set(data);
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du chargement');
        this.loading.set(false);
      }
    });
  }

  deleteUnit(id: number): void {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette unité ?')) {
      return;
    }

    this.adminApi.deleteUnit(id).subscribe({
      next: () => this.loadUnits(),
      error: (err) => this.error.set(err.error?.message || 'Erreur lors de la suppression')
    });
  }
}

