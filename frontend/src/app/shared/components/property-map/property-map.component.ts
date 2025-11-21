import { AfterViewInit, Component, Input, OnChanges, OnDestroy, SimpleChanges, signal } from '@angular/core';
import { Property } from '../../../core/models/api.model';
import * as L from 'leaflet';

@Component({
  selector: 'app-property-map',
  standalone: true,
  templateUrl: './property-map.component.html',
  styleUrls: ['./property-map.component.scss']
})
export class PropertyMapComponent implements AfterViewInit, OnDestroy, OnChanges {
  @Input() properties: Property[] = [];
  @Input() height = '400px';

  private map: L.Map | null = null;
  private markers: L.Marker[] = [];
  readonly mapId = signal(`map-${Math.random().toString(36).substr(2, 9)}`);

  ngAfterViewInit(): void {
    setTimeout(() => this.initMap(), 100);
  }

  ngOnDestroy(): void {
    if (this.map) {
      this.map.remove();
    }
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['properties'] && this.map) {
      this.addMarkers();
    }
  }

  private initMap(): void {
    const mapId = this.mapId();
    const mapElement = document.getElementById(mapId);
    
    if (!mapElement) {
      return;
    }

    // Initialiser la carte centrée sur la France
    this.map = L.map(mapId).setView([46.6034, 1.8883], 6);

    // Ajouter les tuiles OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(this.map);

    // Ajouter les marqueurs pour chaque propriété
    this.addMarkers();
  }

  private createCustomIcon(isAvailable: boolean): L.DivIcon {
    const color = isAvailable ? '#8b5cf6' : '#9ca3af'; // Purple si disponible, gris sinon
    const borderColor = isAvailable ? '#7c3aed' : '#6b7280';
    
    // Icône SVG moderne de maison dans un pin
    const svgIcon = `
      <svg width="48" height="56" viewBox="0 0 48 56" xmlns="http://www.w3.org/2000/svg">
        <!-- Ombre du pin -->
        <ellipse cx="24" cy="52" rx="10" ry="4" fill="#000" opacity="0.15"/>
        
        <!-- Pin background avec gradient -->
        <defs>
          <linearGradient id="pinGradient-${isAvailable ? 'avail' : 'unavail'}" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" style="stop-color:${color};stop-opacity:1" />
            <stop offset="100%" style="stop-color:${borderColor};stop-opacity:1" />
          </linearGradient>
        </defs>
        
        <!-- Pin shape -->
        <path d="M24 2 C14 2 6 8 6 16 C6 24 24 48 24 48 C24 48 42 24 42 16 C42 8 34 2 24 2 Z" 
              fill="url(#pinGradient-${isAvailable ? 'avail' : 'unavail'})" 
              stroke="#fff" 
              stroke-width="2.5"
              stroke-linejoin="round"/>
        
        <!-- House icon -->
        <g transform="translate(24, 24)">
          <!-- Toit de la maison -->
          <path d="M-8 -6 L0 -12 L8 -6 L8 4 L-8 4 Z" 
                fill="#fff" 
                stroke="none"/>
          <!-- Porte -->
          <rect x="-3" y="0" width="6" height="4" 
                fill="${color}" 
                rx="1"/>
          <!-- Fenêtre gauche -->
          <rect x="-7" y="-4" width="3" height="3" 
                fill="${color}" 
                rx="0.5"/>
          <!-- Fenêtre droite -->
          <rect x="4" y="-4" width="3" height="3" 
                fill="${color}" 
                rx="0.5"/>
        </g>
      </svg>
    `;

    return L.divIcon({
      html: svgIcon,
      className: 'custom-property-marker',
      iconSize: [48, 56],
      iconAnchor: [24, 56],
      popupAnchor: [0, -56]
    });
  }

  private addMarkers(): void {
    if (!this.map) return;

    // Supprimer les anciens marqueurs
    this.markers.forEach(marker => marker.remove());
    this.markers = [];

    this.properties.forEach(property => {
      if (property.latitude && property.longitude) {
        const isAvailable = property.isAvailable === true;
        const customIcon = this.createCustomIcon(isAvailable);
        
        const marker = L.marker([property.latitude, property.longitude], {
          icon: customIcon
        })
          .addTo(this.map!)
          .bindPopup(`
            <div class="map-popup-content p-3 min-w-[200px]">
              <h3 class="font-bold text-lg mb-1 text-white">${property.name}</h3>
              <p class="text-sm text-white mb-2 flex items-center gap-1">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                ${property.city}, ${property.country}
              </p>
              <div class="flex items-center gap-2 mb-2">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <p class="text-sm font-semibold text-white">
                  ${property.availableUnitsCount || 0} chambre${(property.availableUnitsCount || 0) > 1 ? 's' : ''} disponible${(property.availableUnitsCount || 0) > 1 ? 's' : ''}
                </p>
              </div>
              <a 
                href="/property/${property.id}" 
                class="inline-block w-full text-center mt-2 px-4 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg text-sm font-bold hover:from-purple-700 hover:to-pink-700 transition-all"
              >
                Voir les détails
              </a>
            </div>
          `);

        this.markers.push(marker);
      }
    });

    // Ajuster la vue pour inclure tous les marqueurs
    if (this.markers.length > 0) {
      const group = new L.FeatureGroup(this.markers);
      this.map.fitBounds(group.getBounds().pad(0.1));
    }
  }
}

