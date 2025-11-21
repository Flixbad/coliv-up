import { CommonModule } from '@angular/common';
import { ChangeDetectionStrategy, Component, EventEmitter, inject, input, Output, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ReviewService } from '../../../core/services/review.service';
import { AuthService } from '../../../core/services/auth.service';
import { Router } from '@angular/router';

@Component({
  selector: 'app-review-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  templateUrl: './review-form.component.html',
  styleUrls: ['./review-form.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ReviewFormComponent {
  private readonly reviewService = inject(ReviewService);
  private readonly authService = inject(AuthService);
  private readonly router = inject(Router);
  private readonly fb = inject(FormBuilder);

  propertyId = input.required<number>();

  @Output() reviewCreated = new EventEmitter<void>();

  readonly submitting = signal(false);
  readonly currentUser = signal(this.authService.currentUser());

  readonly reviewForm = this.fb.nonNullable.group({
    rating: [0, [Validators.required, Validators.min(0.5), Validators.max(5)]],
    cleanlinessRating: [0, [Validators.required, Validators.min(0.5), Validators.max(5)]],
    locationRating: [0, [Validators.required, Validators.min(0.5), Validators.max(5)]],
    valueRating: [0, [Validators.required, Validators.min(0.5), Validators.max(5)]],
    comment: ['', [Validators.required, Validators.minLength(10)]],
    photos: [[] as string[]]
  });

  setRating(field: 'rating' | 'cleanlinessRating' | 'locationRating' | 'valueRating', value: number): void {
    this.reviewForm.patchValue({ [field]: value });
  }

  submit(): void {
    if (this.reviewForm.invalid || !this.currentUser()) {
      this.reviewForm.markAllAsTouched();
      if (!this.currentUser()) {
        this.router.navigate(['/login']);
      }
      return;
    }

    this.submitting.set(true);
    const formValue = this.reviewForm.getRawValue();

    this.reviewService.createReview({
      propertyId: this.propertyId(),
      rating: formValue.rating,
      cleanlinessRating: formValue.cleanlinessRating,
      locationRating: formValue.locationRating,
      valueRating: formValue.valueRating,
      comment: formValue.comment,
      photos: formValue.photos
    }).subscribe({
      next: () => {
        this.reviewForm.reset();
        this.submitting.set(false);
        this.reviewCreated.emit();
        alert('Votre avis a été soumis avec succès ! Il sera publié après modération.');
      },
      error: (err) => {
        console.error('Erreur lors de la création de l\'avis:', err);
        this.submitting.set(false);
        const errorMessage = err.error?.message || 'Erreur lors de la création de l\'avis';
        alert(errorMessage);
      }
    });
  }

  getRatingStars(rating: number): { filled: number; half: boolean } {
    const full = Math.floor(rating);
    const half = rating % 1 >= 0.5;
    return { filled: full, half };
  }
}

