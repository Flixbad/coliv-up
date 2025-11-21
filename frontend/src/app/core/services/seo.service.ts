import { inject, Injectable } from '@angular/core';
import { Meta, Title } from '@angular/platform-browser';

export interface SeoData {
  title?: string;
  description?: string;
  image?: string;
  url?: string;
  type?: string;
  keywords?: string;
}

@Injectable({ providedIn: 'root' })
export class SeoService {
  private readonly title = inject(Title);
  private readonly meta = inject(Meta);
  private readonly baseUrl = 'https://colivup.com'; // À adapter selon votre domaine

  updateSeoData(data: SeoData): void {
    const title = data.title ? `${data.title} | Coliv'up` : "Coliv'up - Colocations pour étudiants et jeunes professionnels";
    const description = data.description || "Trouvez votre colocation idéale avec Coliv'up. Résidences modernes, flexibles et abordables pour étudiants et jeunes professionnels.";
    const image = data.image || `${this.baseUrl}/assets/og-image.jpg`;
    const url = data.url ? `${this.baseUrl}${data.url}` : this.baseUrl;
    const type = data.type || 'website';

    // Titre de la page
    this.title.setTitle(title);

    // Meta tags de base
    this.meta.updateTag({ name: 'description', content: description });
    if (data.keywords) {
      this.meta.updateTag({ name: 'keywords', content: data.keywords });
    }

    // Open Graph tags (Facebook, LinkedIn, etc.)
    this.meta.updateTag({ property: 'og:title', content: title });
    this.meta.updateTag({ property: 'og:description', content: description });
    this.meta.updateTag({ property: 'og:image', content: image });
    this.meta.updateTag({ property: 'og:url', content: url });
    this.meta.updateTag({ property: 'og:type', content: type });
    this.meta.updateTag({ property: 'og:site_name', content: "Coliv'up" });

    // Twitter Card tags
    this.meta.updateTag({ name: 'twitter:card', content: 'summary_large_image' });
    this.meta.updateTag({ name: 'twitter:title', content: title });
    this.meta.updateTag({ name: 'twitter:description', content: description });
    this.meta.updateTag({ name: 'twitter:image', content: image });
  }

  setDefaultSeo(): void {
    this.updateSeoData({
      title: "Coliv'up",
      description: "Trouvez votre colocation idéale avec Coliv'up. Résidences modernes, flexibles et abordables pour étudiants et jeunes professionnels.",
      url: '/'
    });
  }
}

