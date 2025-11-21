import { CurrencyPipe, TitleCasePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ColivingApiService } from '../../core/services/coliving-api.service';
import { Property, Booking } from '../../core/models/api.model';
import { LightboxComponent } from '../../shared/components/lightbox/lightbox.component';
import { AvailabilityCalendarComponent } from '../../shared/components/availability-calendar/availability-calendar.component';
import { ReviewsComponent } from '../../shared/components/reviews/reviews.component';
import { MessagingService } from '../../core/services/messaging.service';
import { AuthService } from '../../core/services/auth.service';
import { SeoService } from '../../core/services/seo.service';

@Component({
  selector: 'app-property-detail',
  standalone: true,
  imports: [TitleCasePipe, RouterLink, CurrencyPipe, LightboxComponent, AvailabilityCalendarComponent, ReviewsComponent],
  templateUrl: './property-detail.component.html',
  styleUrls: ['./property-detail.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class PropertyDetailComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly api = inject(ColivingApiService);
  private readonly messagingService = inject(MessagingService);
  private readonly authService = inject(AuthService);
  private readonly seoService = inject(SeoService);

  protected readonly property = signal<Property | null>(null);
  protected readonly coverPhoto = computed(() => {
    const prop = this.property();
    if (prop?.photos && prop.photos.length > 0) {
      return prop.photos[0];
    }
    return prop?.units.at(0)?.photos.at(0);
  });
  
  protected readonly availableUnits = computed(() => 
    this.property()?.units.filter(u => u.status === 'available') || []
  );
  
  protected readonly unavailableUnits = computed(() => 
    this.property()?.units.filter(u => u.status !== 'available') || []
  );

  readonly unitOptions = computed(() => {
    const prop = this.property();
    if (!prop) return [];
    return prop.units.map(u => ({ id: u.id, label: u.label }));
  });

  readonly showLightbox = signal(false);
  readonly lightboxImages = signal<string[]>([]);
  readonly lightboxIndex = signal(0);
  readonly bookings = signal<Booking[]>([]);
  readonly selectedUnitId = signal<number | undefined>(undefined);
  readonly currentUser = computed(() => this.authService.currentUser());
  readonly creatingConversation = signal(false);

  openLightbox(images: string[], index: number = 0): void {
    this.lightboxImages.set(images);
    this.lightboxIndex.set(index);
    this.showLightbox.set(true);
  }

  closeLightbox(): void {
    this.showLightbox.set(false);
  }

  onUnitSelected(unitId: number | undefined): void {
    this.selectedUnitId.set(unitId);
    this.loadBookingsForUnit(unitId);
  }

  loadBookingsForUnit(unitId: number | undefined): void {
    if (!unitId) {
      // Charger tous les bookings de toutes les unités de la propriété
      const property = this.property();
      if (property) {
        const allBookings: Booking[] = [];
        property.units.forEach(unit => {
          this.api.getUnitBookings(unit.id).subscribe({
            next: (bookings) => {
              allBookings.push(...bookings);
              this.bookings.set([...allBookings]);
            }
          });
        });
      }
      return;
    }

    this.api.getUnitBookings(unitId).subscribe({
      next: (bookings) => {
        this.bookings.set(bookings);
      },
      error: () => {
        this.bookings.set([]);
      }
    });
  }

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.api.getProperty(id).subscribe((property) => {
      this.property.set(property);
      
      // Mettre à jour les meta tags SEO
      const coverPhoto = property.photos && property.photos.length > 0 
        ? property.photos[0] 
        : property.units[0]?.photos?.[0];
      
      this.seoService.updateSeoData({
        title: property.name,
        description: property.description || `Colocation ${property.name} à ${property.city}, ${property.country}. ${property.availableUnitsCount || 0} chambres disponibles.`,
        image: coverPhoto,
        url: `/property/${property.id}`,
        type: 'website',
        keywords: `colocation, ${property.city}, ${property.country}, résidence, logement étudiant`
      });
      
      // Charger les bookings de toutes les unités par défaut
      if (property.units.length > 0) {
        const allBookings: Booking[] = [];
        let loadedCount = 0;
        
        property.units.forEach(unit => {
          this.api.getUnitBookings(unit.id).subscribe({
            next: (bookings) => {
              allBookings.push(...bookings);
              loadedCount++;
              if (loadedCount === property.units.length) {
                this.bookings.set(allBookings);
              }
            }
          });
        });
      }
    });
  }

  contactOwner(): void {
    const property = this.property();
    if (!property || !property.owner) {
      return;
    }

    this.creatingConversation.set(true);
    this.messagingService.createConversationByProperty(property.id).subscribe({
      next: (response) => {
        this.router.navigate(['/messaging', response.id]);
      },
      error: () => {
        this.creatingConversation.set(false);
      }
    });
  }

  canContactOwner(): boolean {
    const property = this.property();
    const user = this.currentUser();
    return !!user && !!property?.owner && property.owner.id !== user.id;
  }
}

