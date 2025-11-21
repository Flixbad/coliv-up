import { CommonModule } from '@angular/common';
import { Component, EventEmitter, Input, Output, signal } from '@angular/core';

@Component({
  selector: 'app-lightbox',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './lightbox.component.html',
  styleUrls: ['./lightbox.component.scss']
})
export class LightboxComponent {
  @Input() images: string[] = [];
  @Input() currentIndex = 0;
  @Output() close = new EventEmitter<void>();

  readonly currentImageIndex = signal(0);

  ngOnInit(): void {
    this.currentImageIndex.set(this.currentIndex);
  }

  next(): void {
    if (this.currentImageIndex() < this.images.length - 1) {
      this.currentImageIndex.update(i => i + 1);
    } else {
      this.currentImageIndex.set(0);
    }
  }

  previous(): void {
    if (this.currentImageIndex() > 0) {
      this.currentImageIndex.update(i => i - 1);
    } else {
      this.currentImageIndex.set(this.images.length - 1);
    }
  }

  goTo(index: number): void {
    this.currentImageIndex.set(index);
  }

  closeLightbox(): void {
    this.close.emit();
  }

  onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
      this.closeLightbox();
    } else if (event.key === 'ArrowLeft') {
      this.previous();
    } else if (event.key === 'ArrowRight') {
      this.next();
    }
  }
}

