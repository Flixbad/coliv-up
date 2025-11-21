import { CurrencyPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ComparisonService } from '../../core/services/comparison.service';

@Component({
  selector: 'app-comparison',
  standalone: true,
  imports: [RouterLink, CurrencyPipe],
  templateUrl: './comparison.component.html',
  styleUrls: ['./comparison.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ComparisonComponent {
  readonly comparisonService = inject(ComparisonService);

  coverPhoto(property: any): string | null {
    if (property.photos && property.photos.length > 0) {
      return property.photos[0];
    }
    const firstUnit = property.units?.[0];
    return firstUnit?.photos?.[0] || null;
  }

  getMinPrice(property: any): number {
    if (!property.units || property.units.length === 0) return 0;
    return Math.min(...property.units.map((u: any) => parseFloat(u.monthlyRent) || 0));
  }

  getMaxPrice(property: any): number {
    if (!property.units || property.units.length === 0) return 0;
    return Math.max(...property.units.map((u: any) => parseFloat(u.monthlyRent) || 0));
  }
}

