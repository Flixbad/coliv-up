import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { DatePipe } from '@angular/common';
import { AdminApiService } from '../../../core/services/admin-api.service';
import { Booking } from '../../../core/models/api.model';

@Component({
  selector: 'app-admin-bookings',
  standalone: true,
  imports: [DatePipe],
  templateUrl: './admin-bookings.component.html',
  styleUrls: ['./admin-bookings.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class AdminBookingsComponent implements OnInit {
  private readonly adminApi = inject(AdminApiService);

  readonly bookings = signal<Booking[]>([]);
  readonly loading = signal(true);
  readonly error = signal<string | null>(null);
  readonly selectedStatus = signal<string>('');

  ngOnInit(): void {
    this.loadBookings();
  }

  loadBookings(status?: string): void {
    this.loading.set(true);
    this.error.set(null);
    this.selectedStatus.set(status || '');

    this.adminApi.listBookings(status).subscribe({
      next: (data) => {
        this.bookings.set(data);
        this.loading.set(false);
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du chargement');
        this.loading.set(false);
      }
    });
  }

  updateStatus(id: number, status: string): void {
    this.adminApi.updateBookingStatus(id, { status: status as any }).subscribe({
      next: () => this.loadBookings(this.selectedStatus()),
      error: (err) => this.error.set(err.error?.message || 'Erreur lors de la mise à jour')
    });
  }

  deleteBooking(id: number): void {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?')) {
      return;
    }

    this.adminApi.deleteBooking(id).subscribe({
      next: () => this.loadBookings(this.selectedStatus()),
      error: (err) => this.error.set(err.error?.message || 'Erreur lors de la suppression')
    });
  }
}

