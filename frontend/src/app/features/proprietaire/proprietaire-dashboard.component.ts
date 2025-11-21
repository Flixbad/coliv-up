import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink, RouterOutlet } from '@angular/router';

@Component({
  selector: 'app-proprietaire-dashboard',
  standalone: true,
  imports: [RouterLink, RouterOutlet],
  templateUrl: './proprietaire-dashboard.component.html',
  styleUrls: ['./proprietaire-dashboard.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class ProprietaireDashboardComponent {}

