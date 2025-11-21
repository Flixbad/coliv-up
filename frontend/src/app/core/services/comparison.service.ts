import { Injectable, signal } from '@angular/core';
import { Property } from '../models/api.model';

@Injectable({ providedIn: 'root' })
export class ComparisonService {
  private readonly maxComparisons = 3;
  readonly properties = signal<Property[]>([]);

  add(property: Property): boolean {
    const current = this.properties();
    
    // Vérifier si déjà présent
    if (current.some(p => p.id === property.id)) {
      return false;
    }

    // Vérifier la limite
    if (current.length >= this.maxComparisons) {
      return false;
    }

    this.properties.set([...current, property]);
    return true;
  }

  remove(propertyId: number): void {
    this.properties.set(this.properties().filter(p => p.id !== propertyId));
  }

  clear(): void {
    this.properties.set([]);
  }

  has(propertyId: number): boolean {
    return this.properties().some(p => p.id === propertyId);
  }

  canAdd(): boolean {
    return this.properties().length < this.maxComparisons;
  }

  count(): number {
    return this.properties().length;
  }
}

