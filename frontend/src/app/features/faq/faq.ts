import { ChangeDetectionStrategy, Component, signal } from '@angular/core';
import { RouterLink } from '@angular/router';

interface FAQ {
  id: number;
  question: string;
  answer: string;
  category: string;
}

@Component({
  selector: 'app-faq',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './faq.html',
  styleUrls: ['./faq.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class FAQComponent {
  readonly openFaqs = signal<Set<number>>(new Set());

  readonly faqs: FAQ[] = [
    {
      id: 1,
      question: 'Comment réserver une chambre ?',
      answer: 'Pour réserver une chambre, vous devez d\'abord créer un compte sur Coliv\'up. Ensuite, parcourez les résidences disponibles, sélectionnez une chambre qui vous convient et cliquez sur "Réserver". Remplissez le formulaire de réservation avec vos dates d\'arrivée et de départ, puis soumettez votre demande. Le propriétaire vous répondra dans les plus brefs délais.',
      category: 'Réservation'
    },
    {
      id: 2,
      question: 'Quels sont les frais inclus dans le loyer ?',
      answer: 'Le loyer mensuel inclut généralement les charges (eau, électricité, chauffage), l\'accès au wifi haut débit, l\'accès aux espaces communs (coworking, salons, cuisines), et les services de conciergerie. Les frais de ménage peuvent être inclus ou facturés séparément selon la résidence.',
      category: 'Tarifs'
    },
    {
      id: 3,
      question: 'Puis-je annuler ma réservation ?',
      answer: 'Oui, vous pouvez annuler votre réservation. Les conditions d\'annulation varient selon la résidence et la période. En général, une annulation effectuée plus de 30 jours avant l\'arrivée est gratuite. Pour les annulations plus tardives, des frais peuvent s\'appliquer. Consultez les conditions spécifiques de votre réservation.',
      category: 'Réservation'
    },
    {
      id: 4,
      question: 'Les résidences sont-elles meublées ?',
      answer: 'Oui, toutes les chambres sont entièrement meublées et équipées. Chaque chambre comprend un lit, un bureau, une armoire, et parfois un petit réfrigérateur. Les espaces communs (cuisine, salon, salle de bain) sont également équipés et partagés avec les autres résidents.',
      category: 'Équipements'
    },
    {
      id: 5,
      question: 'Y a-t-il un dépôt de garantie ?',
      answer: 'Oui, un dépôt de garantie est généralement requis lors de la réservation. Ce dépôt est équivalent à un mois de loyer et est remboursable à la fin du séjour, après vérification de l\'état de la chambre. Le montant exact peut varier selon la résidence.',
      category: 'Tarifs'
    },
    {
      id: 6,
      question: 'Puis-je recevoir des invités ?',
      answer: 'Les règles concernant les invités varient selon les résidences. En général, les visites de courte durée sont autorisées, mais les nuitées peuvent nécessiter une autorisation préalable du propriétaire. Certaines résidences peuvent facturer des frais supplémentaires pour les invités qui passent la nuit.',
      category: 'Règles'
    },
    {
      id: 7,
      question: 'Comment fonctionne le paiement ?',
      answer: 'Le paiement se fait généralement par virement bancaire ou par carte bancaire. Le premier loyer et le dépôt de garantie sont demandés avant l\'arrivée. Les loyers suivants sont prélevés mensuellement. Vous recevrez une facture pour chaque paiement.',
      category: 'Paiement'
    },
    {
      id: 8,
      question: 'Les animaux sont-ils acceptés ?',
      answer: 'La politique concernant les animaux varie selon les résidences. Certaines acceptent les animaux de compagnie moyennant un supplément mensuel, d\'autres ne les acceptent pas. Cette information est indiquée dans les détails de chaque résidence.',
      category: 'Règles'
    },
    {
      id: 9,
      question: 'Y a-t-il un minimum de séjour ?',
      answer: 'La plupart de nos résidences proposent des séjours flexibles à partir d\'un mois. Certaines résidences peuvent avoir un minimum de 3 mois. Les séjours de longue durée bénéficient souvent de tarifs préférentiels.',
      category: 'Réservation'
    },
    {
      id: 10,
      question: 'Comment puis-je contacter le propriétaire ?',
      answer: 'Une fois votre réservation confirmée, vous pouvez contacter le propriétaire directement via la messagerie interne de Coliv\'up. Vous pouvez également le contacter avant la réservation si vous avez des questions sur la propriété.',
      category: 'Contact'
    },
    {
      id: 11,
      question: 'Que faire en cas de problème dans la résidence ?',
      answer: 'En cas de problème (panne, maintenance, etc.), contactez le propriétaire via la messagerie ou utilisez le service de conciergerie 24/7 si disponible. Pour les urgences, un numéro d\'urgence est généralement fourni à votre arrivée.',
      category: 'Support'
    },
    {
      id: 12,
      question: 'Les résidences sont-elles sécurisées ?',
      answer: 'Oui, la sécurité est une priorité. La plupart de nos résidences sont équipées de systèmes de sécurité (vidéosurveillance, codes d\'accès, interphones). Les chambres individuelles peuvent également être équipées de serrures sécurisées.',
      category: 'Sécurité'
    }
  ];

  toggleFaq(id: number): void {
    this.openFaqs.update(faqs => {
      const newSet = new Set(faqs);
      if (newSet.has(id)) {
        newSet.delete(id);
      } else {
        newSet.add(id);
      }
      return newSet;
    });
  }
}
