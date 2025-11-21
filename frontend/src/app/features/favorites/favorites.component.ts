import { AsyncPipe, CurrencyPipe, DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { catchError, of } from 'rxjs';
import { FavoriteService } from '../../core/services/favorite.service';

@Component({
  selector: 'app-favorites',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './favorites.component.html',
  styleUrls: ['./favorites.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class FavoritesComponent implements OnInit {
  private readonly favoriteService = inject(FavoriteService);

  readonly favorites = signal<any[]>([]);
  readonly loading = signal(true);
  readonly error = signal<string | null>(null);

  ngOnInit(): void {
    this.loadFavorites();
  }

  loadFavorites(): void {
    this.loading.set(true);
    this.favoriteService.list().pipe(
      catchError((err) => {
        this.error.set('Erreur lors du chargement des favoris');
        return of([]);
      })
    ).subscribe({
      next: (favorites) => {
        this.favorites.set(favorites);
        this.loading.set(false);
      }
    });
  }

  removeFavorite(propertyId: number): void {
    this.favoriteService.remove(propertyId).subscribe({
      next: () => {
        this.loadFavorites();
      }
    });
  }

  coverPhoto(property: any): string | null {
    if (property.photos && property.photos.length > 0) {
      return property.photos[0];
    }
    const firstUnit = property.units?.[0];
    return firstUnit?.photos?.[0] || null;
  }
}

