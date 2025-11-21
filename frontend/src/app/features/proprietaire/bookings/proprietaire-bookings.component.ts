import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { ProprietaireApiService } from '../../../core/services/proprietaire-api.service';
import { Booking } from '../../../core/models/api.model';

@Component({
  selector: 'app-proprietaire-bookings',
  standalone: true,
  imports: [DatePipe],
  templateUrl: './proprietaire-bookings.component.html',
  styleUrls: ['./proprietaire-bookings.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ProprietaireBookingsComponent implements OnInit {
  private readonly api = inject(ProprietaireApiService);

  readonly bookings = signal<Booking[]>([]);
  readonly loading = signal(true);
  readonly error = signal<string | null>(null);
  readonly selectedStatus = signal<string>('all');

  ngOnInit(): void {
    this.loadBookings();
  }

  loadBookings(status?: string): void {
    this.loading.set(true);
    this.error.set(null);
    this.selectedStatus.set(status || 'all');

    this.api.listBookings(status === 'all' ? undefined : status).subscribe({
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

  acceptBooking(id: number): void {
    if (!confirm('Êtes-vous sûr de vouloir accepter cette demande ?')) {
      return;
    }

    this.api.acceptBooking(id).subscribe({
      next: () => {
        this.loadBookings(this.selectedStatus());
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors de l\'acceptation');
      }
    });
  }

  rejectBooking(id: number): void {
    if (!confirm('Êtes-vous sûr de vouloir refuser cette demande ?')) {
      return;
    }

    this.api.rejectBooking(id).subscribe({
      next: () => {
        this.loadBookings(this.selectedStatus());
      },
      error: (err) => {
        this.error.set(err.error?.message || 'Erreur lors du refus');
      }
    });
  }

  getStatusLabel(status: string): string {
    const labels: Record<string, string> = {
      'pending': 'En attente',
      'confirmed': 'Confirmée',
      'cancelled': 'Annulée',
      'completed': 'Terminée'
    };
    return labels[status] || status;
  }

  getStatusClass(status: string): string {
    const classes: Record<string, string> = {
      'pending': 'bg-yellow-100 text-yellow-800',
      'confirmed': 'bg-green-100 text-green-800',
      'cancelled': 'bg-red-100 text-red-800',
      'completed': 'bg-gray-100 text-gray-800'
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
  }

  getPendingBookings(): Booking[] {
    return this.bookings().filter(b => b.status === 'pending');
  }

  getConfirmedBookings(): Booking[] {
    return this.bookings().filter(b => b.status === 'confirmed');
  }

  getOtherBookings(): Booking[] {
    return this.bookings().filter(b => b.status !== 'pending' && b.status !== 'confirmed');
  }
}

