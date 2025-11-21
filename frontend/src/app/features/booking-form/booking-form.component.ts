import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { finalize } from 'rxjs';
import { ColivingApiService } from '../../core/services/coliving-api.service';

@Component({
  selector: 'app-booking-form',
  standalone: true,
  imports: [ReactiveFormsModule],
  templateUrl: './booking-form.component.html',
  styleUrls: ['./booking-form.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class BookingFormComponent {
  private readonly fb = inject(FormBuilder);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly api = inject(ColivingApiService);

  protected readonly state = signal<'idle' | 'loading' | 'success' | 'error'>('idle');
  protected readonly message = signal<string | null>(null);

  readonly form = this.fb.nonNullable.group({
    startDate: ['', Validators.required],
    endDate: ['', Validators.required],
    occupants: [1, [Validators.required, Validators.min(1)]],
    notes: ['']
  });

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const unitId = Number(this.route.snapshot.paramMap.get('id'));
    this.state.set('loading');

    this.api
      .createBooking({
        unitId,
        ...this.form.getRawValue()
      })
      .pipe(
        finalize(() => {
          this.form.enable();
        })
      )
      .subscribe({
        next: () => {
          this.state.set('success');
          this.message.set('Votre demande de réservation a été envoyée au propriétaire. Vous recevrez une réponse sous peu.');
          setTimeout(() => {
            this.router.navigate(['/']);
          }, 3000);
        },
        error: (err) => {
          this.state.set('error');
          this.message.set(err.error?.message ?? 'Impossible de créer la réservation.');
        }
      });
  }
}

