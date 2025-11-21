import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { catchError, interval, of, startWith, switchMap } from 'rxjs';
import { NotificationService, AppNotification } from '../../core/services/notification.service';

@Component({
  selector: 'app-notifications',
  standalone: true,
  imports: [DatePipe, RouterLink],
  templateUrl: './notifications.component.html',
  styleUrls: ['./notifications.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class NotificationsComponent implements OnInit {
  private readonly notificationService = inject(NotificationService);

  readonly notifications = signal<AppNotification[]>([]);
  readonly unreadCount = signal(0);
  readonly loading = signal(true);

  ngOnInit(): void {
    this.loadNotifications();
    this.loadUnreadCount();

    // Rafraîchir le compteur toutes les 30 secondes
    interval(30000).pipe(
      startWith(0),
      switchMap(() => this.notificationService.unreadCount())
    ).subscribe({
      next: (result) => this.unreadCount.set(result.count)
    });
  }

  loadNotifications(): void {
    this.loading.set(true);
    this.notificationService.list().pipe(
      catchError(() => of([]))
    ).subscribe({
      next: (notifications) => {
        this.notifications.set(notifications);
        this.loading.set(false);
      }
    });
  }

  loadUnreadCount(): void {
    this.notificationService.unreadCount().subscribe({
      next: (result) => this.unreadCount.set(result.count)
    });
  }

  markRead(id: number): void {
    this.notificationService.markRead(id).subscribe({
      next: () => {
        this.loadNotifications();
        this.loadUnreadCount();
      }
    });
  }

  markAllRead(): void {
    this.notificationService.markAllRead().subscribe({
      next: () => {
        this.loadNotifications();
        this.loadUnreadCount();
      }
    });
  }

  getTypeIcon(type: string): string {
    const icons: Record<string, string> = {
      'info': 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
      'alert': 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
      'success': 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
      'warning': 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'
    };
    return icons[type] || icons['info'];
  }

  getTypeColor(type: string): string {
    const colors: Record<string, string> = {
      'info': 'bg-blue-100 text-blue-800 border-blue-200',
      'alert': 'bg-red-100 text-red-800 border-red-200',
      'success': 'bg-green-100 text-green-800 border-green-200',
      'warning': 'bg-yellow-100 text-yellow-800 border-yellow-200'
    };
    return colors[type] || colors['info'];
  }
}

