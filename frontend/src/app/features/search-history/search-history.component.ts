import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, of } from 'rxjs';
import { SearchHistoryService } from '../../core/services/search-history.service';

@Component({
  selector: 'app-search-history',
  standalone: true,
  imports: [DatePipe],
  templateUrl: './search-history.component.html',
  styleUrls: ['./search-history.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class SearchHistoryComponent implements OnInit {
  private readonly searchHistoryService = inject(SearchHistoryService);
  private readonly router = inject(Router);

  readonly history = signal<any[]>([]);
  readonly loading = signal(true);

  ngOnInit(): void {
    this.loadHistory();
  }

  loadHistory(): void {
    this.loading.set(true);
    this.searchHistoryService.list().pipe(
      catchError(() => of([]))
    ).subscribe({
      next: (history) => {
        this.history.set(history);
        this.loading.set(false);
      }
    });
  }

  deleteItem(id: number): void {
    this.searchHistoryService.delete(id).subscribe({
      next: () => {
        this.loadHistory();
      }
    });
  }

  applySearch(item: any): void {
    const params: any = {};
    if (item.city) params.city = item.city;
    if (item.country) params.country = item.country;
    // Naviguer vers la page d'accueil avec les paramètres
    this.router.navigate(['/'], { queryParams: params });
  }

  getSearchDescription(item: any): string {
    const parts: string[] = [];
    if (item.city) parts.push(item.city);
    if (item.country) parts.push(item.country);
    if (item.minPrice) parts.push(`Min: ${item.minPrice}€`);
    if (item.maxPrice) parts.push(`Max: ${item.maxPrice}€`);
    return parts.join(' • ') || 'Recherche sans critères';
  }
}

