import { Routes } from '@angular/router';
import { PropertyListComponent } from './features/property-list/property-list.component';
import { PropertyDetailComponent } from './features/property-detail/property-detail.component';
import { BookingFormComponent } from './features/booking-form/booking-form.component';
import { DashboardComponent } from './features/dashboard/dashboard.component';
import { ProfileComponent } from './features/profile/profile.component';
import { LoginComponent } from './features/login/login.component';
import { RegisterComponent } from './features/register/register.component';
import { AdminDashboardComponent } from './features/admin/admin-dashboard.component';
import { AdminPropertiesComponent } from './features/admin/properties/admin-properties.component';
import { AdminPropertyFormComponent } from './features/admin/properties/admin-property-form.component';
import { AdminUnitsComponent } from './features/admin/units/admin-units.component';
import { AdminUnitFormComponent } from './features/admin/units/admin-unit-form.component';
import { AdminBookingsComponent } from './features/admin/bookings/admin-bookings.component';
import { ProprietaireDashboardComponent } from './features/proprietaire/proprietaire-dashboard.component';
import { ProprietairePropertiesComponent } from './features/proprietaire/properties/proprietaire-properties.component';
import { ProprietairePropertyFormComponent } from './features/proprietaire/properties/proprietaire-property-form.component';
import { ProprietaireBookingsComponent } from './features/proprietaire/bookings/proprietaire-bookings.component';
import { FavoritesComponent } from './features/favorites/favorites.component';
import { ComparisonComponent } from './features/comparison/comparison.component';
import { SearchHistoryComponent } from './features/search-history/search-history.component';
import { NotificationsComponent } from './features/notifications/notifications.component';
import { ContactComponent } from './features/contact/contact.component';
import { MessagingComponent } from './features/messaging/messaging.component';
import { FAQComponent } from './features/faq/faq';
import { PrivacyComponent } from './features/privacy/privacy';
import { TermsComponent } from './features/terms/terms';
import { authGuard } from './core/guards/auth.guard';
import { adminGuard } from './core/guards/admin.guard';
import { proprietaireGuard } from './core/guards/proprietaire.guard';

export const routes: Routes = [
  { path: '', component: PropertyListComponent },
  { path: 'property/:id', component: PropertyDetailComponent },
  { path: 'book/:id', component: BookingFormComponent, canActivate: [authGuard] },
  { path: 'dashboard', component: DashboardComponent, canActivate: [authGuard] },
  { path: 'profile', component: ProfileComponent, canActivate: [authGuard] },
  { path: 'favorites', component: FavoritesComponent, canActivate: [authGuard] },
  { path: 'comparison', component: ComparisonComponent },
  { path: 'search-history', component: SearchHistoryComponent, canActivate: [authGuard] },
  { path: 'notifications', component: NotificationsComponent, canActivate: [authGuard] },
  { path: 'messaging', component: MessagingComponent, canActivate: [authGuard] },
  { path: 'messaging/:id', component: MessagingComponent, canActivate: [authGuard] },
  { path: 'contact', component: ContactComponent },
  { path: 'faq', component: FAQComponent },
  { path: 'privacy', component: PrivacyComponent },
  { path: 'terms', component: TermsComponent },
  { path: 'login', component: LoginComponent },
  { path: 'register', component: RegisterComponent },
  {
    path: 'admin',
    component: AdminDashboardComponent,
    canActivate: [adminGuard],
    children: [
      { path: 'properties', component: AdminPropertiesComponent },
      { path: 'properties/new', component: AdminPropertyFormComponent },
      { path: 'properties/:id/edit', component: AdminPropertyFormComponent },
      { path: 'units', component: AdminUnitsComponent },
      { path: 'units/new', component: AdminUnitFormComponent },
      { path: 'units/:id/edit', component: AdminUnitFormComponent },
      { path: 'bookings', component: AdminBookingsComponent },
      { path: '', redirectTo: 'properties', pathMatch: 'full' }
    ]
  },
  {
    path: 'proprietaire',
    component: ProprietaireDashboardComponent,
    canActivate: [proprietaireGuard],
    children: [
      { path: 'properties', component: ProprietairePropertiesComponent },
      { path: 'properties/new', component: ProprietairePropertyFormComponent },
      { path: 'properties/:id/edit', component: ProprietairePropertyFormComponent },
      { path: 'bookings', component: ProprietaireBookingsComponent },
      { path: '', redirectTo: 'properties', pathMatch: 'full' }
    ]
  },
  { path: '**', redirectTo: '' }
];
