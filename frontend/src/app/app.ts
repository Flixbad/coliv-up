import { Component, HostListener, inject, OnInit, signal, computed, effect } from '@angular/core';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { RouterOutlet } from '@angular/router';
import { filter, interval, startWith, switchMap } from 'rxjs';
import { AuthService } from './core/services/auth.service';
import { ThemeService } from './core/services/theme.service';
import { FooterComponent } from './shared/components/footer/footer.component';
import { SeoService } from './core/services/seo.service';
import { NotificationService } from './core/services/notification.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink, FooterComponent],
  templateUrl: './app.html',
  styleUrl: './app.scss'
})
export class App implements OnInit {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly seoService = inject(SeoService);
  private readonly notificationService = inject(NotificationService);
  readonly themeService = inject(ThemeService);

  readonly currentUser = this.auth.currentUser;
  readonly dropdownOpen = signal(false);
  readonly unreadNotificationsCount = signal(0);
  
  readonly hasUnreadNotifications = computed(() => this.unreadNotificationsCount() > 0);

  ngOnInit(): void {
    // Initialiser les meta tags SEO par défaut
    this.seoService.setDefaultSeo();
    
    // Initialiser l'utilisateur au démarrage si un token existe
    if (this.auth.getToken()) {
      this.auth.getCurrentUser().subscribe();
    }

    // Charger les notifications non lues si l'utilisateur est connecté
    this.loadUnreadNotifications();

    // Vérifier les nouvelles notifications toutes les 30 secondes
    interval(30000)
      .pipe(
        startWith(0),
        switchMap(() => {
          if (this.auth.getToken()) {
            return this.notificationService.unreadCount();
          }
          return [{ count: 0 }];
        })
      )
      .subscribe({
        next: (result) => {
          this.unreadNotificationsCount.set(result.count || 0);
        },
        error: () => {
          this.unreadNotificationsCount.set(0);
        }
      });

    // Scroll vers le haut à chaque changement de route
    this.router.events
      .pipe(filter(event => event instanceof NavigationEnd))
      .subscribe(() => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        // Recharger les notifications à chaque changement de page
        this.loadUnreadNotifications();
      });

    // Recharger les notifications quand l'utilisateur change
    // Note: currentUser est un signal, on utilise effect() pour réagir aux changements
    effect(() => {
      const user = this.auth.currentUser();
      if (user) {
        this.loadUnreadNotifications();
      } else {
        this.unreadNotificationsCount.set(0);
      }
    });
  }

  private loadUnreadNotifications(): void {
    if (!this.auth.getToken()) {
      this.unreadNotificationsCount.set(0);
      return;
    }

    this.notificationService.unreadCount().subscribe({
      next: (result) => {
        this.unreadNotificationsCount.set(result.count || 0);
      },
      error: () => {
        this.unreadNotificationsCount.set(0);
      }
    });
  }

  isAdmin(): boolean {
    return this.auth.isAdmin();
  }

  isProprietaire(): boolean {
    return this.auth.isProprietaire();
  }

  toggleDropdown(): void {
    this.dropdownOpen.update(v => !v);
  }

  closeDropdown(): void {
    this.dropdownOpen.set(false);
  }

  logout(): void {
    this.auth.logout();
    this.router.navigate(['/']);
  }

  @HostListener('document:click', ['$event'])
  onDocumentClick(event: MouseEvent): void {
    const target = event.target as HTMLElement;
    if (!target.closest('.relative')) {
      this.closeDropdown();
    }
  }
}
