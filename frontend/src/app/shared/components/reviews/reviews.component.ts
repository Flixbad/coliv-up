import { CommonModule, DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, inject, input, OnInit, signal } from '@angular/core';
import { ReviewService, Review } from '../../../core/services/review.service';
import { AuthService } from '../../../core/services/auth.service';
import { LightboxComponent } from '../lightbox/lightbox.component';
import { ReviewFormComponent } from '../review-form/review-form.component';

@Component({
  selector: 'app-reviews',
  standalone: true,
  imports: [CommonModule, DatePipe, LightboxComponent, ReviewFormComponent],
  templateUrl: './reviews.component.html',
  styleUrls: ['./reviews.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ReviewsComponent implements OnInit {
  private readonly reviewService = inject(ReviewService);
  private readonly authService = inject(AuthService);

  propertyId = input.required<number>();
  isOwner = input<boolean>(false);

  readonly reviews = signal<Review[]>([]);
  readonly averageRating = signal<number>(0);
  readonly totalReviews = signal<number>(0);
  readonly loading = signal(false);
  readonly currentUser = computed(() => this.authService.currentUser());
  readonly showForm = signal(false);

  readonly showLightbox = signal(false);
  readonly lightboxImages = signal<string[]>([]);
  readonly lightboxIndex = signal(0);

  ngOnInit(): void {
    this.loadReviews();
  }

  loadReviews(): void {
    this.loading.set(true);
    this.reviewService.getPropertyReviews(this.propertyId()).subscribe({
      next: (response) => {
        this.reviews.set(response.reviews);
        this.averageRating.set(response.averageRating);
        this.totalReviews.set(response.totalReviews);
        this.loading.set(false);
      },
      error: () => {
        this.loading.set(false);
      }
    });
  }

  openLightbox(images: string[], index: number = 0): void {
    this.lightboxImages.set(images);
    this.lightboxIndex.set(index);
    this.showLightbox.set(true);
  }

  closeLightbox(): void {
    this.showLightbox.set(false);
  }

  protected getRatingStars(rating: number): { filled: number; half: boolean } {
    const full = Math.floor(rating);
    const half = rating % 1 >= 0.5;
    return { filled: full, half };
  }

  formatTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now.getTime() - date.getTime();
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    
    if (days < 1) return 'Aujourd\'hui';
    if (days < 7) return `Il y a ${days} jour${days > 1 ? 's' : ''}`;
    if (days < 30) return `Il y a ${Math.floor(days / 7)} semaine${Math.floor(days / 7) > 1 ? 's' : ''}`;
    if (days < 365) return `Il y a ${Math.floor(days / 30)} mois`;
    return `Il y a ${Math.floor(days / 365)} an${Math.floor(days / 365) > 1 ? 's' : ''}`;
  }

  toggleForm(): void {
    if (!this.currentUser()) {
      return;
    }
    this.showForm.update(v => !v);
  }

  onReviewCreated(): void {
    this.showForm.set(false);
    this.loadReviews();
  }
}

