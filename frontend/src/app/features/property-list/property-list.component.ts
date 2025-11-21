import { AsyncPipe, DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { catchError, Observable, of, startWith, switchMap, tap } from 'rxjs';
import { ColivingApiService } from '../../core/services/coliving-api.service';
import { Property } from '../../core/models/api.model';
import { FavoriteService } from '../../core/services/favorite.service';
import { ComparisonService } from '../../core/services/comparison.service';
import { SearchHistoryService } from '../../core/services/search-history.service';
import { AuthService } from '../../core/services/auth.service';
import { PropertyMapComponent } from '../../shared/components/property-map/property-map.component';
import { SeoService } from '../../core/services/seo.service';
import { ScrollAnimationDirective } from '../../shared/directives/scroll-animation.directive';

@Component({
  selector: 'app-property-list',
  standalone: true,
  imports: [
    ReactiveFormsModule,
    RouterLink,
    AsyncPipe,
    PropertyMapComponent,
    ScrollAnimationDirective
  ],
  templateUrl: './property-list.component.html',
  styleUrls: ['./property-list.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class PropertyListComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly api = inject(ColivingApiService);
  private readonly favoriteService = inject(FavoriteService);
  private readonly comparisonService = inject(ComparisonService);
  private readonly searchHistoryService = inject(SearchHistoryService);
  private readonly authService = inject(AuthService);
  private readonly seoService = inject(SeoService);

  readonly filterForm = this.fb.nonNullable.group({
    city: [''],
    country: ['']
  });

  properties$!: Observable<Property[]>;
  readonly today = signal(new Date());
  readonly favoritesMap = signal<Map<number, boolean>>(new Map());
  readonly loadingFavorites = signal<Map<number, boolean>>(new Map());
  readonly viewMode = signal<'grid' | 'list'>('grid');
  readonly showMap = signal(false);
  readonly highlights = [
    { title: 'Flexibilité totale', text: 'Baux mensuels, prolongations simples et départs à la carte.' },
    { title: 'Espaces inspirants', text: 'Coworking, salons et rooftops au cœur des plus belles villes.' },
    { title: 'Conciergerie 24/7', text: 'Arrivées autonomes, ménage, maintenance et événements.' }
  ];

  coverPhoto(property: Property): string | null {
    // Priorité aux photos de la propriété
    if (property.photos && property.photos.length > 0) {
      return property.photos[0];
    }
    // Sinon, photo de la première unité
    const firstUnit = property.units[0];
    const firstPhoto = firstUnit?.photos?.[0];
    return firstPhoto ? firstPhoto : null;
  }

  getAvailableProperties(properties: Property[]): Property[] {
    return properties.filter(p => p.isAvailable === true);
  }

  getUnavailableProperties(properties: Property[]): Property[] {
    return properties.filter(p => !p.isAvailable);
  }

  getAvailableUnits(property: Property) {
    return property.units.filter(u => u.status === 'available');
  }

  getAvailableUnitsPreview(property: Property, max: number = 3) {
    return this.getAvailableUnits(property).slice(0, max);
  }

  hasMoreUnits(property: Property, max: number = 3): boolean {
    return this.getAvailableUnits(property).length > max;
  }

  applyFilters(): void {
    // Le formulaire réactif se met à jour automatiquement via valueChanges
    // Cette méthode est appelée au submit pour forcer la recherche
    
    // Enregistrer l'historique de recherche si l'utilisateur est connecté
    const user = this.authService.currentUser();
    if (user) {
      const formValue = this.filterForm.getRawValue();
      if (formValue.city || formValue.country) {
        this.searchHistoryService.create({
          city: formValue.city || undefined,
          country: formValue.country || undefined
        }).subscribe();
      }
    }
  }

  resetFilters(): void {
    this.filterForm.reset({ city: '', country: '' });
  }

  toggleFavorite(propertyId: number): void {
    const user = this.authService.currentUser();
    if (!user) {
      return; // Rediriger vers login si nécessaire
    }

    this.loadingFavorites.update(map => {
      const newMap = new Map(map);
      newMap.set(propertyId, true);
      return newMap;
    });

    this.favoriteService.toggle(propertyId).subscribe({
      next: (result) => {
        this.favoritesMap.update(map => {
          const newMap = new Map(map);
          newMap.set(propertyId, result.isFavorite);
          return newMap;
        });
        this.loadingFavorites.update(map => {
          const newMap = new Map(map);
          newMap.delete(propertyId);
          return newMap;
        });
      },
      error: () => {
        this.loadingFavorites.update(map => {
          const newMap = new Map(map);
          newMap.delete(propertyId);
          return newMap;
        });
      }
    });
  }

  isFavorite(propertyId: number): boolean {
    return this.favoritesMap().get(propertyId) ?? false;
  }

  addToComparison(property: Property): void {
    if (this.comparisonService.add(property)) {
      // Optionnel: afficher un message de succès
    }
  }

  canAddToComparison(): boolean {
    return this.comparisonService.canAdd();
  }

  toggleMap(): void {
    this.showMap.update(v => !v);
  }

  toggleViewMode(mode: 'grid' | 'list'): void {
    this.viewMode.set(mode);
  }

  ngOnInit(): void {
    // Mettre à jour les meta tags SEO pour la page d'accueil
    this.seoService.updateSeoData({
      title: 'Coliv\'up - Colocations pour étudiants et jeunes professionnels',
      description: 'Trouvez votre colocation idéale avec Coliv\'up. Résidences modernes, flexibles et abordables pour étudiants et jeunes professionnels.',
      url: '/'
    });
    
    // Charger les favoris si l'utilisateur est connecté
    const user = this.authService.currentUser();
    if (user) {
      this.favoriteService.list().subscribe({
        next: (favorites) => {
          const map = new Map<number, boolean>();
          favorites.forEach(fav => {
            map.set(fav.property.id, true);
          });
          this.favoritesMap.set(map);
        }
      });
    }

    // Charger les propriétés au démarrage sans filtres
    this.properties$ = this.filterForm.valueChanges.pipe(
      startWith(this.filterForm.getRawValue()),
      switchMap((formValue) => {
        // Si les filtres sont vides, on charge toutes les propriétés
        const params = (formValue.city || formValue.country) ? formValue : {};
        return this.api.listProperties(params).pipe(
          tap(() => {
            // Enregistrer l'historique après le chargement
            if (user && (formValue.city || formValue.country)) {
              this.searchHistoryService.create({
                city: formValue.city || undefined,
                country: formValue.country || undefined
              }).subscribe();
            }
          }),
          catchError((err) => {
            console.error('Erreur lors du chargement des propriétés:', err);
            return of([]);
          })
        );
      })
    );
  }
}

