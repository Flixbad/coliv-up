import { CommonModule } from '@angular/common';
import { Component, Input, Output, EventEmitter, OnChanges, OnInit, SimpleChanges, signal } from '@angular/core';
import { Booking } from '../../../core/models/api.model';

export interface UnitOption {
  id: number;
  label: string;
}

@Component({
  selector: 'app-availability-calendar',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './availability-calendar.component.html',
  styleUrls: ['./availability-calendar.component.scss']
})
export class AvailabilityCalendarComponent implements OnInit, OnChanges {
  @Input() bookings: Booking[] = [];
  @Input() units: UnitOption[] = [];
  @Input() selectedUnitId?: number;
  @Output() unitSelected = new EventEmitter<number | undefined>();

  readonly currentDate = signal(new Date());
  readonly selectedMonth = signal(new Date());
  readonly currentUnitId = signal<number | undefined>(undefined);

  ngOnInit(): void {
    // Si une unité est déjà sélectionnée, l'utiliser
    if (this.selectedUnitId !== undefined) {
      this.currentUnitId.set(this.selectedUnitId);
    } else if (this.units.length > 0 && !this.currentUnitId()) {
      // Sélectionner la première unité par défaut
      this.currentUnitId.set(this.units[0].id);
      this.unitSelected.emit(this.units[0].id);
    }
  }

  ngOnChanges(changes: SimpleChanges): void {
    // Mettre à jour l'unité sélectionnée si elle change depuis l'extérieur
    if (changes['selectedUnitId'] && this.selectedUnitId !== undefined && this.selectedUnitId !== this.currentUnitId()) {
      this.currentUnitId.set(this.selectedUnitId);
    }
  }

  selectUnit(unitId: number | undefined): void {
    this.currentUnitId.set(unitId);
    this.unitSelected.emit(unitId);
  }

  onUnitChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    const value = target.value;
    this.selectUnit(value ? Number(value) : undefined);
  }

  getDaysInMonth(): Date[] {
    const year = this.selectedMonth().getFullYear();
    const month = this.selectedMonth().getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const days: Date[] = [];

    // Ajouter les jours du mois précédent pour compléter la première semaine
    const startDay = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1; // Lundi = 0
    for (let i = startDay - 1; i >= 0; i--) {
      const date = new Date(year, month, -i);
      days.push(date);
    }

    // Ajouter tous les jours du mois
    for (let day = 1; day <= lastDay.getDate(); day++) {
      days.push(new Date(year, month, day));
    }

    // Ajouter les jours du mois suivant pour compléter la dernière semaine
    const remainingDays = 42 - days.length; // 6 semaines * 7 jours
    for (let day = 1; day <= remainingDays; day++) {
      days.push(new Date(year, month + 1, day));
    }

    return days;
  }

  getMonthName(): string {
    return this.selectedMonth().toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
  }

  previousMonth(): void {
    const newDate = new Date(this.selectedMonth());
    newDate.setMonth(newDate.getMonth() - 1);
    this.selectedMonth.set(newDate);
  }

  nextMonth(): void {
    const newDate = new Date(this.selectedMonth());
    newDate.setMonth(newDate.getMonth() + 1);
    this.selectedMonth.set(newDate);
  }

  isToday(date: Date): boolean {
    const today = new Date();
    return date.toDateString() === today.toDateString();
  }

  isPast(date: Date): boolean {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return date < today;
  }

  isBooked(date: Date): boolean {
    const unitId = this.currentUnitId();
    if (!unitId) return false;
    
    return this.bookings.some(booking => {
      if (booking.unit?.id !== unitId) return false;
      if (booking.status !== 'confirmed') return false;
      
      const start = new Date(booking.startDate);
      const end = new Date(booking.endDate);
      start.setHours(0, 0, 0, 0);
      end.setHours(0, 0, 0, 0);
      date.setHours(0, 0, 0, 0);
      
      return date >= start && date <= end;
    });
  }

  isPending(date: Date): boolean {
    const unitId = this.currentUnitId();
    if (!unitId) return false;
    
    return this.bookings.some(booking => {
      if (booking.unit?.id !== unitId) return false;
      if (booking.status !== 'pending') return false;
      
      const start = new Date(booking.startDate);
      const end = new Date(booking.endDate);
      start.setHours(0, 0, 0, 0);
      end.setHours(0, 0, 0, 0);
      date.setHours(0, 0, 0, 0);
      
      return date >= start && date <= end;
    });
  }

  isUnavailable(date: Date): boolean {
    return this.isBooked(date) || this.isPending(date);
  }

  isCurrentMonth(date: Date): boolean {
    return date.getMonth() === this.selectedMonth().getMonth();
  }
}

